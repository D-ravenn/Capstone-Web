<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PoultryHouseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly PoultryHouseService $poultryHouseService,
    ) {}
    /**
     * List users with optional search and role/status filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->string('status')->toString() === 'active'))
            ->orderBy('name')
            ->paginate($this->perPage($request, 15));

        return UserResource::collection($users);
    }

    /**
     * Create a user. Manager-created accounts are active immediately;
     * secretary-created accounts start inactive with a pending approval
     * request so the manager always knows about new workers.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $actor = $request->user();
        $isManager = $actor->isManager();
        $validated = $request->validated();
        $houseIds = isset($validated['poultry_house_id'])
            ? [(int) $validated['poultry_house_id']]
            : [];
        unset($validated['poultry_house_id']);

        $user = DB::transaction(function () use ($validated, $actor, $isManager, $houseIds) {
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

            return $user->load('assignedHouses');
        });

        return response()->json([
            'message' => $isManager
                ? 'User created successfully.'
                : 'User registered. The account will stay inactive until the farm manager approves it.',
            'user' => new UserResource($user),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['user' => new UserResource($user->load('assignedHouses'))]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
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

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => new UserResource($user->fresh()->load('assignedHouses')),
        ]);
    }

    /**
     * Deactivate an account instead of deleting it, keeping records traceable.
     */
    public function deactivate(Request $request, User $user): JsonResponse
    {
        if ($request->user()->is($user)) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 422);
        }

    if (
    $user->isManager() &&
    User::where('role', UserRole::Manager)
        ->where('is_active', true)
        ->count() <= 1
) {
    return response()->json([
        'message' => 'The last active farm manager cannot be deactivated.',
    ], 422);
}

        $user->update(['is_active' => false]);
        $user->tokens()->delete();

        return response()->json([
            'message' => 'User deactivated.',
            'user' => new UserResource($user),
        ]);
    }

    public function reactivate(User $user): JsonResponse
    {
        // Accounts still awaiting registration approval must go through
        // the approval flow, not direct reactivation.
        $hasPendingRegistration = ApprovalRequest::query()
            ->where('subject_user_id', $user->id)
            ->where('type', ApprovalType::UserRegistration)
            ->where('status', ApprovalStatus::Pending)
            ->exists();

        if ($hasPendingRegistration) {
            return response()->json([
                'message' => 'This account has a pending registration request. Approve or reject it instead.',
            ], 422);
        }

        $user->update(['is_active' => true]);

        return response()->json([
            'message' => 'User reactivated.',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Role options for form dropdowns.
     */
    public function roles(): JsonResponse
    {
        return response()->json([
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ]),
        ]);
    }
}
