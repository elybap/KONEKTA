<?php

namespace App\Console\Commands;

use App\Mail\KonektaMailTestMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('konekta:mail-test {email : Address that should receive the test email}')] 
#[Description('Send a test email using the current KONEKTA mail configuration')]
class KonektaMailTest extends Command
{
    public function handle(): int
    {
        $email = filter_var($this->argument('email'), FILTER_VALIDATE_EMAIL);
        if (!$email) {
            $this->error('Please provide a valid email address.');

            return self::INVALID;
        }

        $mailer = config('mail.default');
        $config = config("mail.mailers.{$mailer}", []);
        $host = $config['host'] ?? '(not applicable)';
        $port = $config['port'] ?? '(not applicable)';

        $this->line("Mailer: {$mailer}");
        $this->line("Host: {$host}");
        $this->line("Port: {$port}");

        try {
            Mail::mailer($mailer)->to($email)->send(new KonektaMailTestMessage());
            $this->info('Result: message accepted by the configured mailer.');
            $this->line($mailer === 'log'
                ? 'Where to look: storage/logs/laravel.log'
                : 'Where to look: your recipient inbox or the configured mail catcher (Mailpit: http://localhost:8025).');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Result: sending failed. The error was logged; check storage/logs/laravel.log.');

            return self::FAILURE;
        }
    }
}
