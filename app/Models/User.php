<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'course', 'year_level', 'section', 'bio', 'profile_picture'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function helpRequests() { return $this->hasMany(HelpRequest::class); }
    public function helpResponses() { return $this->hasMany(HelpResponse::class); }
    public function academicResources() { return $this->hasMany(AcademicResource::class); }
    public function sentAppreciations() { return $this->hasMany(Appreciation::class, 'sender_id'); }
    public function receivedAppreciations() { return $this->hasMany(Appreciation::class, 'recipient_id'); }
    public function profileLoves() { return $this->morphMany(Love::class, 'lovable'); }
    public function loves() { return $this->hasMany(Love::class); }
    public function isAdmin(): bool { return $this->role === 'admin'; }

    public function sendEmailVerificationNotification(): bool
    {
        try {
            $this->notify(new VerifyEmailNotification);
            $sent = true;
        } catch (Throwable $exception) {
            Log::warning('Verification email delivery failed.', [
                'user_id' => $this->getKey(),
                'exception_class' => $exception::class,
            ]);
            $sent = false;
        }

        if (request()->hasSession()
            && (request()->routeIs('register.store') || auth()->id() === $this->getKey())) {
            request()->session()->flash('verification_delivery', $sent ? 'sent' : 'failed');
        }

        return $sent;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
