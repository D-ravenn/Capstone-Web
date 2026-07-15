<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Models\AppNotification;
use App\Services\NotificationService;
use App\Services\SidebarBadgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly SidebarBadgeService $sidebarBadgeService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $this->notificationService->syncOperationalAlerts();

        $status = $request->string('status')->toString() ?: 'active';
        $priority = $request->string('priority')->toString();

        $notifications = AppNotification::query()
            ->with(['poultryHouse', 'poultryBatch'])
            ->where('user_id', $request->user()->id)
            ->when($status === 'unread', fn ($q) => $q->unread())
            ->when($status === 'archived', fn ($q) => $q->whereNotNull('archived_at'))
            ->when($status === 'active', fn ($q) => $q->whereNull('archived_at'))
            ->when($priority !== '', fn ($q) => $q->where('priority', $priority))
            ->latest()
            ->paginate($this->perPage($request, 30))
            ->withQueryString();

        return view('web.notifications.index', [
            'notifications' => $notifications,
            'status' => $status,
            'priority' => $priority,
        ]);
    }

    public function markRead(Request $request, AppNotification $notification): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->whereNull('archived_at')
            ->update(['read_at' => now()]);

        $this->sidebarBadgeService->forget($request->user());

        return back()->with('success', 'All notifications marked as read.');
    }

    public function archive(Request $request, AppNotification $notification): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->archive();

        return back()->with('success', 'Notification archived.');
    }
}
