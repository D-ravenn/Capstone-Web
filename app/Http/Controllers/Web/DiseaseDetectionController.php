<?php

namespace App\Http\Controllers\Web;

use App\Enums\DiseaseDetectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\StoreDiseaseDetectionRequest;
use App\Models\DiseaseDetection;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Services\DiseaseDetectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiseaseDetectionController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly DiseaseDetectionService $detectionService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $detections = DiseaseDetection::query()
            ->with(['house', 'batch', 'uploader'])
            ->when($request->filled('house_id'),
                fn ($q) => $q->where('poultry_house_id', $request->integer('house_id')))
            ->when($request->filled('batch_id'),
                fn ($q) => $q->where('poultry_batch_id', $request->integer('batch_id')))
            ->when($request->filled('label'),
                fn ($q) => $q->where('predicted_label', $request->string('label')))
            ->when($request->filled('status'),
                fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('date_from'),
                fn ($q) => $q->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'),
                fn ($q) => $q->whereDate('created_at', '<=', $request->string('date_to')))
            ->latest('id')
            ->paginate($this->perPage($request, 20))
            ->withQueryString();

        return view('web.disease-detection.index', [
            'detections' => $detections,
            'houses' => PoultryHouse::query()->notArchived()->orderBy('name')->get(['id', 'name']),
            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->get(['id', 'batch_code']),
            'labels' => DiseaseDetection::LABEL_DISPLAY,
            'statuses' => DiseaseDetectionStatus::cases(),
            'filters' => $request->only(['house_id', 'batch_id', 'label', 'status', 'date_from', 'date_to']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.disease-detection.create', [
            'houses' => PoultryHouse::query()->notArchived()->orderBy('name')->get(['id', 'name']),
            'batches' => PoultryBatch::query()->growing()->with('house')->orderByDesc('arrival_date')->get(),
            'disclaimer' => DiseaseDetection::DISCLAIMER,
        ]);
    }

    public function store(StoreDiseaseDetectionRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $detection = $this->detectionService->detect(
            $request->file('image'),
            $request->user(),
            $request->context(),
        );

        $flash = $detection->status === DiseaseDetectionStatus::Completed
            ? 'Health screening completed. Review the advisory result below.'
            : 'Image saved, but screening could not be completed. You can retry from the detail page.';

        return redirect()
            ->route('web.disease-detection.show', $detection)
            ->with($detection->status === DiseaseDetectionStatus::Completed ? 'success' : 'warning', $flash);
    }

    public function show(Request $request, DiseaseDetection $disease_detection): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.disease-detection.show', [
            'detection' => $disease_detection->load(['house', 'batch', 'uploader']),
        ]);
    }

    public function retry(Request $request, DiseaseDetection $disease_detection): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $detection = $this->detectionService->retry($disease_detection);

        $flash = $detection->status === DiseaseDetectionStatus::Completed
            ? 'Health screening completed.'
            : 'Screening still unavailable. Ensure the inference service is running, then try again.';

        return redirect()
            ->route('web.disease-detection.show', $detection)
            ->with($detection->status === DiseaseDetectionStatus::Completed ? 'success' : 'warning', $flash);
    }
}
