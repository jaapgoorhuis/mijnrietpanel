<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Gebruik: ->middleware(EnsureRole::class.':admin') of ':admin,production'
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        $allowed = $user && (
            (in_array('admin', $roles, true) && $user->is_admin)
            || (in_array('production', $roles, true) && $user->is_production_employee)
        );

        abort_unless($allowed, 403);

        return $next($request);
    }
}
