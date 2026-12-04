<div>
    <section class="hero-section gradient-pastel" style="min-height:240px;border-radius:24px;background-image:linear-gradient(rgba(255,255,255,.20),rgba(255,255,255,.20)),url('{{ asset('images/brand/gradient-liquid-pastel.webp') }}');background-size:cover;background-position:center">
        <div class="hero-inner" style="min-height:240px;padding-top:36px;padding-bottom:36px">
            <div>
                <span class="eyebrow">Student dashboard · {{ $user->academicLabel() }}</span>
                <h1>Hey, {{ explode(' ', $user->name)[0] }}!</h1>
                <p>Ready to connect, learn something new, or help someone today?</p>
                <div class="hero-actions">
                    <button class="button" type="button" onclick="const d=document.getElementById('requestModal');d.showModal();d.classList.add('dialog-open')">Create help request</button>
                    <button class="button button-accent" type="button" onclick="const d=document.getElementById('resourceModal');d.showModal();d.classList.add('dialog-open')">Share resource</button>
                    <a class="button button-soft" href="{{ route('messages.index') }}">
                        <span>Messages</span>
                        @if($stats['unread_messages'] > 0)
                            <span class="nav-badge nav-badge-alert">{{ $stats['unread_messages'] }}</span>
                        @endif
                    </a>
                </div>
            </div>
        </div>
    </section>

    <div class="grid g4" style="margin:24px 0">
        <div class="stat-card">
            <span class="eyebrow">Connections</span>
            <div class="stat-number">{{ $stats['connections'] }}</div>
            <small class="lab">Connected {{ Str::plural('Student', $stats['connections']) }}</small>
        </div>
        <div class="stat-card">
            <span class="eyebrow">My requests</span>
            <div class="stat-number">{{ $stats['requests'] }}</div>
            <small class="lab">{{ $stats['responses'] }} responses given</small>
        </div>
        <div class="stat-card">
            <span class="eyebrow">Resources shared</span>
            <div class="stat-number">{{ $stats['resources'] }}</div>
        </div>
        <div class="stat-card">
            <span class="eyebrow">Appreciation</span>
            <div class="stat-number">{{ $stats['appreciations'] }}</div>
        </div>
    </div>

    <div class="subtabs-bar" role="tablist" aria-label="Dashboard sections">
        <button type="button" role="tab" aria-selected="{{ $tab === 'overview' ? 'true' : 'false' }}" class="subtab-button {{ $tab === 'overview' ? 'is-active' : '' }}" wire:click="setTab('overview')">Overview</button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'discover' ? 'true' : 'false' }}" class="subtab-button {{ $tab === 'discover' ? 'is-active' : '' }}" wire:click="setTab('discover')">Discover Students</button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'connections' ? 'true' : 'false' }}" class="subtab-button {{ $tab === 'connections' ? 'is-active' : '' }}" wire:click="setTab('connections')">
            <span>My Connections</span>
            @if($stats['pending_incoming'] > 0)
                <span class="nav-badge nav-badge-alert">{{ $stats['pending_incoming'] }}</span>
            @endif
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'requests' ? 'true' : 'false' }}" class="subtab-button {{ $tab === 'requests' ? 'is-active' : '' }}" wire:click="setTab('requests')">My Requests</button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'resources' ? 'true' : 'false' }}" class="subtab-button {{ $tab === 'resources' ? 'is-active' : '' }}" wire:click="setTab('resources')">My Resources</button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'recognition' ? 'true' : 'false' }}" class="subtab-button {{ $tab === 'recognition' ? 'is-active' : '' }}" wire:click="setTab('recognition')">Recognition</button>
        <span class="spinner" wire:loading wire:target="setTab" style="align-self:center" aria-hidden="true"></span>
    </div>

    @if($tab === 'overview')
        <section>
            <span class="eyebrow">Active requests</span>
            <h2>Recent help requests</h2>
            <div class="grid g3">
                @forelse($requests as $r)
                    <x-ticket-card tab="{{ $r->subject }}">
                        <h3>{{ $r->title }}</h3>
                        <p>{{ Str::limit($r->description, 90) }}</p>
                        <x-status-pill :status="$r->status" />
                        <div class="card-actions"><a class="button button-small" href="{{ route('requests.show', $r) }}">View</a></div>
                    </x-ticket-card>
                @empty
                    <x-empty-state title="No help requests yet" message="Create a question when you need support." style="grid-column:1/-1"></x-empty-state>
                @endforelse
            </div>
        </section>

        <section style="margin-top:32px">
            <span class="eyebrow">Learning library</span>
            <h2>Recent resources</h2>
            <div class="grid g3">
                @forelse($resources as $r)
                    <x-ticket-card tab="{{ $r->category }}" tone="ticket-lime">
                        <div class="resource-card-heading"><span class="material-symbols-outlined" aria-hidden="true">description</span><h3>{{ $r->title }}</h3></div>
                        <p class="resource-description">{{ filled($r->description) ? Str::limit($r->description, 160) : 'No description yet' }}</p>
                        <div class="card-actions">
                            <a class="button button-small" href="{{ route('resources.preview', $r) }}">View</a>
                            <a class="button button-small button-soft" href="{{ route('resources.download', $r) }}">Download</a>
                        </div>
                    </x-ticket-card>
                @empty
                    <x-empty-state title="No resources shared" message="Upload a resource to share with fellow students." style="grid-column:1/-1"></x-empty-state>
                @endforelse
            </div>
        </section>

        <section style="margin-top:32px">
            <span class="eyebrow">Appreciation wall</span>
            <h2>Recognition</h2>
            <div class="grid g3">
                @forelse($appreciations as $a)
                    <x-ticket-card tab="Thanks" tone="ticket-accent">
                        <p>“{{ $a->message }}”</p>
                        <span class="lab">— {{ $a->sender->name }}</span>
                    </x-ticket-card>
                @empty
                    <x-empty-state title="No appreciation yet" message="Thank-you messages you receive will appear here." style="grid-column:1/-1"></x-empty-state>
                @endforelse
            </div>
        </section>
    @elseif($tab === 'discover')
        <livewire:discover-students />
    @elseif($tab === 'connections')
        <livewire:connections-manager />
    @elseif($tab === 'requests')
        <section>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
                <h2>My help requests</h2>
                <button class="button button-primary button-small" type="button" onclick="const d=document.getElementById('requestModal');d.showModal();d.classList.add('dialog-open')">Create help request</button>
            </div>
            <div class="grid g3">
                @forelse($requests as $r)
                    <x-ticket-card tab="{{ $r->subject }}">
                        <h3>{{ $r->title }}</h3>
                        <p>{{ Str::limit($r->description, 90) }}</p>
                        <x-status-pill :status="$r->status" />
                        <div class="card-actions"><a class="button button-small" href="{{ route('requests.show', $r) }}">View</a></div>
                    </x-ticket-card>
                @empty
                    <x-empty-state title="No help requests yet" message="Create a question when you need support." style="grid-column:1/-1"></x-empty-state>
                @endforelse
            </div>
        </section>
    @elseif($tab === 'resources')
        <section>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
                <h2>My shared resources</h2>
                <button class="button button-accent button-small" type="button" onclick="const d=document.getElementById('resourceModal');d.showModal();d.classList.add('dialog-open')">Share resource</button>
            </div>
            <div class="grid g3">
                @forelse($resources as $r)
                    <x-ticket-card tab="{{ $r->category }}" tone="ticket-lime">
                        <div class="resource-card-heading"><span class="material-symbols-outlined" aria-hidden="true">description</span><h3>{{ $r->title }}</h3></div>
                        <p class="resource-description">{{ filled($r->description) ? Str::limit($r->description, 160) : 'No description yet' }}</p>
                        <div class="card-actions">
                            <a class="button button-small" href="{{ route('resources.preview', $r) }}">View</a>
                            <a class="button button-small button-soft" href="{{ route('resources.download', $r) }}">Download</a>
                        </div>
                    </x-ticket-card>
                @empty
                    <x-empty-state title="No resources shared" message="Upload a resource to share with fellow students." style="grid-column:1/-1"></x-empty-state>
                @endforelse
            </div>
        </section>
    @elseif($tab === 'recognition')
        <section>
            <h2>Recognition</h2>
            <div class="grid g3">
                @forelse($appreciations as $a)
                    <x-ticket-card tab="Thanks" tone="ticket-accent">
                        <p>“{{ $a->message }}”</p>
                        <span class="lab">— {{ $a->sender->name }}</span>
                    </x-ticket-card>
                @empty
                    <x-empty-state title="No appreciation yet" message="Thank-you messages you receive will appear here." style="grid-column:1/-1"></x-empty-state>
                @endforelse
            </div>
        </section>
    @endif
</div>
