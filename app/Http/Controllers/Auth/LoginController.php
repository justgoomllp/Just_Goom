<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Support\LoginRateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            // A customer or agent is signed in: the page asks to log out of that account first.
        }

        return response()
            ->view('admin.auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function login(LoginRequest $request)
    {
        if (Auth::check() && ! Auth::user()->isAdmin()) {
            return redirect()->route('login');
        }

        $credentials = $request->validated();
        $limiter = new LoginRateLimiter($request, $credentials['email'], 'email', 'admin');
        $limiter->ensureIsNotRateLimited();

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if (! $user->isAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $limiter->hit();

                if ($user->isAgent()) {
                    return redirect()
                        ->route('front.login')
                        ->with('info', 'Agent accounts sign in on the customer login page with the same email and password.');
                }

                return back()
                    ->withErrors(['email' => 'Unauthorized access. You do not have permission to view this page.'])
                    ->onlyInput('email');
            }

            $limiter->clear();
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        $limiter->hit();

        return back()
            ->withErrors(['email' => 'The provided credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
