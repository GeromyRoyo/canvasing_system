<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Allow the request only when the authenticated user has one of the roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        $allowed = array_map('strtolower', $roles);

        abort_unless(
            in_array($user->role->value, $allowed, true),
            403,
            'You do not have permission to access this area.',
        );

        return $next($request);
    }
}
