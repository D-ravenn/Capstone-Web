<?php

namespace App\Http\Controllers\Web;

use App\Enums\BatchStatus;
use App\Enums\HouseStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\PoultryHouse\StorePoultryHouseRequest;
use App\Http\Requests\PoultryHouse\UpdatePoultryHouseRequest;
use App\Models\PoultryHouse;
use App\Services\PoultryHouseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PoultryHouseController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly PoultryHouseService $poultryHouseService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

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
            ->when($request->string('archived')->toString() === 'only',
                fn ($query) => $query->archived())
            ->when(! in_array($request->string('archived')->toString(), ['include', 'only'], true),
                fn ($query) => $query->notArchived())
            ->when($request->string('view')->toString() === 'occupied', function ($query) {
                $query->notArchived()->whereHas('batches', fn ($b) => $b->where('status', BatchStatus::Growing));
            })
            ->when($request->string('view')->toString() === 'empty', function ($query) {
                $query->notArchived()
                    ->where('status', '!=', HouseStatus::Maintenance)
                    ->whereDoesntHave('batches', fn ($b) => $b->where('status', BatchStatus::Growing));
            })
            ->when($request->string('view')->toString() === 'maintenance', function ($query) {
                $query->notArchived()->where('status', HouseStatus::Maintenance);
            })
            ->orderBy('name')
            ->paginate($this->perPage($request, 20))
            ->withQueryString();

            $houseSummary = null;
        if ($request->string('view')->toString() === ''
            && $request->string('archived')->toString() !== 'only') {
            $houseSummary = $this->poultryHouseService->summaryStats();
        }

        return view('web.poultry-houses.index', [
            'houses' => $houses,
            'houseSummary' => $houseSummary,
            'statuses' => HouseStatus::cases(),
            'filters' => $request->only(['search', 'status', 'archived', 'view']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.poultry-houses.create', [
            'statuses' => HouseStatus::cases(),
        ]);
    }

    public function store(StorePoultryHouseRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $validated = $request->validated();
        unset($validated['image'], $validated['flockman_ids']);

        $house = $this->poultryHouseService->create(
            $validated,
            $request->file('image'),
        );

        return redirect()->route('web.poultry-houses.edit', $house)
            ->with('success', 'Poultry house created. You can place a batch in this house when it is ready.');
    }

    public function edit(Request $request, PoultryHouse $poultryHouse): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $poultryHouse->load(['flockmen']);

        return view('web.poultry-houses.edit', [
            'house' => $poultryHouse,
            'activeBatch' => $poultryHouse->activeBatch(),
            'statuses' => HouseStatus::cases(),
        ]);
    }

    public function update(UpdatePoultryHouseRequest $request, PoultryHouse $poultryHouse): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $validated = $request->validated();
        unset($validated['image'], $validated['flockman_ids']);

        $this->poultryHouseService->update(
            $poultryHouse,
            $validated,
            $request->file('image'),
        );

        return redirect()->route('web.poultry-houses.index')
            ->with('success', 'Poultry house updated successfully.');
    }

    public function archive(Request $request, PoultryHouse $poultryHouse): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can archive houses.');
        }

        if ($poultryHouse->isArchived()) {
            return back()->with('error', 'This poultry house is already archived.');
        }

        $this->poultryHouseService->archive($poultryHouse);

        return back()->with('success', 'Poultry house archived.');
    }

    public function unarchive(Request $request, PoultryHouse $poultryHouse): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can restore houses.');
        }

        if (! $poultryHouse->isArchived()) {
            return back()->with('error', 'This poultry house is not archived.');
        }

        $this->poultryHouseService->restore($poultryHouse);

        return back()->with('success', 'Poultry house restored.');
    }
}
