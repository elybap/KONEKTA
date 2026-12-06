<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Input\InputArgument;

class KonektaMakeAdmin extends Command
{
    protected $signature = 'konekta:make-admin {email} {--force-production}';

    protected $description = 'Grant admin access to a user by email. Prompts for password if creating new user.';

    public function handle(): int
    {
        if (app()->environment('production') && !$this->option('force-production')) {
            $this->warn('This command modifies production data. Re-run with --force-production to confirm.');
            return Command::FAILURE;
        }

        if (app()->environment('production') && $this->option('force-production')) {
            $this->warn('Running against production with --force-production. Confirm you have a database backup before continuing.');
        }

        $email = $this->argument('email');

        $user = User::where('email', $email)->first();

        if ($user) {
            $this->info("User found: {$user->name} ({$user->email})");
        } else {
            $this->info("No user found with email: {$email}");
            $name = $this->ask('Enter name for new user');
            if (!$name) {
                $this->error('Name is required.');
                return Command::FAILURE;
            }

            $password = $this->secret('Enter password');
            $passwordConfirm = $this->secret('Confirm password');

            if ($password !== $passwordConfirm) {
                $this->error('Passwords do not match.');
                return Command::FAILURE;
            }

            $validator = Validator::make(
                ['password' => $password],
                ['password' => ['required', 'string', Password::defaults()]]
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }
                return Command::FAILURE;
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'student',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $this->info("User created: {$user->name} ({$user->email})");
        }

        if ($user->role === 'admin' && $user->is_active) {
            $this->info("{$email} is already an active admin.");
            return Command::SUCCESS;
        }

        $user->role = 'admin';
        $user->is_active = true;
        if (!$user->email_verified_at) {
            $user->email_verified_at = now();
        }
        $user->save();

        $this->info("{$email} - Admin access granted");

        return Command::SUCCESS;
    }
}
