<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class FrontResetPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        $name = trim((string) ($notifiable->fname ?? ''));

        return (new MailMessage)
            ->subject('Reset Your Password — '.config('app.name'))
            ->greeting($name !== '' ? 'Hello '.$name.'!' : 'Hello!')
            ->line('You are receiving this email because we received a password reset request for your account.')
            ->action('Reset Password', $this->resetUrl($notifiable))
            ->line('This password reset link will expire in '.$expireMinutes.' minutes.')
            ->line('If you did not request a password reset, no further action is required.');
    }

    protected function resetUrl($notifiable): string
    {
        return url(route('front.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
