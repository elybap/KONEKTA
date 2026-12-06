<div>
    <div class="filters" role="search">
        <div class="search-box">
            <span class="material-symbols-outlined">search</span>
            <input
                type="search"
                wire:model.live.debounce.250ms="search"
                placeholder="Search resources"
                aria-label="Search resources"
            >
            <span class="spinner filter-loading" wire:loading wire:target="search,selectCategory" aria-hidden="true"></span>
        </div>
        @if($search !== '' || $category !== '')
            <button type="button" class="button button-soft button-small" wire:click="$set('search', ''); selectCategory('All')">
                Clear filters
            </button>
        @endif
    </div>

    <div class="chips" style="margin-bottom:24px" role="tablist" aria-label="Resource categories">
        @foreach($categories as $c)
            @php
                $isActive = ($c === 'All' && $category === '') || $category === $c;
            @endphp
            <button
                type="button"
                role="tab"
                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                class="chip {{ $isActive ? 'is-active' : '' }}"
                wire:click="selectCategory('{{ $c }}')"
                wire:loading.attr="disabled"
            >
                {{ $c }}
            </button>
        @endforeach
    </div>

    <div class="grid g3">
        @forelse($resources as $r)
            <x-ticket-card tab="{{ $r->category }}" tone="ticket-lime" class="resource-card" wire:key="resource-{{ $r->id }}">
                <div class="resource-card-heading">
                    <span class="material-symbols-outlined" aria-hidden="true">description</span>
                    <div class="resource-card-title">
                        <h3>{{ $r->title }}</h3>
                        <p>{{ strtoupper(pathinfo($r->original_file_name, PATHINFO_EXTENSION)) }} · {{ number_format($r->file_size / 1024, 1) }} KB</p>
                    </div>
                </div>
                <p class="resource-description">{{ $r->description ? Str::limit($r->description, 160) : 'No description yet' }}</p>
                <p class="lab">
                    <a href="{{ route('profile.show', $r->user) }}">{{ $r->user->name }}</a>
                    · {{ $r->created_at->format('M j, Y') }}
                </p>
                @if(auth()->check())
                    <div class="resource-actions">
                        <a class="button button-small" href="{{ route('resources.preview', $r) }}">View</a>
                        <a class="button button-small button-soft" href="{{ route('resources.download', $r) }}">Download</a>
                        <x-heart-button
                            type="resource"
                            :id="$r->id"
                            :owner-id="$r->user_id"
                            :count="$r->loves_count"
                            :loved="$r->loves_exists ?? false"
                            :disabled="auth()->id() === $r->user_id"
                            :label="auth()->id() === $r->user_id ? 'You own this resource' : 'Love this resource'"
                        />
                        @if(auth()->user()->isAdmin())
                            <a class="button button-small button-soft" href="{{ route('admin.resources.edit', $r) }}">Edit</a>
                        @endif
                        @if(auth()->user()->can('delete', $r))
                            <form method="POST" action="{{ route('resources.destroy', $r) }}" style="display:inline">
                                @csrf
                                @method('DELETE')
                                <button class="button button-danger button-small" type="submit"><span class="button-label">Delete</span></button>
                            </form>
                        @endif
                    </div>
                @else
                    <div class="resource-actions">
                        <a class="button button-small" href="{{ route('login') }}">Login to download</a>
                        <x-heart-button type="resource" :id="$r->id" :owner-id="$r->user_id" :count="$r->loves_count" :loved="false" />
                    </div>
                @endif
            </x-ticket-card>
        @empty
            <x-empty-state title="No resources found" message="Try another category or share the first resource." style="grid-column:1/-1">
                @auth
                    <button class="button button-accent" type="button" onclick="document.getElementById('resourceModal').showModal()">Upload resource</button>
                @endauth
            </x-empty-state>
        @endforelse
    </div>

    <div class="pagination" style="margin-top:24px">{{ $resources->links() }}</div>
</div>
