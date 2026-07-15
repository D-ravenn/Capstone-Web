<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Search\GlobalSearchRequest;
use App\Services\GlobalSearchService;
use Illuminate\Http\JsonResponse;

class GlobalSearchController extends Controller
{
    public function __construct(
        private readonly GlobalSearchService $searchService,
    ) {}

    public function __invoke(GlobalSearchRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = $validated['q'];
        $type = $validated['type'] ?? null;
        $limit = (int) ($validated['limit'] ?? GlobalSearchService::DEFAULT_LIMIT);

        $payload = $this->searchService->search(
            $request->user(),
            $query,
            $type,
            $limit,
        );

        return response()->json($payload);
    }
}
