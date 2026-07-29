<?php

namespace App\Services;

use App\Enums\DiseaseDetectionStatus;
use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Models\DiseaseDetection;
use App\Models\PoultryBatch;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * AI-assisted health screening via the Python inference service.
 *
 * Uploads are always stored. Inference failures set status=failed so the
 * user can retry without losing the photo. Results are advisory only.
 */
class DiseaseDetectionService
{
    public function __construct(
        private readonly DiseaseDetectionImageService $images,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array{poultry_house_id?: ?int, poultry_batch_id?: ?int}  $context
     */
    public function detect(UploadedFile $file, User $uploader, array $context = []): DiseaseDetection
    {
        $stored = $this->images->store($file);

        $houseId = $context['poultry_house_id'] ?? null;
        $batchId = $context['poultry_batch_id'] ?? null;

        if ($batchId && ! $houseId) {
            $houseId = PoultryBatch::query()->whereKey($batchId)->value('poultry_house_id');
        }

        $detection = DiseaseDetection::create([
            'poultry_house_id' => $houseId,
            'poultry_batch_id' => $batchId,
            'uploaded_by' => $uploader->id,
            'image_path' => $stored['relativePath'],
            'original_name' => $stored['originalName'],
            'mime_type' => $stored['mimeType'],
            'file_size' => $stored['fileSize'],
            'status' => DiseaseDetectionStatus::Pending,
            'disclaimer' => DiseaseDetection::DISCLAIMER,
        ]);

        return $this->runInference($detection);
    }

    public function retry(DiseaseDetection $detection): DiseaseDetection
    {
        $detection->update([
            'status' => DiseaseDetectionStatus::Pending,
            'predicted_label' => null,
            'confidence' => null,
            'probabilities' => null,
            'model_version' => null,
            'advisory_notes' => null,
        ]);

        return $this->runInference($detection->fresh());
    }

    public function runInference(DiseaseDetection $detection): DiseaseDetection
    {
        $baseUrl = rtrim((string) config('services.disease_detection.url'), '/');

        try {
            $contents = Storage::disk('public')->get($detection->image_path);
            $filename = basename($detection->image_path);

            $response = Http::timeout(30)
                ->attach('image', $contents, $filename)
                ->post($baseUrl.'/predict');

            if (! $response->successful()) {
                return $this->markFailed($detection, 'Inference service returned HTTP '.$response->status());
            }

            $payload = $response->json();
            if (! is_array($payload) || empty($payload['label'])) {
                return $this->markFailed($detection, 'Inference service returned an unexpected payload.');
            }

            $label = strtolower((string) $payload['label']);
            $confidence = round((float) ($payload['confidence'] ?? 0), 2);
            $probabilities = is_array($payload['probabilities'] ?? null) ? $payload['probabilities'] : null;
            $modelVersion = isset($payload['model_version']) ? (string) $payload['model_version'] : null;

            $detection->update([
                'status' => DiseaseDetectionStatus::Completed,
                'predicted_label' => $label,
                'confidence' => $confidence,
                'probabilities' => $probabilities,
                'model_version' => $modelVersion,
                'advisory_notes' => $this->buildAdvisoryNotes($label, $confidence),
            ]);

            $detection = $detection->fresh(['house', 'batch', 'uploader']);
            $this->maybeNotify($detection);

            return $detection;
        } catch (Throwable $e) {
            Log::warning('Disease detection inference failed', [
                'detection_id' => $detection->id,
                'message' => $e->getMessage(),
            ]);

            return $this->markFailed($detection, $e->getMessage());
        }
    }

    private function markFailed(DiseaseDetection $detection, string $reason): DiseaseDetection
    {
        $detection->update([
            'status' => DiseaseDetectionStatus::Failed,
            'advisory_notes' => 'Screening could not be completed. The inference service is unavailable or returned an error. You can retry later. ('.$reason.')',
        ]);

        return $detection->fresh(['house', 'batch', 'uploader']);
    }

    private function buildAdvisoryNotes(string $label, float $confidence): string
    {
        $display = DiseaseDetection::LABEL_DISPLAY[$label] ?? ucfirst($label);

        if ($label === 'healthy') {
            return sprintf(
                'This image is consistent with a Healthy appearance (%.2f%% confidence). Advisory only — continue routine monitoring and consult a veterinarian if clinical signs appear.',
                $confidence,
            );
        }

        return sprintf(
            'This image is consistent with signs of %s (%.2f%% confidence). Advisory only — consult a veterinarian for confirmation. Do not treat based on this screening alone.',
            $display,
            $confidence,
        );
    }

    private function maybeNotify(DiseaseDetection $detection): void
    {
        if (! $detection->isNonHealthy()) {
            return;
        }

        $threshold = (int) config('services.disease_detection.min_confidence_alert', 70);
        $confidence = (float) $detection->confidence;

        if ($confidence < $threshold) {
            return;
        }

        $priority = $confidence >= 85
            ? NotificationPriority::Critical
            : NotificationPriority::Warning;

        $this->notifications->notifyManagersAndSecretaries(
            NotificationType::DiseaseScreeningAlert,
            'Health screening flag',
            sprintf(
                'A screening result indicates possible %s (%.0f%% confidence)%s. Review the advisory result and consult a veterinarian if needed.',
                $detection->displayLabel(),
                $confidence,
                $detection->batch?->batch_code ? ' for batch '.$detection->batch->batch_code : '',
            ),
            $priority,
            $detection->poultry_house_id,
            $detection->poultry_batch_id,
            [
                'disease_detection_id' => $detection->id,
                'predicted_label' => $detection->predicted_label,
                'confidence' => $confidence,
            ],
            'disease-screen-'.$detection->id,
        );
    }
}
