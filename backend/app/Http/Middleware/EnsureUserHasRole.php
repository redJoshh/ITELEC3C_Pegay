<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows the request when the user has any of the given roles.
 * Usage: `role:vendor` or `role:charity,recipient`. Runs after `auth:sanctum`.
 */
class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user->loadMissing('role');

        if (! in_array($user->role?->role_name, $roles, true)) {
            return response()->json(['message' => 'You do not have access to this action.'], 403);
        }

        return $next($request);
    }
}
