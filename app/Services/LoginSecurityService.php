<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Central login hardening for web sessions and API tokens.
 *
 * Attack scenarios addressed:
 * - Credential stuffing: per-IP and per-email rate limits
 * - User enumeration via timing: always run bcrypt verify against a dummy hash
 * - User enumeration via errors: generic failure copy for invalid credentials
 * - Session fixation: callers must regenerate session after successful web login
 */
class LoginSecurityService
{
    /**
     * Public bcrypt hash used when no account exists so verification timing stays uniform.
     * Prevents attackers from inferring valid emails from Hash::check duration alone.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {}

    public function isLockedOut(string $email, string $ip): bool
    {
        return $this->lockoutSecondsRemaining($email, $ip) > 0;
    }

    public function lockoutSecondsRemaining(string $email, string $ip): int
    {
        $keys = [$this->ipKey($ip), $this->emailKey($email)];

        return collect($keys)
            ->map(fn (string $key) => RateLimiter::tooManyAttempts($key, $this->maxAttemptsForKey($key))
                ? RateLimiter::availableIn($key)
                : 0)
            ->max() ?? 0;
    }

    public function recordFailedAttempt(string $email, string $ip, ?Request $request = null): void
    {
        $decay = $this->lockoutSeconds();

        RateLimiter::hit($this->ipKey($ip), $decay);
        RateLimiter::hit($this->emailKey($email), $decay);

        Log::warning('Login attempt failed', [
            'email_hash' => hash('sha256', Str::lower(trim($email))),
            'ip' => $ip,
        ]);

        $this->auditLog->log(
            AuditAction::LoginFailed,
            null,
            null,
            ['email' => Str::lower(trim($email))],
            $request,
        );
    }

    public function clearAttempts(string $email, string $ip): void
    {
        RateLimiter::clear($this->ipKey($ip));
        RateLimiter::clear($this->emailKey($email));
    }

    /**
     * Verify credentials without leaking whether the email exists.
     */
    public function findAuthenticatedUser(string $email, string $password): ?User
    {
        $normalizedEmail = Str::lower(trim($email));
        $user = User::query()->where('email', $normalizedEmail)->first();

        $hash = $user?->password ?? self::DUMMY_PASSWORD_HASH;
        $passwordMatches = Hash::check($password, $hash);

        if (! $user || ! $passwordMatches) {
            return null;
        }

        return $user;
    }

    public function genericFailureMessage(): string
    {
        return 'The email or password you entered is incorrect. Please try again.';
    }

    public function lockoutMessage(int $seconds): string
    {
        return "Too many login attempts. Try again in {$seconds} seconds.";
    }

    /**
     * @return array{email: array<int, string>, password: array<int, string>}
     */
    public function credentialRules(): array
    {
        return [
            // Length cap prevents bcrypt DoS via oversized passwords (bcrypt truncates at 72 bytes).
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }

    private function ipKey(string $ip): string
    {
        return 'login:ip:'.sha1($ip);
    }

    private function emailKey(string $email): string
    {
        return 'login:email:'.hash('sha256', Str::lower(trim($email)));
    }

    private function maxAttemptsForKey(string $key): int
    {
        return str_contains($key, 'login:email:')
            ? (int) config('riamel.login.max_attempts_per_email', 5)
            : (int) config('riamel.login.max_attempts_per_ip', 10);
    }

    private function lockoutSeconds(): int
    {
        return (int) config('riamel.login.lockout_seconds', 900);
    }
}
