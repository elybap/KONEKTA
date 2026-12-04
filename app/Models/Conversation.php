<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $user_one_id
 * @property int $user_two_id
 * @property Carbon|null $last_message_at
 */
class Conversation extends Model
{
    protected $fillable = [
        'user_one_id',
        'user_two_id',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_user')
            ->withPivot(['last_read_at', 'last_read_message_id'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('id');
    }

    public function hasParticipant(User $user): bool
    {
        return $this->user_one_id === $user->id || $this->user_two_id === $user->id;
    }

    public function otherParticipant(User $user): ?User
    {
        if ($this->user_one_id === $user->id) {
            return $this->relationLoaded('userTwo') ? $this->userTwo : User::find($this->user_two_id);
        }

        if ($this->user_two_id === $user->id) {
            return $this->relationLoaded('userOne') ? $this->userOne : User::find($this->user_one_id);
        }

        return null;
    }

    public function unreadCountFor(User $user): int
    {
        $pivot = DB::table('conversation_user')
            ->where('conversation_id', $this->id)
            ->where('user_id', $user->id)
            ->first(['last_read_at', 'last_read_message_id']);

        $query = $this->messages()->where('sender_id', '!=', $user->id);

        if ($pivot && $pivot->last_read_message_id !== null) {
            $query->where('id', '>', (int) $pivot->last_read_message_id);
        } elseif ($pivot && $pivot->last_read_at !== null) {
            $query->where('created_at', '>', $pivot->last_read_at);
        }

        return $query->count();
    }

    public function markAsReadFor(User $user): void
    {
        if (! $this->hasParticipant($user)) {
            return;
        }

        $latestId = $this->messages()->max('id');
        $now = now();

        // Use upsert so a row that already exists (even with NULL read fields)
        // is updated rather than causing a duplicate-entry violation.
        DB::table('conversation_user')->upsert(
            [
                [
                    'conversation_id' => $this->id,
                    'user_id'         => $user->id,
                    'last_read_at'    => $now,
                    'last_read_message_id' => $latestId,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
            ],
            ['conversation_id', 'user_id'],          // unique key columns
            ['last_read_at', 'last_read_message_id', 'updated_at'] // columns to update on conflict
        );
    }

    public static function findOrCreateBetween(User $userA, User $userB): self
    {
        $one = min($userA->id, $userB->id);
        $two = max($userA->id, $userB->id);

        return DB::transaction(function () use ($one, $two): self {
            $conversation = self::query()
                ->where('user_one_id', $one)
                ->where('user_two_id', $two)
                ->first();

            if (! $conversation) {
                $conversation = self::create([
                    'user_one_id' => $one,
                    'user_two_id' => $two,
                ]);
            }

            $conversation->participants()->syncWithoutDetaching([$one, $two]);

            return $conversation;
        });
    }
}
