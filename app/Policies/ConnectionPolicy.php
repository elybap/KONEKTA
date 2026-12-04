<?php

namespace App\Policies;

use App\Models\Connection;
use App\Models\User;

class ConnectionPolicy
{
    public function accept(User $user, Connection $connection): bool
    {
        return $connection->receiver_id === $user->id
            && $connection->status === Connection::STATUS_PENDING;
    }

    public function decline(User $user, Connection $connection): bool
    {
        return $connection->receiver_id === $user->id
            && $connection->status === Connection::STATUS_PENDING;
    }

    public function cancel(User $user, Connection $connection): bool
    {
        return $connection->sender_id === $user->id
            && $connection->status === Connection::STATUS_PENDING;
    }
}
