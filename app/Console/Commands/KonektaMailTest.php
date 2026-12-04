<?php

namespace App\Console\Commands;

use App\Mail\KonektaMailTestMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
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
        $host = $config['host'] ?? ($mailer === 'nodemailer' ? ($config['service_url'] ?? 'http://127.0.0.1:3001') : '(not applicable)');
        $port = $config['port'] ?? '(handled by service)';

        $this->line("Mailer: {$mailer}");
        $this->line("Host: {$host}");
        $this->line("Port: {$port}");

        $serviceMode = null;
        $serviceSmtpReady = false;

        if ($mailer === 'nodemailer') {
            try {
                $health = Http::timeout(2)->acceptJson()->get(rtrim($host, '/').'/health');
                $healthData = $health->json();
                $serviceSmtpReady = $health->successful() && ($healthData['smtp'] ?? false) === true;
                $serviceMode = is_string($healthData['mode'] ?? null) ? $healthData['mode'] : 'unknown';
                $this->line('Node service reachable: '.($health->successful() ? 'yes' : 'no'));
            } catch (ConnectionException) {
                $this->line('Node service reachable: no');
                $serviceMode = 'unknown';
            }

            $this->line('SMTP mode: '.$serviceMode);
            $this->line('SMTP ready: '.($serviceSmtpReady ? 'yes' : 'no'));
        } elseif ($mailer === 'smtp') {
            $smtpHost = strtolower((string) ($config['host'] ?? ''));
            $smtpPort = (int) ($config['port'] ?? 0);
            $serviceMode = $smtpPort === 1025
                ? 'Mailpit'
                : ($smtpHost === 'smtp.gmail.com' && in_array($smtpPort, [465, 587], true) ? 'Gmail SMTP' : 'SMTP');
            $this->line('SMTP mode: '.$serviceMode);
        } else {
            $serviceMode = $mailer === 'log' ? 'not applicable (log mailer)' : 'handled by configured mailer';
            $this->line('SMTP mode: '.$serviceMode);
        }

        try {
            $sentMessage = Mail::mailer($mailer)->to($email)->send(new KonektaMailTestMessage());
            $messageId = $sentMessage?->getMessageId();
            $this->info('Result: message accepted by the configured mailer.');
            $this->line('Message ID: '.($messageId ?: '(not provided by this mailer)'));
            $this->line(match (true) {
                $mailer === 'log' => 'Where to look: storage/logs/laravel.log',
                $serviceMode === 'Mailpit' => 'Where to look: Mailpit at http://localhost:8025',
                $serviceMode === 'Gmail SMTP' => 'Where to look: the recipient inbox (check spam if missing)',
                default => 'Where to look: the recipient inbox or the configured mail catcher.',
            });

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Result: sending failed. The error was logged; check storage/logs/laravel.log.');

            return self::FAILURE;
        }
    }
}
