<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (! Auth::guard($guard)->check()) {
                continue;
            }

            $user = Auth::guard($guard)->user();

            if ($request->routeIs(
                'front.login',
                'front.login.submit',
                'front.register',
                'front.register.submit',
                'front.password.request',
                'front.password.email',
                'front.password.reset',
                'front.password.update'
            )) {
                if ($user->isAdmin()) {
                    return $next($request);
                }

                return redirect()->route($user->frontHomeRouteName());
            }

            if ($request->is('admin/login*')) {
                return redirect()->route('admin.dashboard');
            }

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route($user->frontHomeRouteName());
        }

        return $next($request);
    }
}
