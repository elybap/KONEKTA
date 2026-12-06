<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

class MessagesWorkspace extends Component
{
    #[Url(as: 'conversation', except: null)]
    public ?int $selectedConversationId = null;

    public string $search = '';

    public string $draft = '';

    public ?string $errorMessage = null;

    public function mount(?int $activeConversationId = null): void
    {
        if ($activeConversationId !== null) {
            $this->selectedConversationId = $activeConversationId;
        }

        $user = Auth::user();
        if ($user && $this->selectedConversationId !== null) {
            $conversation = Conversation::find($this->selectedConversationId);
            if ($conversation && $conversation->hasParticipant($user)) {
                $conversation->markAsReadFor($user);
            } else {
                $this->selectedConversationId = null;
            }
        }
    }

    public function selectConversation(int $conversationId): void
    {
        $this->errorMessage = null;
        $user = Auth::user();
        $conversation = Conversation::find($conversationId);

        if (! $user || ! $conversation || ! Gate::forUser($user)->allows('view', $conversation)) {
            $this->errorMessage = 'You do not have access to this conversation.';

            return;
        }

        $this->selectedConversationId = $conversation->id;
        $conversation->markAsReadFor($user);
    }

    public function startWithStudent(int $studentId, MessagingService $service): void
    {
        $this->errorMessage = null;
        $user = Auth::user();
        $recipient = User::find($studentId);

        if (! $user || ! $recipient) {
            $this->errorMessage = 'Student account not found.';

            return;
        }

        try {
            $conversation = $service->startConversation($user, $recipient);
            $this->selectedConversationId = $conversation->id;
            $conversation->markAsReadFor($user);
        } catch (\Throwable $e) {
            $this->errorMessage = 'You can only message students you are connected with.';
        }
    }

    public function clearSelection(): void
    {
        $this->selectedConversationId = null;
        $this->errorMessage = null;
    }

    public function refreshWorkspace(): void
    {
        $user = Auth::user();
        if ($user && $this->selectedConversationId !== null) {
            $conversation = Conversation::find($this->selectedConversationId);
            if ($conversation && $conversation->hasParticipant($user)) {
                $conversation->markAsReadFor($user);
            }
        }
    }

    public function sendMessage(MessagingService $service): void
    {
        $this->errorMessage = null;
        $user = Auth::user();

        if (! $user || $this->selectedConversationId === null) {
            $this->errorMessage = 'Select a conversation first.';

            return;
        }

        $conversation = Conversation::find($this->selectedConversationId);
        if (! $conversation) {
            $this->errorMessage = 'Conversation no longer exists.';
            $this->selectedConversationId = null;

            return;
        }

        try {
            $service->sendMessage($user, $conversation, $this->draft);
            $this->draft = '';
            $this->dispatch('chat-updated');
        } catch (ValidationException $e) {
            $this->errorMessage = $e->validator->errors()->first() ?: 'Message could not be sent.';
        } catch (\Throwable $e) {
            $this->errorMessage = 'You can only send messages to connected students.';
        }
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $conversations = Conversation::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_one_id', $user->id)
                    ->orWhere('user_two_id', $user->id);
            })
            ->with(['userOne', 'userTwo', 'latestMessage'])
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->get()
            ->filter(function (Conversation $conversation) use ($user): bool {
                $other = $conversation->otherParticipant($user);
                if (! $other) {
                    return false;
                }
                if ($this->search === '') {
                    return true;
                }

                $term = mb_strtolower($this->search);

                return str_contains(mb_strtolower($other->name), $term)
                    || str_contains(mb_strtolower((string) $other->school_level), $term)
                    || str_contains(mb_strtolower((string) $other->school_name), $term);
            })
            ->values();

        $activeConversation = null;
        $activeRecipient = null;
        $messages = collect();
        $canSend = false;

        if ($this->selectedConversationId !== null) {
            $activeConversation = Conversation::with(['userOne', 'userTwo'])
                ->find($this->selectedConversationId);

            if ($activeConversation && $activeConversation->hasParticipant($user)) {
                $activeRecipient = $activeConversation->otherParticipant($user);
                $messages = $activeConversation->messages()->with('sender')->get();
                $canSend = $activeRecipient !== null && $user->isConnectedWith($activeRecipient);
            } else {
                $activeConversation = null;
            }
        }

        $connectedIdsWithConversation = $conversations
            ->map(fn (Conversation $c): ?int => $c->otherParticipant($user)?->id)
            ->filter()
            ->all();

        $availableConnections = $user->connectedUsersQuery()
            ->whereNotIn('id', $connectedIdsWithConversation)
            ->when($this->search !== '', function ($query): void {
                $term = $this->search;
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('school_name', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('livewire.messages-workspace', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'activeRecipient' => $activeRecipient,
            'messages' => $messages,
            'canSend' => $canSend,
            'availableConnections' => $availableConnections,
            'currentUser' => $user,
        ]);
    }
}
