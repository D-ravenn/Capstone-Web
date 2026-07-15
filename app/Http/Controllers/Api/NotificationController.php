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
            ->when($request->string('status')->toString() === 'archived', fn ($q) => $q->whereNotNull('archived_at'))
            ->when($request->string('status')->toString() !== 'archived', fn ($q) => $q->whereNull('archived_at'))
            ->latest()
            ->paginate(30);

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

    public function markAsRead(Request $request, AppNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read.',
            'notification' => new AppNotificationResource($notification->load(['poultryHouse', 'poultryBatch'])),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->whereNull('archived_at')
            ->update(['read_at' => now()]);

        $this->sidebarBadgeService->forget($request->user());

        return response()->json(['message' => 'All notifications marked as read.']);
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
