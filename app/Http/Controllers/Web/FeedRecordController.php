<?php

namespace App\Http\Controllers\Web;

use App\Enums\InventoryCategory;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\FeedRecord\StoreFeedRecordRequest;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Services\FeedRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class FeedRecordController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly FeedRecordService $feedRecordService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $records = FeedRecord::query()
            ->with(['batch.house', 'item', 'recorder'])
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

        return view('web.feed-records.index', [
            'records' => $records,
            'batches' => PoultryBatch::query()->orderByDesc('arrival_date')->get(['id', 'batch_code']),
            'filters' => $request->only(['batch_id', 'date_from', 'date_to']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager() && ! $request->user()->isSecretary()) {
            return redirect()->route('web.feed-records.index')
                ->with('error', 'Only the farm manager or secretary can create feed records on the web portal.');
        }

        return view('web.feed-records.create', [
            'batches' => PoultryBatch::query()->growing()->with('house')->orderByDesc('arrival_date')->get(),
            'feedItems' => InventoryItem::query()
                ->where('category', InventoryCategory::Feed)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(StoreFeedRecordRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager() && ! $request->user()->isSecretary()) {
            return redirect()->route('web.feed-records.index')
                ->with('error', 'Only the farm manager or secretary can create feed records on the web portal.');
        }

        try {
            $this->feedRecordService->create($request->validated(), $request->user());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('web.feed-records.index')
            ->with('success', 'Feed consumption recorded.');
    }
}
