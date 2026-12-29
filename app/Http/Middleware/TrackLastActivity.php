<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackLastActivity
{
    /**
     * Record when the user was last seen, at most once every five minutes.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // The column may not be loaded, which strict models would refuse to read.
        $lastActiveAt = isset($user?->getAttributes()['last_active_at']) ? $user->last_active_at : null;

        if ($user && ($lastActiveAt === null || $lastActiveAt->lt(now()->subMinutes(5)))) {
            // The base query leaves updated_at alone.
            $user->newQuery()->whereKey($user->id)->toBase()->update(['last_active_at' => now()]);
        }

        return $next($request);
    }
}
