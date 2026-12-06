<?php

namespace App\Livewire;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DiscoverStudents extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $schoolLevel = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectSchoolLevel(string $level): void
    {
        $this->schoolLevel = $level === 'All' ? '' : $level;
        $this->resetPage();
    }

    #[On('connections-updated')]
    public function refreshDirectory(): void
    {
        // Re-render to keep counts fresh.
    }

    public function render(): View
    {
        $currentId = Auth::id();

        $students = User::query()
            ->where('is_active', true)
            ->where('role', 'student')
            ->when($currentId !== null, fn ($query) => $query->where('id', '!=', $currentId))
            ->when($this->search !== '', function ($query): void {
                $term = $this->search;
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('school_name', 'like', "%{$term}%")
                        ->orWhere('bio', 'like', "%{$term}%");
                });
            })
            ->when($this->schoolLevel !== '', fn ($query) => $query->where('school_level', $this->schoolLevel))
            ->withCount([
                'sentConnections as accepted_connections_count' => fn (Builder $q) => $q->accepted(),
                'receivedConnections as accepted_received_count' => fn (Builder $q) => $q->accepted(),
            ])
            ->with([
                'sentConnections' => fn ($q) => $q->accepted()->where('receiver_id', $currentId ?? 0),
                'receivedConnections' => fn ($q) => $q->accepted()->where('sender_id', $currentId ?? 0),
            ])
            ->orderBy('name')
            ->paginate(12);

        $students->getCollection()->transform(function ($student) use ($currentId) {
            $student->setAttribute('total_accepted_connections',
                ($student->accepted_connections_count ?? 0) + ($student->accepted_received_count ?? 0)
            );

            $connectionState = 'none';
            if ($currentId && $currentId !== $student->id) {
                $sent = $student->sentConnections->first();
                $received = $student->receivedConnections->first();
                if ($sent) {
                    $connectionState = $sent->sender_id === $currentId ? 'pending_outgoing' : 'connected';
                } elseif ($received) {
                    $connectionState = $received->receiver_id === $currentId ? 'pending_incoming' : 'connected';
                }
            }
            $student->setAttribute('connection_state', $connectionState);

            return $student;
        });

        return view('livewire.discover-students', [
            'students' => $students,
            'levels' => array_merge(['All'], User::SCHOOL_LEVELS),
            'currentUserId' => $currentId,
        ]);
    }
}
