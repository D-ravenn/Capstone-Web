<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDiseaseDetectionRequest;
use App\Http\Resources\DiseaseDetectionResource;
use App\Models\DiseaseDetection;
use App\Services\DiseaseDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiseaseDetectionController extends Controller
{
    public function __construct(
        private readonly DiseaseDetectionService $detectionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $detections = DiseaseDetection::query()
            ->with(['house', 'batch', 'uploader'])
            ->when($request->filled('poultry_house_id'),
                fn ($q) => $q->where('poultry_house_id', $request->integer('poultry_house_id')))
            ->when($request->filled('poultry_batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('poultry_batch_id')))
            ->when($request->filled('status'),
                fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('predicted_label'),
                fn ($q) => $q->where('predicted_label', $request->string('predicted_label')))
            ->latest('id')
            ->paginate(min(50, max(1, $request->integer('per_page', 20))));

        return response()->json([
            'detections' => DiseaseDetectionResource::collection($detections),
            'meta' => [
                'current_page' => $detections->currentPage(),
                'last_page' => $detections->lastPage(),
                'per_page' => $detections->perPage(),
                'total' => $detections->total(),
            ],
        ]);
    }

    public function store(StoreDiseaseDetectionRequest $request): JsonResponse
    {
        $detection = $this->detectionService->detect(
            $request->file('image'),
            $request->user(),
            $request->context(),
        );

        $message = $detection->status?->value === 'completed'
            ? 'Health screening completed.'
            : 'Image saved, but screening could not be completed. You can retry later.';

        return response()->json([
            'message' => $message,
            'detection' => new DiseaseDetectionResource(
                $detection->load(['house', 'batch', 'uploader']),
            ),
        ], 201);
    }

    public function show(DiseaseDetection $disease_detection): JsonResponse
    {
        return response()->json([
            'detection' => new DiseaseDetectionResource(
                $disease_detection->load(['house', 'batch', 'uploader']),
            ),
        ]);
    }

    public function retry(DiseaseDetection $disease_detection): JsonResponse
    {
        $detection = $this->detectionService->retry($disease_detection);

        return response()->json([
            'message' => $detection->status?->value === 'completed'
                ? 'Health screening completed.'
                : 'Screening could not be completed. Try again later.',
            'detection' => new DiseaseDetectionResource(
                $detection->load(['house', 'batch', 'uploader']),
            ),
        ]);
    }
}
