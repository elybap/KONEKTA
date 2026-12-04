<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Throwable;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
        // Run after Laravel has sent the registration response, so local use
        // does not leave a verification job waiting for a separate worker.
        $this->onConnection('deferred');
    }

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

        $message = (new MailMessage)
            ->from(config('mail.from.address'), 'KONEKTA')
            ->subject('Verify your KONEKTA account')
            ->view('emails.verify-account', [
                'url' => $url,
                'name' => $notifiable->name,
                'logoPath' => public_path('images/brand/logo-mark-hands-source.png'),
                'expiresMinutes' => Config::get('auth.verification.expire', 60),
            ])
            ->text('emails.verify-account-text', [
                'url' => $url,
                'name' => $notifiable->name,
                'logoPath' => public_path('images/brand/logo-mark-hands-source.png'),
                'expiresMinutes' => Config::get('auth.verification.expire', 60),
            ]);

        return $message;
    }

    public function failed(Throwable $exception): void
    {
        report($exception);
    }
}
