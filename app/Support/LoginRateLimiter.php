<?php

namespace App\Support;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared login attempt limiting keyed by identifier + IP.
 *
 * @author KP PATEL
 */
class LoginRateLimiter
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public const EXTENDED_DECAY_SECONDS = 900;

    public function __construct(
        private readonly Request $request,
        private readonly string $identifier,
        private readonly string $errorField = 'email',
        private readonly string $guardLabel = 'login',
    ) {}

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this->request));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        Log::warning('Login temporarily locked out.', [
            'guard' => $this->guardLabel,
            'identifier' => $this->identifier,
            'ip' => $this->request->ip(),
            'retry_after' => $seconds,
        ]);

        throw ValidationException::withMessages([
            $this->errorField => $this->lockoutMessage($seconds),
        ]);
    }

    public function hit(): void
    {
        $key = $this->throttleKey();
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $attempts = RateLimiter::attempts($key);

        Log::notice('Failed login attempt.', [
            'guard' => $this->guardLabel,
            'identifier' => $this->identifier,
            'ip' => $this->request->ip(),
            'attempts' => $attempts,
        ]);

        // Progressive delay: after a second wave of failures, extend the lock window.
        if ($attempts >= self::MAX_ATTEMPTS * 2) {
            RateLimiter::hit($key, self::EXTENDED_DECAY_SECONDS);
        }
    }

    public function clear(): void
    {
        RateLimiter::clear($this->throttleKey());
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->identifier).'|'.$this->request->ip());
    }

    private function lockoutMessage(int $seconds): string
    {
        $minutes = (int) ceil($seconds / 60);

        if ($seconds < 60) {
            return "Too many login attempts. Please try again in {$seconds} seconds.";
        }

        return "Too many login attempts. Please try again in {$minutes} minute".($minutes === 1 ? '' : 's').'.';
    }
}
