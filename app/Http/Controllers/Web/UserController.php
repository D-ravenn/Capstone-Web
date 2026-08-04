<?php

namespace App\Http\Controllers\Web;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\AuditAction;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BlocksFlockmanAccess;
use App\Http\Controllers\Web\Concerns\ResolvesPageSize;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\ApprovalRequest;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\PoultryHouseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    use BlocksFlockmanAccess;
    use ResolvesPageSize;

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLog,
        private readonly PoultryHouseService $poultryHouseService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->when($request->filled('status'), fn ($query) => $query->where(
                'is_active',
                $request->string('status')->toString() === 'active'
            ))
            ->orderBy('name')
            ->paginate($this->perPage($request, 20))
            ->withQueryString();

        return view('web.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'filters' => $request->only(['search', 'role', 'status']),
            'pendingApprovals' => $request->user()->isManager()
                ? ApprovalRequest::query()
                    ->with(['requester', 'subjectUser'])
                    ->where('status', ApprovalStatus::Pending)
                    ->latest()
                    ->get()
                : collect(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        return view('web.users.create', [
            'roles' => UserRole::cases(),
            'houses' => $this->activeHouses(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        $actor = $request->user();
        $isManager = $actor->isManager();
        $validated = $request->validated();
        $houseIds = isset($validated['poultry_house_id'])
            ? [(int) $validated['poultry_house_id']]
            : [];
        unset($validated['poultry_house_id']);

        DB::transaction(function () use ($validated, $actor, $isManager, $houseIds) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['role'],
                'password' => $validated['password'],
                'is_active' => $isManager,
            ]);

            $this->poultryHouseService->syncAssignedHouses($user, $houseIds);

            if (! $isManager) {
                $approval = ApprovalRequest::create([
                    'type' => ApprovalType::UserRegistration,
                    'status' => ApprovalStatus::Pending,
                    'requested_by' => $actor->id,
                    'subject_user_id' => $user->id,
                    'payload' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role->value,
                    ],
                ]);

                $this->notificationService->notifyManagers(
                    NotificationType::ApprovalRequest,
                    'New user registration',
                    "{$actor->name} submitted {$user->name} for approval.",
                    data: [
                        'approval_type' => 'user_registration',
                        'user_id' => $user->id,
                        'approval_request_id' => $approval->id,
                    ],
                    dedupeKey: 'approval-request-'.$approval->id,
                );
            }
        });

        $message = $isManager
            ? 'User created successfully.'
            : 'User registered. The account will stay inactive until the farm manager approves it.';

        return redirect()->route('web.users.index')->with('success', $message);
    }

    public function edit(Request $request, User $user): View|RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return redirect()->route('web.users.index')
                ->with('error', 'Only the farm manager can update users.');
        }

        $user->load('assignedHouses');

        return view('web.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
            'houses' => $this->activeHouses(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return redirect()->route('web.users.index')
                ->with('error', 'Only the farm manager can update users.');
        }

        $validated = $request->validated();
        $houseIds = isset($validated['poultry_house_id'])
            ? [(int) $validated['poultry_house_id']]
            : [];
        unset($validated['poultry_house_id']);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        DB::transaction(function () use ($user, $validated, $houseIds) {
            $user->update($validated);
            $this->poultryHouseService->syncAssignedHouses($user->fresh(), $houseIds);
        });

        return redirect()->route('web.users.index')->with('success', 'User updated successfully.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return redirect()->route('web.users.index')
                ->with('error', 'Only the farm manager can deactivate users.');
        }

        if ($request->user()->is($user)) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isManager()) {
            return back()->with('error', 'Manager accounts cannot be deactivated. The farm must always retain an active manager.');
        }

        $user->update(['is_active' => false]);
        $user->tokens()->delete();

        $this->auditLog->log(AuditAction::DeactivateUser, $request->user(), $user, [], $request);

        return back()->with('success', 'User deactivated.');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        if ($redirect = $this->blockFlockman($request)) {
            return $redirect;
        }

        if (! $request->user()->isManager()) {
            return redirect()->route('web.users.index')
                ->with('error', 'Only the farm manager can reactivate users.');
        }

        $hasPendingRegistration = ApprovalRequest::query()
            ->where('subject_user_id', $user->id)
            ->where('type', ApprovalType::UserRegistration)
            ->where('status', ApprovalStatus::Pending)
            ->exists();

        if ($hasPendingRegistration) {
            return back()->with('error', 'This account has a pending registration request. Approve or reject it instead.');
        }

        $user->update(['is_active' => true]);

        $this->auditLog->log(AuditAction::ReactivateUser, $request->user(), $user, [], $request);

        return back()->with('success', 'User reactivated.');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, PoultryHouse>
     */
    private function activeHouses()
    {
        return PoultryHouse::query()
            ->notArchived()
            ->orderBy('name')
            ->get();
    }
}
