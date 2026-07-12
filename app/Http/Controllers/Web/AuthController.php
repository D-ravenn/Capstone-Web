<?php

namespace App\Http\Controllers\Web;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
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
        $throttleKey = 'login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Too many login attempts. Try again in {$seconds} seconds."]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'The email or password you entered is incorrect. Please try again.']);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This account has been deactivated. Contact the farm manager.']);
        }

        if ($user->isFlockman()) {
            Auth::logout();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Flockmen must use the mobile application to sign in.']);
        }

        $request->session()->regenerate();
        $request->session()->put('last_activity', now()->timestamp);

        RateLimiter::clear($throttleKey);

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
