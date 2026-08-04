<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApprovalRequestResource;
use App\Models\ApprovalRequest;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ApprovalRequestController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Managers see every request; secretaries see only their own.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $requests = ApprovalRequest::query()
            ->with(['requester', 'reviewer', 'subjectUser'])
            ->when(! $request->user()->isManager(),
                fn ($query) => $query->where('requested_by', $request->user()->id))
            ->when($request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate($this->perPage($request, 15));

        return ApprovalRequestResource::collection($requests);
    }

    /**
     * Approve a pending request and apply its effect
     * (for user registrations: activate the account).
     */
    public function approve(Request $request, ApprovalRequest $approvalRequest): JsonResponse
    {
        if (! $approvalRequest->isPending()) {
            return response()->json([
                'message' => 'This request has already been reviewed.',
            ], 422);
        }

        DB::transaction(function () use ($request, $approvalRequest) {
            $approvalRequest->update([
                'status' => ApprovalStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($approvalRequest->type === ApprovalType::UserRegistration) {
                $approvalRequest->subjectUser?->update(['is_active' => true]);
            }
        });

        $this->notificationService->resolveApprovalRequestAlerts($approvalRequest);

        if ($approvalRequest->requester) {
            $this->notificationService->notify(
                $approvalRequest->requester,
                NotificationType::ApprovalResolved,
                'Registration approved',
                "Your registration request for {$approvalRequest->subjectUser?->name} was approved.",
                \App\Enums\NotificationPriority::Informational,
                null,
                null,
                ['approval_request_id' => $approvalRequest->id, 'status' => 'approved'],
            );
        }

        return response()->json([
            'message' => 'Request approved.',
            'request' => new ApprovalRequestResource(
                $approvalRequest->fresh(['requester', 'reviewer', 'subjectUser'])
            ),
        ]);
    }

    /**
     * Reject a pending request; the subject account stays inactive.
     */
    public function reject(Request $request, ApprovalRequest $approvalRequest): JsonResponse
    {
        if (! $approvalRequest->isPending()) {
            return response()->json([
                'message' => 'This request has already been reviewed.',
            ], 422);
        }

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $approvalRequest->update([
            'status' => ApprovalStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        $this->notificationService->resolveApprovalRequestAlerts($approvalRequest);

        if ($approvalRequest->requester) {
            $this->notificationService->notify(
                $approvalRequest->requester,
                NotificationType::ApprovalResolved,
                'Registration rejected',
                "Your registration request for {$approvalRequest->subjectUser?->name} was rejected.",
                \App\Enums\NotificationPriority::Informational,
                null,
                null,
                ['approval_request_id' => $approvalRequest->id, 'status' => 'rejected'],
            );
        }

        return response()->json([
            'message' => 'Request rejected.',
            'request' => new ApprovalRequestResource(
                $approvalRequest->fresh(['requester', 'reviewer', 'subjectUser'])
            ),
        ]);
    }
}
