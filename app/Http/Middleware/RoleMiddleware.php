<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Allow the request only if the logged-in user has one of the given roles.
     * Use in routes like: ->middleware(['auth', 'role:organizer,admin'])
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Not logged in: go to the login page.
        if (! $user) {
            return redirect()->route('login');
        }

        // Logged in but the role is not allowed: HTTP 403.
        if (! $user->hasRole(...$roles)) {
            abort(403, 'You do not have permission to open this page.');
        }

        // Role is allowed: continue to the requested page.
        return $next($request);
    }
}
