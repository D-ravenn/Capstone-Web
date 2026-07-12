<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MortalityAnalysisResource;
use App\Models\MortalityRecord;
use App\Services\MortalityAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MortalityAnalysisController extends Controller
{
    public function __construct(
        private readonly MortalityAnalysisService $analysisService,
    ) {}

    /**
     * Run AI-assisted mortality analysis using historical mortality
     * records and environmental observations (advisory only).
     */
    public function store(Request $request, MortalityRecord $mortalityRecord): JsonResponse
    {
        $analysis = $this->analysisService->analyze(
            $mortalityRecord->load(['batch', 'images']),
            $request->user(),
        );

        return response()->json([
            'message' => 'Mortality analysis completed.',
            'analysis' => new MortalityAnalysisResource(
                $analysis->load(['mortalityRecord.batch', 'image', 'analyzer']),
            ),
        ], 201);
    }

    /**
     * View stored analysis for a mortality record.
     */
    public function show(MortalityRecord $mortalityRecord): JsonResponse
    {
        $analysis = $mortalityRecord->analysis()
            ->with(['mortalityRecord.batch', 'image', 'analyzer'])
            ->first();

        if ($analysis === null) {
            return response()->json(['message' => 'No analysis found for this record.'], 404);
        }

        return response()->json([
            'analysis' => new MortalityAnalysisResource($analysis),
        ]);
    }
}
