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

    /**
     * Local-development one-click sign-in for demo Manager / Secretary accounts.
     * Disabled unless config('riamel.dev_quick_login') is true (default: APP_ENV=local).
     */
    public function devQuickLogin(Request $request, string $role): RedirectResponse
    {
        abort_unless((bool) config('riamel.dev_quick_login'), 404);

        $email = match ($role) {
            'manager' => 'manager@riameldemo.test',
            'secretary' => 'secretary@riameldemo.test',
            default => null,
        };

        abort_if($email === null, 404);

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! $user->is_active || $user->isFlockman()) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Demo '.$role.' account is missing or inactive. Seed demo data first.',
                ]);
        }

        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('last_activity', now()->timestamp);
        $this->auditLog->log(AuditAction::Login, $user, $user, [
            'dev_quick_login' => true,
            'role' => $role,
        ], $request);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Welcome back, '.$user->name.' (dev quick login).');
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
