<?php

namespace App\Livewire;

use App\Models\Connection;
use App\Models\User;
use App\Services\ConnectionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class ConnectionsManager extends Component
{
    #[Url(except: 'connected')]
    public string $tab = 'connected';

    public ?string $statusMessage = null;

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['connected', 'incoming', 'sent'], true)) {
            $this->tab = $tab;
        }
    }

    #[On('connections-updated')]
    public function refreshConnections(): void
    {
        // Re-renders counts and lists.
    }

    public function accept(int $connectionId, ConnectionService $service): void
    {
        $user = Auth::user();
        $connection = Connection::find($connectionId);

        if (! $user || ! $connection) {
            return;
        }

        $service->acceptRequest($user, $connection);
        $this->statusMessage = 'Connection request accepted.';
        $this->dispatch('connections-updated');
    }

    public function decline(int $connectionId, ConnectionService $service): void
    {
        $user = Auth::user();
        $connection = Connection::find($connectionId);

        if (! $user || ! $connection) {
            return;
        }

        $service->declineRequest($user, $connection);
        $this->statusMessage = 'Connection request declined.';
        $this->dispatch('connections-updated');
    }

    public function cancel(int $connectionId, ConnectionService $service): void
    {
        $user = Auth::user();
        $connection = Connection::find($connectionId);

        if (! $user || ! $connection) {
            return;
        }

        $service->cancelRequest($user, $connection);
        $this->statusMessage = 'Connection request canceled.';
        $this->dispatch('connections-updated');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $connectedStudents = $user->connectedUsersQuery()->orderBy('name')->get();

        $incomingRequests = Connection::query()
            ->with('sender')
            ->where('receiver_id', $user->id)
            ->pending()
            ->latest()
            ->get();

        $sentRequests = Connection::query()
            ->with('receiver')
            ->where('sender_id', $user->id)
            ->pending()
            ->latest()
            ->get();

        return view('livewire.connections-manager', [
            'connectedStudents' => $connectedStudents,
            'incomingRequests' => $incomingRequests,
            'sentRequests' => $sentRequests,
            'connectionsCount' => $connectedStudents->count(),
        ]);
    }
}
