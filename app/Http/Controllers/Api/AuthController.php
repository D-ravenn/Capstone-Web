<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\LoginSecurityService;
use App\Services\UserProfilePhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly LoginSecurityService $loginSecurity,
        private readonly UserProfilePhotoService $profilePhotos,
    ) {}

    /**
     * Authenticate a user and issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');
        $ip = (string) $request->ip();

        if ($this->loginSecurity->isLockedOut($email, $ip)) {
            $seconds = $this->loginSecurity->lockoutSecondsRemaining($email, $ip);

            throw ValidationException::withMessages([
                'email' => [$this->loginSecurity->lockoutMessage($seconds)],
            ]);
        }

        $user = $this->loginSecurity->findAuthenticatedUser($email, $password);

        if (! $user) {
            $this->loginSecurity->recordFailedAttempt($email, $ip, $request);

            throw ValidationException::withMessages([
                'email' => [$this->loginSecurity->genericFailureMessage()],
            ]);
        }

        if (! $user->is_active) {
            $this->loginSecurity->recordFailedAttempt($email, $ip, $request);

            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated. Contact the farm manager.'],
            ]);
        }

        $token = $user->createToken($request->validated('device_name') ?? 'api')->plainTextToken;

        $this->loginSecurity->clearAttempts($email, $ip);
        $this->auditLog->log(AuditAction::Login, $user, $user, ['channel' => 'api'], $request);

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Revoke the token used on the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return the authenticated user's profile.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    /**
     * Update the authenticated user's own profile and optional photo.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo_path'] = $this->profilePhotos->store(
                $user,
                $request->file('profile_photo'),
            );
        } elseif ($request->boolean('remove_profile_photo')) {
            $this->profilePhotos->delete($user);
            $validated['profile_photo_path'] = null;
        }

        unset($validated['profile_photo'], $validated['remove_profile_photo']);

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => new UserResource($user->fresh()),
        ]);
    }
}
