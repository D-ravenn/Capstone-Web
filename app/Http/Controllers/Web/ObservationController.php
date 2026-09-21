<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\FarmObservation\StoreFarmObservationRequest;
use App\Models\FarmObservation;
use App\Models\PoultryBatch;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObservationController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $observations = FarmObservation::query()
            ->with(['batch.house', 'recorder'])
            ->when($request->filled('batch_id'),
                fn ($query) => $query->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('date_from'),
                fn ($query) => $query->whereDate('record_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($query) => $query->whereDate('record_date', '<=', $request->string('date_to')))
            ->latest('record_date')
            ->latest('id')
            ->paginate($this->perPage($request, 30))
            ->withQueryString();

        return view('web.observations.index', [
            'observations' => $observations,
            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->get(['id', 'batch_code']),
            'filters' => $request->only(['batch_id', 'date_from', 'date_to']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.observations.create', [
            'batches' => PoultryBatch::query()->growing()->with('house')->orderByDesc('arrival_date')->get(),
            'healthTerms' => \App\Support\FarmHealthTerms::defaults(),
        ]);
    }

    public function store(StoreFarmObservationRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $observation = FarmObservation::create([
            ...$request->validated(),
            'recorded_by' => $request->user()->id,
        ]);

        $this->notificationService->notifyEnvironmentalObservation(
            $observation->load('batch.house'),
        );

        return redirect()->route('web.observations.index')
            ->with('success', 'Environmental observation recorded.');
    }
}
