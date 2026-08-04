<?php



namespace App\Http\Controllers\Web;



use App\Http\Controllers\Controller;

use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;

use App\Http\Controllers\Web\Concerns\ResolvesPageSize;

use App\Http\Requests\MortalityRecord\StoreMortalityPhotosRequest;

use App\Http\Requests\MortalityRecord\StoreMortalityRecordRequest;

use App\Models\MortalityImage;

use App\Models\MortalityRecord;

use App\Models\PoultryBatch;

use App\Services\MortalityAnalysisService;

use App\Services\MortalityImageService;

use App\Services\MortalityRecordService;

use App\Services\NotificationService;

use Illuminate\Http\RedirectResponse;

use Illuminate\Http\Request;

use Illuminate\Validation\ValidationException;

use Illuminate\View\View;

use Throwable;



class MortalityController extends Controller

{

    use BlocksFlockmanAccess;

    use ResolvesPageSize;



    public function __construct(

        private readonly MortalityAnalysisService $analysisService,

        private readonly MortalityImageService $imageService,

        private readonly MortalityRecordService $mortalityService,

        private readonly NotificationService $notificationService,

    ) {}



    public function index(Request $request): View|RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        $records = MortalityRecord::query()

            ->with(['batch.house', 'recorder', 'analysis'])

            ->withCount('images')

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



        return view('web.mortality.index', [

            'records' => $records,

            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->get(['id', 'batch_code']),

            'filters' => $request->only(['batch_id', 'date_from', 'date_to']),

        ]);

    }



    public function analysisHub(Request $request): View|RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        $records = MortalityRecord::query()

            ->with(['batch.house', 'analysis'])

            ->withCount('images')

            ->latest('record_date')

            ->latest('id')

            ->paginate($this->perPage($request, 30));



        return view('web.mortality.analysis-hub', [

            'records' => $records,

        ]);

    }



    public function create(Request $request): View|RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        return view('web.mortality.create', [

            'batches' => PoultryBatch::query()->growing()->with('house')->orderByDesc('arrival_date')->get(),

            'maxPhotos' => MortalityImageService::MAX_IMAGES_PER_RECORD,

        ]);

    }



    public function store(StoreMortalityRecordRequest $request): RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        try {

            $result = $this->mortalityService->record(
                $request->validated(),
                $request->user(),
                $request->photoFiles(),
            );
            $record = $result->record;
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (! $result->replayed) {
            $this->notificationService->notifyMortalityRecorded($record->load('batch'));
        }

        return redirect()->route('web.mortality.show', $record)
            ->with('success', $result->replayed ? 'Mortality already recorded.' : 'Mortality recorded.');

    }



    public function show(Request $request, MortalityRecord $mortality): View|RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        $mortality->load(['batch.house', 'recorder', 'images.uploader', 'analysis.analyzer']);



        return view('web.mortality.show', [

            'record' => $mortality,

            'maxPhotos' => MortalityImageService::MAX_IMAGES_PER_RECORD,

        ]);

    }



    public function storePhotos(StoreMortalityPhotosRequest $request, MortalityRecord $mortality): RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        try {

            $this->imageService->storeMany(

                $mortality,

                $request->photoFiles(),

                $request->user(),

            );

        } catch (ValidationException $e) {

            throw $e;

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }



        return redirect()->route('web.mortality.show', $mortality)

            ->with('success', 'Photos uploaded.');

    }



    public function destroyPhoto(Request $request, MortalityRecord $mortality, MortalityImage $photo): RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        if ($photo->mortality_record_id !== $mortality->id) {

            abort(404);

        }



        $this->imageService->delete($photo);



        return redirect()->route('web.mortality.show', $mortality)

            ->with('success', 'Photo removed.');

    }



    public function analyze(Request $request, MortalityRecord $mortality): RedirectResponse

    {

        if ($redirect = $this->blockFlockman($request)) {

            return $redirect;

        }



        if (! $request->user()->isManager()) {

            return back()->with('error', 'Only the farm manager can run AI mortality analysis.');

        }



        try {

            $this->analysisService->analyze(

                $mortality->load(['batch', 'images']),

                $request->user(),

            );

        } catch (ValidationException $e) {

            return back()->withErrors($e->errors());

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }



        return redirect()->route('web.mortality.show', $mortality)

            ->with('success', 'Mortality analysis completed.');

    }

}


