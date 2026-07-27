<?php

namespace App\Http\Controllers\Api;

use App\Enums\BatchStatus;
use App\Enums\HouseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoultryHouse\StorePoultryHouseRequest;
use App\Http\Requests\PoultryHouse\UpdatePoultryHouseRequest;
use App\Http\Resources\PoultryHouseResource;
use App\Models\PoultryHouse;
use App\Services\PoultryHouseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PoultryHouseController extends Controller
{
    public function __construct(
        private readonly PoultryHouseService $poultryHouseService,
    ) {}

    /**
     * List houses. Supports web-parity filters:
     * - view=occupied|empty|maintenance
     * - archived=include|only
     * - status=active|maintenance (raw DB status)
     * Includes house_summary counts when viewing the default active list.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $view = $request->string('view')->toString();
        $archived = $request->string('archived')->toString();

        $houses = PoultryHouse::query()
            ->with([
                'flockmen',
                'batches' => fn ($q) => $q->where('status', BatchStatus::Growing)->latest('arrival_date'),
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->string('search')}%");
            })
            ->when($request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')))
            ->when($archived === 'only', fn ($query) => $query->archived())
            ->when(! in_array($archived, ['include', 'only'], true) && $view !== 'archived',
                fn ($query) => $query->notArchived())
            ->when($view === 'occupied', function ($query) {
                $query->notArchived()->whereHas(
                    'batches',
                    fn ($b) => $b->where('status', BatchStatus::Growing),
                );
            })
            ->when($view === 'empty', function ($query) {
                $query->notArchived()
                    ->where('status', '!=', HouseStatus::Maintenance)
                    ->whereDoesntHave(
                        'batches',
                        fn ($b) => $b->where('status', BatchStatus::Growing),
                    );
            })
            ->when($view === 'maintenance', function ($query) {
                $query->notArchived()->where('status', HouseStatus::Maintenance);
            })
            ->when($view === 'archived', fn ($query) => $query->archived())
            ->orderBy('name')
            ->paginate($this->perPage($request, 15));

        $collection = PoultryHouseResource::collection($houses);

        if ($view === '' && $archived !== 'only') {
            $collection->additional([
                'house_summary' => $this->poultryHouseService->summaryStats(),
            ]);
        }

        return $collection;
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
            'house' => new PoultryHouseResource(
                $poultryHouse->load([
                    'flockmen',
                    'batches' => fn ($q) => $q->where('status', BatchStatus::Growing)->latest('arrival_date'),
                ]),
            ),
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
