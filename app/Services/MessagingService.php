<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MessagingService
{
    /**
     * @throws AuthorizationException
     */
    public function startConversation(User $actor, User $recipient): Conversation
    {
        if ($actor->id === $recipient->id) {
            throw ValidationException::withMessages([
                'recipient' => 'You cannot start a conversation with yourself.',
            ]);
        }

        if (! $actor->hasVerifiedEmail()) {
            throw new AuthorizationException('Verify your email first to message connected students.');
        }

        if (! $recipient->is_active || ! $actor->isConnectedWith($recipient)) {
            throw new AuthorizationException('You can only message students you are connected with.');
        }

        return Conversation::findOrCreateBetween($actor, $recipient);
    }

    /**
     * @throws AuthorizationException
     */
    public function sendMessage(User $sender, Conversation $conversation, string $body): Message
    {
        Gate::forUser($sender)->authorize('sendMessage', $conversation);

        $cleanBody = trim($body);

        if ($cleanBody === '') {
            throw ValidationException::withMessages([
                'body' => 'Please enter a message before sending.',
            ]);
        }

        if (mb_strlen($cleanBody) > 2000) {
            throw ValidationException::withMessages([
                'body' => 'Messages may not exceed 2000 characters.',
            ]);
        }

        return DB::transaction(function () use ($sender, $conversation, $cleanBody): Message {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => $cleanBody,
            ]);

            $conversation->update([
                'last_message_at' => $message->created_at ?? now(),
            ]);

            $conversation->markAsReadFor($sender);

            return $message;
        });
    }
}
