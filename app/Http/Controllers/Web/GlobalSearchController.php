<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Requests\Search\GlobalSearchRequest;
use App\Services\GlobalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly GlobalSearchService $searchService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $query = trim((string) $request->query('q', ''));
        $type = $request->query('type');
        $groups = [];
        $total = 0;
        $message = null;
        $searchError = null;

        if ($query !== '') {
            $validator = validator(
                [
                    'q' => $query,
                    'type' => $type,
                    'limit' => $request->query('limit', 10),
                ],
                (new GlobalSearchRequest)->rules(),
                (new GlobalSearchRequest)->messages(),
            );

            if ($validator->fails()) {
                $searchError = $validator->errors()->first('q')
                    ?? $validator->errors()->first();
            } else {
                $payload = $this->searchPayload($request, $validator->validated());
                $groups = $payload['groups'];
                $total = $payload['total'];
                $message = $payload['message'];
            }
        }

        return view('web.search.index', [
            'query' => $query,
            'type' => is_string($type) ? $type : null,
            'groups' => $groups,
            'total' => $total,
            'message' => $message,
            'searchError' => $searchError,
        ]);
    }

    /**
     * Live typeahead suggestions for the web search bar.
     */
    public function suggest(Request $request): JsonResponse|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([
                'query' => $query,
                'suggestions' => [],
            ]);
        }

        $validator = validator(
            [
                'q' => $query,
                'limit' => 8,
            ],
            [
                'q' => ['required', 'string', 'min:2', 'max:100'],
                'limit' => ['integer', 'min:1', 'max:20'],
            ],
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first('q'),
                'suggestions' => [],
            ], 422);
        }

        $payload = $this->searchPayload($request, $validator->validated());
        $suggestions = collect($payload['groups'])
            ->flatMap(fn (array $group) => collect($group['results'] ?? [])
                ->map(fn (array $result) => [
                    'type' => $result['type'] ?? $group['type'],
                    'label' => $group['label'] ?? '',
                    'title' => $result['title'] ?? '',
                    'subtitle' => $result['subtitle'] ?? null,
                    'status_label' => $result['status_label'] ?? null,
                    'url' => $result['url'] ?? null,
                ]))
            ->filter(fn (array $item) => filled($item['url']) && filled($item['title']))
            ->take(8)
            ->values()
            ->all();

        return response()->json([
            'query' => $query,
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * @param  array{q: string, type?: string|null, limit?: int}  $validated
     * @return array{groups: list<array<string, mixed>>, total: int, message: string|null}
     */
    private function searchPayload(Request $request, array $validated): array
    {
        $payload = $this->searchService->search(
            $request->user(),
            $validated['q'],
            $validated['type'] ?? null,
            (int) ($validated['limit'] ?? 10),
        );

        $groups = collect($payload['groups'] ?? [])
            ->map(function (array $group) {
                $group['results'] = collect($group['results'] ?? [])
                    ->map(function (array $result) {
                        $result['url'] = $this->urlFor($result);

                        return $result;
                    })
                    ->all();

                return $group;
            })
            ->all();

        return [
            'groups' => $groups,
            'total' => (int) ($payload['total'] ?? 0),
            'message' => $payload['message'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function urlFor(array $result): ?string
    {
        $type = $result['type'] ?? '';
        $id = $result['destination']['id'] ?? ($result['id'] ?? null);

        return match ($type) {
            'poultry_house' => route('web.poultry-houses.edit', $id),
            'poultry_batch' => route('web.poultry-batches.show', $id),
            'inventory_item' => route('web.inventory.show', $id),
            'feed_record' => route('web.feed-records.index'),
            'medicine_record' => route('web.medicine-records.index'),
            'mortality_record' => route('web.mortality.show', $id),
            'farm_observation' => route('web.observations.index'),
            'mortality_analysis' => route('web.mortality.show', $id),
            'visitor' => route('web.visitors.show', $id),
            'user' => route('web.users.edit', $id),
            'approval_request' => route('web.users.index'),
            'notification' => route('web.notifications.index'),
            'report_shortcut' => route('web.reports.index', ['type' => $id]),
            default => null,
        };
    }
}
