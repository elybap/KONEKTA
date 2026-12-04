<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        if (! $conversation->hasParticipant($user)) {
            return false;
        }

        $other = $conversation->otherParticipant($user);

        return $other !== null && $user->isConnectedWith($other);
    }
}
