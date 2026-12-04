<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $sender_id
 * @property int $receiver_id
 * @property int $user_one_id
 * @property int $user_two_id
 * @property string $status
 */
class Connection extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'user_one_id',
        'user_two_id',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (Connection $connection): void {
            $connection->user_one_id = min((int) $connection->sender_id, (int) $connection->receiver_id);
            $connection->user_two_id = max((int) $connection->sender_id, (int) $connection->receiver_id);
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    /**
     * @param  Builder<Connection>  $query
     * @return Builder<Connection>
     */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    /**
     * @param  Builder<Connection>  $query
     * @return Builder<Connection>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * @param  Builder<Connection>  $query
     * @return Builder<Connection>
     */
    public function scopeForPair(Builder $query, int $userAId, int $userBId): Builder
    {
        return $query
            ->where('user_one_id', min($userAId, $userBId))
            ->where('user_two_id', max($userAId, $userBId));
    }

    /**
     * @param  Builder<Connection>  $query
     * @return Builder<Connection>
     */
    public function scopeInvolving(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId): void {
            $q->where('sender_id', $userId)->orWhere('receiver_id', $userId);
        });
    }
}
