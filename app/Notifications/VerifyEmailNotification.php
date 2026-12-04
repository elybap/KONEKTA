<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );

        return (new MailMessage)
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->subject('Verify your KONEKTA account')
            ->view('emails.verify-account', [
                'url' => $url,
                'name' => $notifiable->name,
                'logoPath' => public_path('images/brand/logo-mark.png'),
                'expiresMinutes' => Config::get('auth.verification.expire', 60),
            ])
            ->text('emails.verify-account-text', [
                'url' => $url,
                'name' => $notifiable->name,
                'logoPath' => public_path('images/brand/logo-mark.png'),
                'expiresMinutes' => Config::get('auth.verification.expire', 60),
            ]);
    }
}
