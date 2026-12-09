<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows only active accounts that an admin has verified.
 * Registered as the `verified` alias, replacing Laravel's email-link check. Runs after `auth:sanctum`.
 */
class EnsureAccountIsVerified
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'This account has been deactivated.'], 403);
        }

        if (! $user->isVerified()) {
            return response()->json(['message' => 'Your account must be verified by an admin before you can do this.'], 403);
        }

        return $next($request);
    }
}
