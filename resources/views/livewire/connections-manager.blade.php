<div>
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
        <div>
            <span class="eyebrow">Student network</span>
            <h2 style="margin-bottom:4px">Connections</h2>
            <p style="margin:0;color:var(--muted)">
                <strong>{{ $connectionsCount }}</strong> Connected {{ Str::plural('Student', $connectionsCount) }}
            </p>
        </div>
        <a class="button button-primary button-small" href="{{ route('students.index') }}">
            <span class="material-symbols-outlined" aria-hidden="true">person_search</span>
            <span>Discover Students</span>
        </a>
    </div>

    @if($statusMessage)
        <div class="card" style="padding:12px 16px;margin-bottom:16px;border-left:5px solid var(--status-lime)" role="status">
            <strong>{{ $statusMessage }}</strong>
        </div>
    @endif

    <div class="subtabs-bar" role="tablist" aria-label="Connection lists">
        <button
            type="button"
            role="tab"
            aria-selected="{{ $tab === 'connected' ? 'true' : 'false' }}"
            class="subtab-button {{ $tab === 'connected' ? 'is-active' : '' }}"
            wire:click="setTab('connected')"
        >
            <span>Connected Students</span>
            <span class="nav-badge">{{ $connectedStudents->count() }}</span>
        </button>
        <button
            type="button"
            role="tab"
            aria-selected="{{ $tab === 'incoming' ? 'true' : 'false' }}"
            class="subtab-button {{ $tab === 'incoming' ? 'is-active' : '' }}"
            wire:click="setTab('incoming')"
        >
            <span>Incoming Requests</span>
            @if($incomingRequests->count() > 0)
                <span class="nav-badge nav-badge-alert">{{ $incomingRequests->count() }}</span>
            @endif
        </button>
        <button
            type="button"
            role="tab"
            aria-selected="{{ $tab === 'sent' ? 'true' : 'false' }}"
            class="subtab-button {{ $tab === 'sent' ? 'is-active' : '' }}"
            wire:click="setTab('sent')"
        >
            <span>Sent Requests</span>
            @if($sentRequests->count() > 0)
                <span class="nav-badge">{{ $sentRequests->count() }}</span>
            @endif
        </button>
        <span class="spinner" wire:loading wire:target="setTab,accept,decline,cancel" style="align-self:center" aria-hidden="true"></span>
    </div>

    @if($tab === 'connected')
        <div class="grid g3">
            @forelse($connectedStudents as $student)
                <article class="student-card" wire:key="connected-{{ $student->id }}">
                    <div class="student-card-header">
                        <x-student-avatar :user="$student" :size="54" />
                        <div class="student-card-meta">
                            <h3><a href="{{ route('profile.show', $student) }}">{{ $student->name }}</a></h3>
                            <p class="student-meta-line">{{ $student->school_level ?: ($student->course ?: 'Student') }}</p>
                            @if($student->school_name)
                                <p class="student-meta-line">{{ $student->school_name }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="student-card-footer">
                        <a class="button button-soft button-small" href="{{ route('profile.show', $student) }}">View Profile</a>
                        <a class="button button-accent button-small" href="{{ route('messages.index', ['with' => $student->id]) }}">
                            <span class="material-symbols-outlined" aria-hidden="true">chat</span>
                            <span>Message</span>
                        </a>
                    </div>
                </article>
            @empty
                <x-empty-state
                    title="No connections yet"
                    message="No connections yet. Discover students and start building your network!"
                    style="grid-column:1/-1"
                >
                    <a class="button button-accent" href="{{ route('students.index') }}">Discover Students</a>
                </x-empty-state>
            @endforelse
        </div>
    @elseif($tab === 'incoming')
        <div class="grid g3">
            @forelse($incomingRequests as $req)
                @if($req->sender)
                    <article class="student-card" wire:key="incoming-{{ $req->id }}">
                        <div class="student-card-header">
                            <x-student-avatar :user="$req->sender" :size="54" />
                            <div class="student-card-meta">
                                <h3><a href="{{ route('profile.show', $req->sender) }}">{{ $req->sender->name }}</a></h3>
                                <p class="student-meta-line">{{ $req->sender->school_level ?: ($req->sender->course ?: 'Student') }}</p>
                                @if($req->sender->school_name)
                                    <p class="student-meta-line">{{ $req->sender->school_name }}</p>
                                @endif
                            </div>
                        </div>
                        <p class="lab" style="margin:0">Requested {{ $req->created_at?->diffForHumans() }}</p>
                        <div class="student-card-footer">
                            <button
                                type="button"
                                class="button button-accent button-small"
                                wire:click="accept({{ $req->id }})"
                                wire:loading.attr="disabled"
                            >
                                <span class="button-label">Accept Request</span>
                            </button>
                            <button
                                type="button"
                                class="button button-ghost button-small"
                                wire:click="decline({{ $req->id }})"
                                wire:loading.attr="disabled"
                            >
                                <span class="button-label">Decline Request</span>
                            </button>
                        </div>
                    </article>
                @endif
            @empty
                <x-empty-state
                    title="No incoming requests"
                    message="When another student clicks Connect Us on your profile, their request will appear here."
                    style="grid-column:1/-1"
                />
            @endforelse
        </div>
    @elseif($tab === 'sent')
        <div class="grid g3">
            @forelse($sentRequests as $req)
                @if($req->receiver)
                    <article class="student-card" wire:key="sent-{{ $req->id }}">
                        <div class="student-card-header">
                            <x-student-avatar :user="$req->receiver" :size="54" />
                            <div class="student-card-meta">
                                <h3><a href="{{ route('profile.show', $req->receiver) }}">{{ $req->receiver->name }}</a></h3>
                                <p class="student-meta-line">{{ $req->receiver->school_level ?: ($req->receiver->course ?: 'Student') }}</p>
                                @if($req->receiver->school_name)
                                    <p class="student-meta-line">{{ $req->receiver->school_name }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="student-card-footer">
                            <span class="connect-status-badge is-pending">Request Sent</span>
                            <button
                                type="button"
                                class="button button-soft button-small"
                                wire:click="cancel({{ $req->id }})"
                                wire:loading.attr="disabled"
                            >
                                <span class="button-label">Cancel Request</span>
                            </button>
                        </div>
                    </article>
                @endif
            @empty
                <x-empty-state
                    title="No pending sent requests"
                    message="Connection requests waiting for approval will appear here."
                    style="grid-column:1/-1"
                >
                    <a class="button button-primary button-small" href="{{ route('students.index') }}">Discover Students</a>
                </x-empty-state>
            @endforelse
        </div>
    @endif
</div>
