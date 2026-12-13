<?php

namespace App\Http\Controllers\Front\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Front\ForgotPasswordRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

class ForgotPasswordController extends Controller
{
    public function show()
    {
        return view('front.auth.forgot-password');
    }

    public function send(ForgotPasswordRequest $request)
    {
        $email = $request->validated('email');

        $user = User::query()
            ->whereIn('type', ['user', 'agent'])
            ->where('email', $email)
            ->first();

        if (! $user) {
            return back()
                ->with('error', 'This email address is not registered.')
                ->withInput(['email' => $email]);
        }

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            Log::error('Password reset email failed.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'message' => $e->getMessage(),
            ]);

            return back()
                ->with('error', 'We could not send the password reset email. Please try again later or contact support.')
                ->withInput(['email' => $email]);
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->with('error', 'Please wait a minute before requesting another reset link.')
                ->withInput(['email' => $email]);
        }

        return back()
            ->with('success', 'A password reset link has been sent to your email address. Please check your inbox.')
            ->withInput(['email' => $email]);
    }
}
