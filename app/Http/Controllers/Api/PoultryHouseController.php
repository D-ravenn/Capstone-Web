<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PoultryHouse\StorePoultryHouseRequest;
use App\Http\Requests\PoultryHouse\UpdatePoultryHouseRequest;
use App\Http\Resources\PoultryHouseResource;
use App\Models\PoultryHouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PoultryHouseController extends Controller
{
    public function __construct(
    private readonly \App\Services\PoultryHouseService $poultryHouseService,
) {}
    /**
     * List houses. Archived houses are hidden unless requested via
     * ?archived=include (everything) or ?archived=only.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $houses = PoultryHouse::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->string('search')}%");
            })
            ->when($request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->string('archived')->toString() === 'only',
                fn ($query) => $query->archived())
            ->when(! in_array($request->string('archived')->toString(), ['include', 'only'], true),
                fn ($query) => $query->notArchived())
            ->orderBy('name')
            ->paginate(20);

        return PoultryHouseResource::collection($houses);
    }

    public function store(StorePoultryHouseRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $flockmanIds = $validated['flockman_ids'] ?? [];
        unset($validated['flockman_ids'], $validated['image']);

        $house = $this->poultryHouseService->create(
            $validated,
            $request->file('image'),
            $flockmanIds,
        );

        return response()->json([
            'message' => 'Poultry house created successfully.',
            'house' => new PoultryHouseResource($house->load('flockmen')),
        ], 201);
    }

    public function show(PoultryHouse $poultryHouse): JsonResponse
    {
        return response()->json([
            'house' => new PoultryHouseResource($poultryHouse->load('flockmen')),
        ]);
    }

    public function update(
        UpdatePoultryHouseRequest $request,
        PoultryHouse $poultryHouse,
    ): JsonResponse {
        $validated = $request->validated();
        $flockmanIds = array_key_exists('flockman_ids', $validated)
            ? ($validated['flockman_ids'] ?? [])
            : null;
        unset($validated['flockman_ids'], $validated['image']);

        $house = $this->poultryHouseService->update(
            $poultryHouse,
            $validated,
            $request->file('image'),
            $flockmanIds,
        );

        return response()->json([
            'message' => 'Poultry house updated successfully.',
            'house' => new PoultryHouseResource($house->loadMissing('flockmen')),
        ]);
    }

    /**
     * Archive a house instead of deleting it so historical batch and
     * monitoring records stay intact.
     *
     * Note: once Module 4 (batches) exists, archiving must be blocked
     * while the house holds an active batch.
     */
    public function archive(PoultryHouse $poultryHouse): JsonResponse
{
    if ($poultryHouse->isArchived()) {
        return response()->json([
            'message' => 'This poultry house is already archived.',
        ], 422);
    }

    $house = $this->poultryHouseService->archive($poultryHouse);

    return response()->json([
        'message' => 'Poultry house archived.',
        'house' => new PoultryHouseResource($house),
    ]);
}

    public function unarchive(PoultryHouse $poultryHouse): JsonResponse
{
    if (! $poultryHouse->isArchived()) {
        return response()->json([
            'message' => 'This poultry house is not archived.',
        ], 422);
    }

    $house = $this->poultryHouseService->restore($poultryHouse);

    return response()->json([
        'message' => 'Poultry house restored.',
        'house' => new PoultryHouseResource($house),
    ]);
}   
}
