<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Throwable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $school_level
 * @property string|null $school_name
 * @property string|null $course
 * @property string|null $year_level
 * @property string|null $section
 * @property string|null $bio
 * @property string|null $profile_picture
 * @property string $role
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'school_level', 'school_name', 'course', 'year_level', 'section', 'bio', 'profile_picture', 'role', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const SCHOOL_LEVELS = [
        'Elementary',
        'High School',
        'Senior High School',
        'College',
    ];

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

    /**
     * @return HasMany<Connection, $this>
     */
    public function sentConnections(): HasMany
    {
        return $this->hasMany(Connection::class, 'sender_id');
    }

    /**
     * @return HasMany<Connection, $this>
     */
    public function receivedConnections(): HasMany
    {
        return $this->hasMany(Connection::class, 'receiver_id');
    }

    /**
     * @return BelongsToMany<Conversation, $this>
     */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')
            ->withPivot(['last_read_at', 'last_read_message_id'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function connectionWith(self $other): ?Connection
    {
        if ($other->id === $this->id) {
            return null;
        }

        return Connection::query()->forPair($this->id, $other->id)->first();
    }

    public function isConnectedWith(self $other): bool
    {
        if ($other->id === $this->id) {
            return false;
        }

        return Connection::query()
            ->forPair($this->id, $other->id)
            ->accepted()
            ->exists();
    }

    /**
     * @return Collection<int, int>
     */
    public function connectedUserIds(): Collection
    {
        return Connection::query()
            ->accepted()
            ->involving($this->id)
            ->get(['sender_id', 'receiver_id'])
            ->map(fn (Connection $connection): int => $connection->sender_id === $this->id ? $connection->receiver_id : $connection->sender_id)
            ->unique()
            ->values();
    }

    /**
     * @return Builder<User>
     */
    public function connectedUsersQuery(): Builder
    {
        $ids = $this->connectedUserIds();

        if ($ids->isEmpty()) {
            return self::query()->whereRaw('1 = 0');
        }

        return self::query()->whereIn('id', $ids)->where('is_active', true);
    }

    public function acceptedConnectionsCount(): int
    {
        return Connection::query()
            ->accepted()
            ->involving($this->id)
            ->count();
    }

    public function pendingIncomingConnectionsCount(): int
    {
        return $this->receivedConnections()
            ->where('status', Connection::STATUS_PENDING)
            ->count();
    }

    public function unreadMessagesCount(): int
    {
        $conversations = $this->conversations()->get();

        return $conversations->sum(fn (Conversation $conversation): int => $conversation->unreadCountFor($this));
    }

    public function academicLabel(): string
    {
        if ($this->isAdmin()) {
            return 'Administrator';
        }

        $parts = collect([$this->school_level, $this->school_name])->filter();

        if ($parts->isNotEmpty()) {
            return $parts->implode(' · ');
        }

        return $this->course ?: 'Student';
    }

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

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        try {
            parent::sendPasswordResetNotification($token);
        } catch (Throwable $exception) {
            Log::warning('Password reset email delivery failed.', [
                'user_id' => $this->getKey(),
                'exception_class' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'email' => 'We could not send a password reset email right now. Please try again shortly.',
            ]);
        }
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
