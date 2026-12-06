<?php

namespace App\Services;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConnectionService
{
    public function sendRequest(User $sender, User $receiver): Connection
    {
        if (! $sender->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'connection' => 'Verify your email first to send connection requests.',
            ]);
        }

        if ($sender->id === $receiver->id) {
            throw ValidationException::withMessages([
                'receiver_id' => 'You cannot connect with yourself.',
            ]);
        }

        if (! $receiver->is_active) {
            throw ValidationException::withMessages([
                'receiver_id' => 'This student account is currently unavailable.',
            ]);
        }

        return DB::transaction(function () use ($sender, $receiver): Connection {
            $existing = Connection::query()
                ->forPair($sender->id, $receiver->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->status === Connection::STATUS_ACCEPTED) {
                    throw ValidationException::withMessages([
                        'connection' => 'You are already connected with this student.',
                    ]);
                }

                if ($existing->status === Connection::STATUS_PENDING) {
                    throw ValidationException::withMessages([
                        'connection' => $existing->sender_id === $sender->id
                            ? 'Connection request already sent.'
                            : 'This student has already sent you a connection request.',
                    ]);
                }

                if ($existing->status === Connection::STATUS_DECLINED && $existing->sender_id === $sender->id) {
                    throw ValidationException::withMessages([
                        'connection' => 'This connection request was previously declined.',
                    ]);
                }

                $existing->update([
                    'sender_id' => $sender->id,
                    'receiver_id' => $receiver->id,
                    'status' => Connection::STATUS_PENDING,
                ]);

                $this->notifyConnection($receiver, "{$sender->name} sent you a connection request.", $sender);

                return $existing->fresh();
            }

            $connection = Connection::create([
                'sender_id' => $sender->id,
                'receiver_id' => $receiver->id,
                'status' => Connection::STATUS_PENDING,
            ]);

            $this->notifyConnection($receiver, "{$sender->name} sent you a connection request.", $sender);

            return $connection;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function acceptRequest(User $actor, Connection $connection): Connection
    {
        Gate::forUser($actor)->authorize('accept', $connection);

        return DB::transaction(function () use ($actor, $connection): Connection {
            /** @var Connection $locked */
            $locked = Connection::query()->whereKey($connection->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Connection::STATUS_PENDING || $locked->receiver_id !== $actor->id) {
                throw ValidationException::withMessages([
                    'connection' => 'This connection request can no longer be accepted.',
                ]);
            }

            $locked->update(['status' => Connection::STATUS_ACCEPTED]);

            $sender = $locked->sender;
            if ($sender) {
                $this->notifyConnection($sender, "{$actor->name} accepted your connection request.", $actor);
            }

            return $locked->fresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function declineRequest(User $actor, Connection $connection): Connection
    {
        Gate::forUser($actor)->authorize('decline', $connection);

        return DB::transaction(function () use ($actor, $connection): Connection {
            /** @var Connection $locked */
            $locked = Connection::query()->whereKey($connection->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Connection::STATUS_PENDING || $locked->receiver_id !== $actor->id) {
                throw ValidationException::withMessages([
                    'connection' => 'This connection request can no longer be declined.',
                ]);
            }

            $locked->update(['status' => Connection::STATUS_DECLINED]);

            return $locked->fresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function cancelRequest(User $actor, Connection $connection): void
    {
        Gate::forUser($actor)->authorize('cancel', $connection);

        DB::transaction(function () use ($actor, $connection): void {
            /** @var Connection|null $locked */
            $locked = Connection::query()->whereKey($connection->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== Connection::STATUS_PENDING || $locked->sender_id !== $actor->id) {
                throw ValidationException::withMessages([
                    'connection' => 'This pending request could not be canceled.',
                ]);
            }

            $locked->delete();
        });
    }

    private function notifyConnection(User $recipient, string $message, User $actor): void
    {
        $recipient->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ConnectionNotification',
            'data' => [
                'type'       => 'connection',
                'message'    => $message,
                'actor_id'   => $actor->id,
                'actor_name' => $actor->name,
                'link'       => route('profile.show', $actor),
            ],
            'read_at' => null,
        ]);
    }
}
