<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppNotificationResource;
use App\Models\AppNotification;
use App\Services\NotificationService;
use App\Services\SidebarBadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly SidebarBadgeService $sidebarBadgeService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->notificationService->syncOperationalAlerts();

        $notifications = AppNotification::query()
            ->with(['poultryHouse', 'poultryBatch'])
            ->where('user_id', $request->user()->id)
            ->when($request->string('status')->toString() === 'unread', fn ($q) => $q->unread())
            ->when($request->string('status')->toString() === 'read', fn ($q) => $q->whereNotNull('read_at')->whereNull('archived_at'))
            ->when($request->string('status')->toString() === 'archived', fn ($q) => $q->whereNotNull('archived_at'))
            ->when($request->string('status')->toString() !== 'archived', fn ($q) => $q->whereNull('archived_at'))
            ->when($request->filled('module'), function ($query) use ($request) {
                $types = match ($request->string('module')->toString()) {
                    'inventory' => ['low_stock', 'critical_stock', 'expiring_inventory'],
                    'feed' => ['missing_feed'],
                    'medicine' => ['missing_medicine'],
                    'mortality' => ['mortality_alert', 'mortality_spike'],
                    'disease' => ['disease_screening_alert'],
                    'observations' => ['missing_environmental', 'environmental_alert'],
                    'visitors' => ['visitor_check_in', 'visitor_overstay', 'visitor_sanitation'],
                    'batches' => ['batch_reminder', 'harvest_age'],
                    'users' => ['approval_request', 'approval_resolved'],
                    default => [],
                };

                if ($types !== []) {
                    $query->whereIn('type', $types);
                }
            })
            ->latest()
            ->paginate($this->perPage($request, 15));

        return AppNotificationResource::collection($notifications);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $this->notificationService->syncOperationalAlerts();

        $count = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->unread()
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    /**
     * Per-module sidebar badges used by web and mobile navigation.
     */
    public function badges(Request $request): JsonResponse
    {
        $this->notificationService->syncOperationalAlerts();

        $counts = $this->sidebarBadgeService->unreadCountsFor($request->user());

        return response()->json([
            'badges' => $counts,
            'unread_count' => $counts['notifications'],
            'formatted' => collect($counts)
                ->map(fn (int $count) => $this->sidebarBadgeService->formatCount($count))
                ->all(),
        ]);
    }

    public function markAsRead(Request $request, AppNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->markAsRead();
        $this->sidebarBadgeService->forget($request->user());

        return response()->json([
            'message' => 'Notification marked as read.',
            'notification' => new AppNotificationResource($notification->load(['poultryHouse', 'poultryBatch'])),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $ids = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->whereNull('archived_at')
            ->pluck('id')
            ->all();

        if ($ids !== []) {
            AppNotification::query()
                ->whereIn('id', $ids)
                ->update(['read_at' => now()]);
        }

        $this->sidebarBadgeService->forget($request->user());

        return response()->json([
            'message' => 'All notifications marked as read.',
            'ids' => $ids,
        ]);
    }

    public function markUnread(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('id', $validated['ids'])
            ->whereNull('archived_at')
            ->update(['read_at' => null]);

        $this->sidebarBadgeService->forget($request->user());

        return response()->json(['message' => 'Notifications marked as unread.']);
    }

    public function archive(Request $request, AppNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->archive();

        return response()->json([
            'message' => 'Notification archived.',
            'notification' => new AppNotificationResource($notification->fresh(['poultryHouse', 'poultryBatch'])),
        ]);
    }
}
