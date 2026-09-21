<?php

namespace App\Http\Controllers\Web;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Models\AppNotification;
use App\Services\SidebarBadgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly SidebarBadgeService $sidebarBadgeService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        // Backward compatibility: legacy ?status=unread meant active + unread.
        $legacyStatus = $request->string('status')->toString();
        $state = $request->string('state')->toString();
        $read = $request->string('read')->toString();
        $priority = $request->string('priority')->toString();
        $type = $request->string('type')->toString();

        if ($state === '' && in_array($legacyStatus, ['active', 'archived', 'all'], true)) {
            $state = $legacyStatus;
        } elseif ($state === '' && $legacyStatus === 'unread') {
            $state = 'active';
            $read = $read !== '' ? $read : 'unread';
        } elseif ($state === '') {
            $state = 'active';
        }

        if ($read === '') {
            $read = 'all';
        }

        $notifications = AppNotification::query()
            ->with(['poultryHouse', 'poultryBatch'])
            ->where('user_id', $request->user()->id)
            ->when($state === 'active', fn ($q) => $q->whereNull('archived_at'))
            ->when($state === 'archived', fn ($q) => $q->whereNotNull('archived_at'))
            ->when($read === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($read === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->when($priority !== '', fn ($q) => $q->where('priority', $priority))
            ->when($type !== '' && array_key_exists($type, NotificationType::filterCategoryOptions()), function ($q) use ($type) {
                $types = array_map(
                    fn (NotificationType $case) => $case->value,
                    NotificationType::typesForFilterCategory($type),
                );
                $q->whereIn('type', $types);
            })
            ->latest()
            ->paginate($this->perPage($request, 30))
            ->withQueryString();

        return view('web.notifications.index', [
            'notifications' => $notifications,
            'state' => $state,
            'read' => $read,
            'priority' => $priority,
            'type' => $type,
            'typeOptions' => NotificationType::filterCategoryOptions(),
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

        // Read-state only: never archives, resolves, or deletes operational alerts.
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
