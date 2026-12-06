<div>
    <div class="filters" role="search">
        <div class="search-box">
            <span class="material-symbols-outlined">search</span>
            <input
                type="search"
                wire:model.live.debounce.250ms="search"
                placeholder="Search students by name, school, or interest"
                aria-label="Search students"
            >
            <span class="spinner filter-loading" wire:loading wire:target="search,selectSchoolLevel" aria-hidden="true"></span>
        </div>
        @if($search !== '' || $schoolLevel !== '')
            <button type="button" class="button button-soft button-small" wire:click="$set('search', ''); selectSchoolLevel('All')">
                Clear filters
            </button>
        @endif
    </div>

    <div class="chips" style="margin-bottom:24px" role="tablist" aria-label="Filter by School Level">
        @foreach($levels as $level)
            @php
                $isActive = ($level === 'All' && $schoolLevel === '') || $schoolLevel === $level;
            @endphp
            <button
                type="button"
                role="tab"
                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                class="chip {{ $isActive ? 'is-active' : '' }}"
                wire:click="selectSchoolLevel('{{ $level }}')"
                wire:loading.attr="disabled"
            >
                {{ $level }}
            </button>
        @endforeach
    </div>

    <div class="grid g3">
        @forelse($students as $student)
            <article class="student-card" wire:key="discover-student-{{ $student->id }}">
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

                @if($student->bio)
                    <p class="student-card-bio">{{ $student->bio }}</p>
                @else
                    <p class="student-card-bio">Ready to connect, learn, and share study resources.</p>
                @endif

                <div class="student-card-footer">
                    <a class="lab" href="{{ route('profile.show', $student) }}" style="text-decoration:none">
                        {{ $student->total_accepted_connections ?? $student->acceptedConnectionsCount() }} {{ Str::plural('Connection', $student->total_accepted_connections ?? $student->acceptedConnectionsCount()) }}
                    </a>
                    <livewire:connect-button :target-user-id="$student->id" :compact="true" :preloaded-state="$student->connection_state ?? 'none'" :key="'discover-connect-'.$student->id" />
                </div>
            </article>
        @empty
            <x-empty-state
                title="No students match your search"
                message="Try clearing your filters or searching for another school level."
                style="grid-column:1/-1"
            />
        @endforelse
    </div>

    <div class="pagination" style="margin-top:24px">{{ $students->links() }}</div>
</div>
