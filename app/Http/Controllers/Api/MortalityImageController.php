<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MortalityRecord\StoreMortalityPhotosRequest;
use App\Http\Resources\MortalityImageResource;
use App\Models\MortalityImage;
use App\Models\MortalityRecord;
use App\Services\MortalityImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MortalityImageController extends Controller
{
    public function __construct(
        private readonly MortalityImageService $imageService,
    ) {}

    public function store(StoreMortalityPhotosRequest $request, MortalityRecord $mortalityRecord): JsonResponse
    {
        $this->authorizeRecordAccess($request, $mortalityRecord);

        $images = $this->imageService->storeMany(
            $mortalityRecord,
            $request->photoFiles(),
            $request->user(),
        );

        return response()->json([
            'message' => 'Mortality photos uploaded.',
            'photos' => MortalityImageResource::collection($images->load('uploader')),
        ], 201);
    }

    public function destroy(Request $request, MortalityRecord $mortalityRecord, MortalityImage $photo): JsonResponse
    {
        $this->authorizeRecordAccess($request, $mortalityRecord);

        if ($photo->mortality_record_id !== $mortalityRecord->id) {
            abort(404);
        }

        $this->imageService->delete($photo);

        return response()->json([
            'message' => 'Mortality photo removed.',
        ]);
    }

    private function authorizeRecordAccess(Request $request, MortalityRecord $record): void
    {
        $user = $request->user();

        if ($user->isFlockman()) {
            $batch = $record->batch;
            if (! $batch || ! $user->canAccessBatch($batch)) {
                abort(403, 'You are not assigned to the poultry house for this batch.');
            }
        }
    }
}
