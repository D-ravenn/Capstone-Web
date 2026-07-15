<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        /** @var User $user */
        $user = $request->user();
        $summary = $this->dashboardService->summary($user, $request->only(['month', 'house_id', 'batch_id']));

        return view('dashboard', [
            'user' => $user,
            'summary' => $summary,
        ]);
    }
}
