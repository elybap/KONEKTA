<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KonektaMailTestMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'KONEKTA mail configuration test');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.mail-test-html',
            text: 'emails.mail-test-text',
            with: ['logoPath' => public_path('images/brand/logo-mark-hands-source.png')],
        );
    }
}
