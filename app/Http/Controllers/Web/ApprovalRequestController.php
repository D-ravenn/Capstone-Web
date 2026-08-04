<?php

namespace App\Http\Controllers\Web;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\AuditAction;
use App\Enums\NotificationPriority;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Models\ApprovalRequest;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalRequestController extends Controller
{
    use BlocksFlockmanAccess;

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLog,
    ) {}

    public function approve(Request $request, ApprovalRequest $approvalRequest): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can approve requests.');
        }

        if (! $approvalRequest->isPending()) {
            return back()->with('error', 'This request has already been reviewed.');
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

        $this->auditLog->log(AuditAction::Approve, $request->user(), $approvalRequest, [
            'type' => $approvalRequest->type->value,
        ], $request);

        $this->notificationService->resolveApprovalRequestAlerts($approvalRequest);

        if ($approvalRequest->requester) {
            $this->notificationService->notify(
                $approvalRequest->requester,
                NotificationType::ApprovalResolved,
                'Registration approved',
                "Your registration request for {$approvalRequest->subjectUser?->name} was approved.",
                NotificationPriority::Informational,
                null,
                null,
                ['approval_request_id' => $approvalRequest->id, 'status' => 'approved'],
            );
        }

        return back()->with('success', 'Registration approved successfully.');
    }

    public function reject(Request $request, ApprovalRequest $approvalRequest): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return back()->with('error', 'Only the farm manager can reject requests.');
        }

        if (! $approvalRequest->isPending()) {
            return back()->with('error', 'This request has already been reviewed.');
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

        $this->auditLog->log(AuditAction::Reject, $request->user(), $approvalRequest, [
            'type' => $approvalRequest->type->value,
        ], $request);

        $this->notificationService->resolveApprovalRequestAlerts($approvalRequest);

        if ($approvalRequest->requester) {
            $this->notificationService->notify(
                $approvalRequest->requester,
                NotificationType::ApprovalResolved,
                'Registration rejected',
                "Your registration request for {$approvalRequest->subjectUser?->name} was rejected.",
                NotificationPriority::Informational,
                null,
                null,
                ['approval_request_id' => $approvalRequest->id, 'status' => 'rejected'],
            );
        }

        return back()->with('success', 'Registration rejected.');
    }
}
