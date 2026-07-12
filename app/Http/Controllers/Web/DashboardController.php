<?php

namespace App\Http\Controllers\Web;

use App\Enums\NotificationPriority;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\AppNotification;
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

        $recentNotifications = AppNotification::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest()
            ->limit(15)
            ->get();

        $notificationsByPriority = [
            'critical' => $recentNotifications->where('priority', NotificationPriority::Critical)->values(),
            'warning' => $recentNotifications->where('priority', NotificationPriority::Warning)->values(),
            'informational' => $recentNotifications->where('priority', NotificationPriority::Informational)->values(),
        ];

        $layoutService = app(\App\Services\DashboardLayoutService::class);

        return view('dashboard', [
            'user' => $user,
            'summary' => $summary,
            'recentNotifications' => $recentNotifications,
            'notificationsByPriority' => $notificationsByPriority,
            'dashboardLayout' => $layoutService->forUser($user),
            'filterHouses' => \App\Models\PoultryHouse::query()->notArchived()->orderBy('name')->get()->unique(fn ($h) => strtolower($h->name))->values(),
            'filterBatches' => \App\Models\PoultryBatch::query()->orderByDesc('arrival_date')->limit(30)->get(),
        ]);
    }
}
