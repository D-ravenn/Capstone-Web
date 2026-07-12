<?php

namespace App\Http\Controllers\Web;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\LoginSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly LoginSecurityService $loginSecurity,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate($this->loginSecurity->credentialRules());
        $email = $credentials['email'];
        $ip = (string) $request->ip();

        if ($this->loginSecurity->isLockedOut($email, $ip)) {
            $seconds = $this->loginSecurity->lockoutSecondsRemaining($email, $ip);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->loginSecurity->lockoutMessage($seconds)]);
        }

        $user = $this->loginSecurity->findAuthenticatedUser($email, $credentials['password']);

        if (! $user) {
            $this->loginSecurity->recordFailedAttempt($email, $ip, $request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->loginSecurity->genericFailureMessage()]);
        }

        if (! $user->is_active) {
            Auth::logout();
            $this->loginSecurity->recordFailedAttempt($email, $ip, $request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This account has been deactivated. Contact the farm manager.']);
        }

        if ($user->isFlockman()) {
            Auth::logout();
            $this->loginSecurity->recordFailedAttempt($email, $ip, $request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Flockmen must use the mobile application to sign in.']);
        }

        Auth::login($user, $request->boolean('remember'));

        // Session fixation defense: new session ID after authentication.
        $request->session()->regenerate();
        $request->session()->put('last_activity', now()->timestamp);

        $this->loginSecurity->clearAttempts($email, $ip);
        $this->auditLog->log(AuditAction::Login, $user, $user, [], $request);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Welcome back, '.$user->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user) {
            $user->tokens()->delete();
            $this->auditLog->log(AuditAction::Logout, $user, $user, [], $request);
        }

        Auth::logout();

        // Server-side session destruction — client-only logout is insufficient.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been logged out safely.');
    }

    public function keepAlive(Request $request): \Illuminate\Http\JsonResponse
    {
        if (! $request->user()) {
            return response()->json(['ok' => false], 401);
        }

        $request->session()->put('last_activity', now()->timestamp);

        return response()->json(['ok' => true]);
    }
}
