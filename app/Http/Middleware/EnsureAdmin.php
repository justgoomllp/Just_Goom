<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict admin routes to authenticated users with type=admin.
 *
 * @author KP PATEL
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson()) {
                abort(403, 'Unauthorized.');
            }

            if ($user) {
                return redirect()
                    ->route($user->frontHomeRouteName())
                    ->with('error', 'Unauthorized access. You do not have permission to view that page.');
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
