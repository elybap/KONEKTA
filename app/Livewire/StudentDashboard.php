<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class StudentDashboard extends Component
{
    #[Url(except: 'overview')]
    public string $tab = 'overview';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['overview', 'discover', 'connections', 'requests', 'resources', 'recognition'], true)) {
            $this->tab = $tab;
        }
    }

    #[On('connections-updated')]
    public function refreshStats(): void
    {
        // Re-render to keep live connection counts accurate.
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $stats = [
            'connections' => $user->acceptedConnectionsCount(),
            'pending_incoming' => $user->pendingIncomingConnectionsCount(),
            'unread_messages' => $user->unreadMessagesCount(),
            'requests' => $user->helpRequests()->count(),
            'responses' => $user->helpResponses()->count(),
            'resources' => $user->academicResources()->count(),
            'appreciations' => $user->receivedAppreciations()->count(),
        ];

        $requests = $user->helpRequests()->withCount('responses')->latest()->take(6)->get();
        $resources = $user->academicResources()->latest()->take(6)->get();
        $appreciations = $user->receivedAppreciations()->with('sender')->latest()->take(6)->get();

        return view('livewire.student-dashboard', compact('user', 'stats', 'requests', 'resources', 'appreciations'));
    }
}
