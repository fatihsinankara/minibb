<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Per-user rate limit, counted only for input that passed validation. Staff are exempt. */
trait ThrottlesUser
{
    protected function throttle(string $key, int $max, int $seconds, string $field = 'body'): void
    {
        $user = $this->user();

        if ($user->isStaff()) {
            return;
        }

        $key = "{$key}:{$user->id}";

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages([
                $field => __('forum.throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ])->status(429);
        }

        RateLimiter::hit($key, $seconds);
    }
}
