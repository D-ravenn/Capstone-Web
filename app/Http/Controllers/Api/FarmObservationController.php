<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FarmObservation\StoreFarmObservationRequest;
use App\Http\Resources\FarmObservationResource;
use App\Models\FarmObservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FarmObservationController extends Controller
{
    /**
     * List farm observations. Managers and secretaries see everything;
     * flockmen only see observations for their assigned batches.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $observations = FarmObservation::query()
            ->with(['batch.house', 'recorder'])
            ->when($user->isFlockman(), function ($query) use ($user) {
                $query->whereIn(
                    'poultry_batch_id',
                    $user->assignedBatches()->select('poultry_batches.id'),
                );
            })
            ->when($request->filled('batch_id'),
                fn ($query) => $query->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($query) => $query->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($query) => $query->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date')
            ->latest('id')
            ->paginate(30);

        return FarmObservationResource::collection($observations);
    }

    /**
     * Record a daily farm observation for a batch.
     */
    public function store(StoreFarmObservationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $observation = FarmObservation::create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        app(\App\Services\NotificationService::class)
            ->notifyEnvironmentalObservation($observation->load('batch.house'));

        return response()->json([
            'message' => 'Farm observation recorded.',
            'observation' => new FarmObservationResource(
                $observation->load(['batch.house', 'recorder']),
            ),
        ], 201);
    }
}
