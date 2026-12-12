<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control.
 *
 * Usage in routes/web.php:
 *   ->middleware('role:admin')                 only the admin
 *   ->middleware('role:admin,receptionist')    admin OR receptionist
 *
 * If the logged-in user does not have one of the roles, the page
 * answers "403 Forbidden".
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            abort(403, 'You are not allowed to open this page.');
        }

        // If the admin disabled this account while the user was logged in,
        // stop them on their next click.
        if (! $user->is_active) {
            auth()->logout();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
