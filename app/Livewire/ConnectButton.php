<?php

namespace App\Livewire;

use App\Models\Connection;
use App\Models\User;
use App\Services\ConnectionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class ConnectButton extends Component
{
    public int $targetUserId;

    public bool $compact = false;

    public ?string $preloadedState = null;

    public ?string $feedback = null;

    public bool $isError = false;

    public function mount(int $targetUserId, bool $compact = false, ?string $preloadedState = null): void
    {
        $this->targetUserId = $targetUserId;
        $this->compact = $compact;
        $this->preloadedState = $preloadedState;
    }

    #[On('connections-updated')]
    public function refreshState(): void
    {
        // Re-render to reflect latest DB connection state.
    }

    public function sendRequest(ConnectionService $service): void
    {
        $this->resetFeedback();
        $user = Auth::user();
        $target = User::find($this->targetUserId);

        if (! $user || ! $target) {
            $this->setError('Please log in to connect with students.');

            return;
        }

        try {
            $service->sendRequest($user, $target);
            $this->feedback = 'Connection request sent.';
            $this->dispatch('connections-updated');
        } catch (ValidationException $e) {
            $this->setError($e->validator->errors()->first() ?: 'Could not send request.');
        }
    }

    public function acceptRequest(ConnectionService $service): void
    {
        $this->resetFeedback();
        $user = Auth::user();
        $connection = $user ? $this->currentConnection($user) : null;

        if (! $user || ! $connection) {
            $this->setError('Connection request not found.');

            return;
        }

        try {
            $service->acceptRequest($user, $connection);
            $this->feedback = 'You are now connected!';
            $this->dispatch('connections-updated');
        } catch (\Throwable $e) {
            $this->setError('Could not accept this connection request.');
        }
    }

    public function declineRequest(ConnectionService $service): void
    {
        $this->resetFeedback();
        $user = Auth::user();
        $connection = $user ? $this->currentConnection($user) : null;

        if (! $user || ! $connection) {
            $this->setError('Connection request not found.');

            return;
        }

        try {
            $service->declineRequest($user, $connection);
            $this->feedback = 'Connection request declined.';
            $this->dispatch('connections-updated');
        } catch (\Throwable $e) {
            $this->setError('Could not decline this connection request.');
        }
    }

    public function cancelRequest(ConnectionService $service): void
    {
        $this->resetFeedback();
        $user = Auth::user();
        $connection = $user ? $this->currentConnection($user) : null;

        if (! $user || ! $connection) {
            $this->setError('Pending request not found.');

            return;
        }

        try {
            $service->cancelRequest($user, $connection);
            $this->feedback = 'Connection request canceled.';
            $this->dispatch('connections-updated');
        } catch (\Throwable $e) {
            $this->setError('Could not cancel this request.');
        }
    }

    public function render(): View
    {
        $viewer = Auth::user();
        $state = 'guest';
        $connection = null;

        if ($viewer) {
            if ($viewer->id === $this->targetUserId) {
                $state = 'self';
            } elseif ($this->preloadedState !== null) {
                $state = $this->preloadedState;
            } else {
                $connection = $this->currentConnection($viewer);
                if (! $connection) {
                    $state = 'none';
                } elseif ($connection->status === Connection::STATUS_ACCEPTED) {
                    $state = 'connected';
                } elseif ($connection->status === Connection::STATUS_PENDING) {
                    $state = $connection->sender_id === $viewer->id ? 'pending_outgoing' : 'pending_incoming';
                } elseif ($connection->status === Connection::STATUS_DECLINED) {
                    $state = $connection->sender_id === $viewer->id ? 'declined_outgoing' : 'none';
                }
            }
        }

        return view('livewire.connect-button', [
            'state' => $state,
            'connection' => $connection,
        ]);
    }

    private function currentConnection(User $viewer): ?Connection
    {
        return Connection::query()->forPair($viewer->id, $this->targetUserId)->first();
    }

    private function resetFeedback(): void
    {
        $this->feedback = null;
        $this->isError = false;
    }

    private function setError(string $message): void
    {
        $this->feedback = $message;
        $this->isError = true;
    }
}
