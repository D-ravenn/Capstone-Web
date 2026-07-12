<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Requests\Dashboard\SaveDashboardLayoutRequest;
use App\Services\DashboardLayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardLayoutController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly DashboardLayoutService $layoutService,
    ) {}

    public function save(SaveDashboardLayoutRequest $request): JsonResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $this->layoutService->save($request->user(), $request->validated('layout'));

        return response()->json(['message' => 'Dashboard layout saved.']);
    }

    public function reset(Request $request): JsonResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $this->layoutService->reset($request->user());

        return response()->json([
            'message' => 'Dashboard layout restored.',
            'layout' => $this->layoutService->defaultLayout(),
        ]);
    }
}
