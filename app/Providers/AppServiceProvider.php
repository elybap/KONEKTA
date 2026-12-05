<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Mail::extend('nodemailer', function (array $config = []) {
            return new \App\Mail\Transport\NodemailerTransport(
                $config['service_url'] ?? 'http://127.0.0.1:3001',
                (string) ($config['token'] ?? ''),
                (int) ($config['timeout'] ?? 8),
            );
        });

        ResetPassword::toMailUsing(
            fn ($notifiable, string $token) => \App\Mail\PasswordResetMailMessage::make($notifiable, $token),
        );

        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'resource' => \App\Models\AcademicResource::class,
            'profile' => \App\Models\User::class,
        ]);
        $this->configureDefaults();
        $this->ensurePublicDiskIsConfigured();
        RateLimiter::for('uploads', fn ($request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('feedback', fn ($request) => Limit::perMinute(5)->by($request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function ensurePublicDiskIsConfigured(): void
    {
        if (config('filesystems.disks.public.driver') !== 's3') {
            return;
        }

        $missing = array_values(array_filter([
            blank(config('filesystems.disks.public.bucket')) ? 'AWS_PUBLIC_BUCKET' : null,
            blank(config('filesystems.disks.public.url')) ? 'AWS_PUBLIC_URL or AWS_URL' : null,
        ]));

        if ($missing === []) {
            return;
        }

        $message = implode(', ', $missing).' must be set when FILESYSTEM_PUBLIC_DRIVER=s3.';

        if (app()->isProduction()) {
            Log::warning($message);

            return;
        }

        throw new RuntimeException($message);
    }
}
