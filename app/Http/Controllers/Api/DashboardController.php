<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    /**
     * Role-aware dashboard summary for the mobile home screen.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->dashboardService->summary($request->user()),
        );
    }
}
