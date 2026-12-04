<?php

namespace App\Mail;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordResetMailMessage
{
    public static function make(mixed $notifiable, string $token): MailMessage
    {
        $url = ResetPassword::$createUrlCallback
            ? call_user_func(ResetPassword::$createUrlCallback, $notifiable, $token)
            : url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
        $expiresMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->from(config('mail.from.address'), 'KONEKTA')
            ->subject('Reset your KONEKTA password')
            ->view('emails.password-reset', [
                'url' => $url,
                'name' => $notifiable->name,
                'logoPath' => public_path('images/brand/logo-mark-hands-source.png'),
                'expiresMinutes' => $expiresMinutes,
            ])
            ->text('emails.password-reset-text', [
                'url' => $url,
                'name' => $notifiable->name,
                'logoPath' => public_path('images/brand/logo-mark-hands-source.png'),
                'expiresMinutes' => $expiresMinutes,
            ]);
    }
}
