<?php

namespace App\Http\Controllers\Front\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Front\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    public function show(Request $request, string $token)
    {
        return view('front.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', old('email', '')),
        ]);
    }

    public function update(ResetPasswordRequest $request)
    {
        $data = $request->validated();

        $frontUser = User::query()
            ->whereIn('type', ['user', 'agent'])
            ->where('email', $data['email'])
            ->first();

        if (! $frontUser) {
            return back()
                ->withErrors(['email' => 'This password reset token is invalid.'])
                ->withInput($request->only('email'));
        }

        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('front.login')
                ->with('success', 'Your password has been reset. You can log in now.');
        }

        return back()
            ->withErrors(['email' => $this->resetErrorMessage((string) $status)])
            ->withInput($request->only('email'));
    }

    private function resetErrorMessage(string $status): string
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'This password reset link is invalid or has expired.',
            Password::INVALID_USER => 'This password reset token is invalid.',
            default => 'We could not reset your password. Please request a new reset link.',
        };
    }
}
