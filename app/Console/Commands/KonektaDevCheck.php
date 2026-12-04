<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

#[Signature('konekta:dev-check')]
#[Description('Check local Node.js and Nodemailer service setup before starting development processes')]
class KonektaDevCheck extends Command
{
    public function handle(): int
    {
        $finder = new ExecutableFinder;
        $node = $finder->find('node');
        $npm = $finder->find('npm');

        if (! $node || ! $npm) {
            $this->error('Node.js 20+ and npm are required for composer run dev. Install Node.js, reopen the terminal, and try again.');

            return self::FAILURE;
        }

        $version = new Process([$node, '--version']);
        $version->run();
        $output = trim($version->getOutput());

        if (! $version->isSuccessful() || ! preg_match('/^v?(\d+)\./', $output, $matches) || (int) $matches[1] < 20) {
            $this->error('Node.js 20 or newer is required for the KONEKTA mail service.');

            return self::FAILURE;
        }

        $serviceEnvPath = base_path('mail-service/.env');

        if (! is_file($serviceEnvPath)) {
            $this->error('Mail service configuration is missing. Copy mail-service/.env.example to mail-service/.env and set MAIL_SERVICE_TOKEN before running composer run dev.');

            return self::FAILURE;
        }

        $contents = file_get_contents($serviceEnvPath);
        preg_match('/^\s*MAIL_SERVICE_TOKEN\s*=\s*(.*?)\s*$/m', $contents ?: '', $matches);
        $token = trim($matches[1] ?? '', " \t\r\n\"'");

        if (strlen($token) < 32 || str_contains($token, 'replace-with')) {
            $this->error('Set MAIL_SERVICE_TOKEN in mail-service/.env to a private value of at least 32 characters before running composer run dev.');

            return self::FAILURE;
        }

        $this->info("Node.js {$output} and mail service configuration are ready.");

        return self::SUCCESS;
    }
}
