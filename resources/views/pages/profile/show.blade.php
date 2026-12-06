@extends('layouts.app')
@section('title', $user->name.' — KONEKTA')
@section('content')
<div class="container profile-page" data-profile-id="{{ $user->id }}">
    <div class="profile-cover"></div>
    <div class="profile-avatar">
        @if($user->profile_picture && Storage::disk('public')->exists($user->profile_picture))
            <img src="{{ Storage::disk('public')->url($user->profile_picture) }}" alt="{{ $user->name }}">
        @else
            {{ $user->initials() }}
        @endif
    </div>

    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:16px;align-items:center;margin-top:12px">
        <div>
            <span class="eyebrow">{{ $user->isAdmin() ? 'Administrator profile' : 'Student profile' }}</span>
            <h1 style="font-size:clamp(2rem,5vw,3.25rem);margin-bottom:6px">{{ $user->name }}</h1>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:8px">
                <span class="lab">{{ $user->academicLabel() }}</span>
                <a class="connection-count-pill" href="{{ route('profile.show', $user) }}#connections" aria-label="View connections">
                    <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px">diversity_3</span>
                    <span>{{ $connectionsCount }} Connected {{ Str::plural('Student', $connectionsCount) }}</span>
                </a>
            </div>
            @if($user->bio)
                <p style="margin-bottom:0">{{ $user->bio }}</p>
            @endif
        </div>

        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px">
            @auth
                @if(auth()->id() === $user->id)
                    <a class="button button-accent" href="{{ route('profile.edit.public',$user) }}">Edit profile</a>
                    <div class="heart-button" aria-label="Your received profile and resource loves" aria-disabled="true"><span class="material-symbols-outlined">favorite</span><span class="heart-count">{{ $user->total_loves }}</span></div>
                @else
                    <livewire:connect-button :target-user-id="$user->id" />
                    <x-heart-button type="profile" :id="$user->id" :owner-id="$user->id" :count="$user->total_loves" :loved="$user->loved_by_user" />
                @endif
            @else
                <a class="button button-primary" href="{{ route('login') }}">Connect Us</a>
                <x-heart-button type="profile" :id="$user->id" :owner-id="$user->id" :count="$user->total_loves" :loved="false" />
            @endauth
        </div>
    </div>

    <div class="grid g4" style="margin-top:20px">
        <div class="stat-card"><span class="eyebrow">Posted</span><div class="stat-number">{{ $user->help_requests_count }}</div><small class="lab">Help Requests</small></div>
        <div class="stat-card"><span class="eyebrow">Given</span><div class="stat-number">{{ $user->help_responses_count }}</div><small class="lab">Responses</small></div>
        <div class="stat-card"><span class="eyebrow">Shared</span><div class="stat-number">{{ $user->academic_resources_count }}</div><small class="lab">Resources</small></div>
        <div class="stat-card"><span class="eyebrow">Love</span><div class="stat-number" data-profile-love-count>{{ $user->total_loves }}</div><small class="lab">Received</small></div>
    </div>

    {{-- ——— Dedicated Shared Files card ——— --}}
    <section class="shared-files-card" aria-label="Shared files" style="margin-top:24px">
        <div class="shared-files-header">
            <div>
                <span class="eyebrow">Resources</span>
                <h2 style="margin-bottom:0">Shared Files</h2>
            </div>
            <span class="shared-files-count-badge">{{ $user->academic_resources_count }} {{ Str::plural('file', $user->academic_resources_count) }}</span>
        </div>

        @if($resources->isNotEmpty())
            <div class="grid g3" style="margin-top:18px">
                @foreach($resources as $resource)
                    @php
                        $ext = strtolower(pathinfo($resource->original_file_name ?? '', PATHINFO_EXTENSION));
                        $iconMap = [
                            'pdf'  => ['icon'=>'picture_as_pdf','color'=>'#E44'],
                            'doc'  => ['icon'=>'article','color'=>'#1A73E8'],
                            'docx' => ['icon'=>'article','color'=>'#1A73E8'],
                            'ppt'  => ['icon'=>'slideshow','color'=>'#C55A11'],
                            'pptx' => ['icon'=>'slideshow','color'=>'#C55A11'],
                            'xls'  => ['icon'=>'table_chart','color'=>'#1E8449'],
                            'xlsx' => ['icon'=>'table_chart','color'=>'#1E8449'],
                            'png'  => ['icon'=>'image','color'=>'#7E57C2'],
                            'jpg'  => ['icon'=>'image','color'=>'#7E57C2'],
                            'jpeg' => ['icon'=>'image','color'=>'#7E57C2'],
                        ];
                        $fileIcon = $iconMap[$ext] ?? ['icon'=>'insert_drive_file','color'=>'var(--primary)'];
                    @endphp
                    <div class="shared-file-card">
                        <div class="shared-file-icon" style="background:{{ $fileIcon['color'] }}22;color:{{ $fileIcon['color'] }}">
                            <span class="material-symbols-outlined">{{ $fileIcon['icon'] }}</span>
                        </div>
                        <div class="shared-file-meta">
                            <strong class="shared-file-name">{{ $resource->title }}</strong>
                            @if($resource->description)
                                <p class="shared-file-desc">{{ Str::limit($resource->description, 72) }}</p>
                            @endif
                            <div class="shared-file-info">
                                @if($resource->original_file_name)
                                    <span class="lab shared-file-type">{{ strtoupper($ext) }}</span>
                                @endif
                                @if($resource->file_size)
                                    <span class="shared-file-size">{{ number_format($resource->file_size / 1024, 0) }} KB</span>
                                @endif
                                <span class="shared-file-date">{{ $resource->created_at?->format('M j, Y') }}</span>
                            </div>
                        </div>
                        @auth
                            <div class="shared-file-actions">
                                <a class="button button-soft button-small" href="{{ route('resources.preview', $resource) }}" title="View file">
                                    <span class="material-symbols-outlined">visibility</span>
                                    <span>View</span>
                                </a>
                                <a class="button button-ghost button-small" href="{{ route('resources.download', $resource) }}" title="Download file">
                                    <span class="material-symbols-outlined">download</span>
                                </a>
                            </div>
                        @else
                            <div class="shared-file-actions">
                                <a class="button button-soft button-small" href="{{ route('login') }}">Login to view</a>
                            </div>
                        @endauth
                    </div>
                @endforeach
            </div>
        @else
            <div class="shared-files-empty">
                <span class="material-symbols-outlined">folder_open</span>
                <p>No shared files yet. When this student shares resources, they will appear here.</p>
            </div>
        @endif
    </section>

    <div class="subtabs-bar" role="tablist" aria-label="Profile sections" data-profile-tabs>
        <button type="button" role="tab" aria-selected="true" class="subtab-button is-active" data-profile-tab="all">All Activity</button>
        <button type="button" role="tab" aria-selected="false" class="subtab-button" data-profile-tab="connections">Connections ({{ $connectionsCount }})</button>
        <button type="button" role="tab" aria-selected="false" class="subtab-button" data-profile-tab="requests">Help Requests ({{ $requests->count() }})</button>
        <button type="button" role="tab" aria-selected="false" class="subtab-button" data-profile-tab="resources">Shared Resources ({{ $resources->count() }})</button>
        <button type="button" role="tab" aria-selected="false" class="subtab-button" data-profile-tab="recognition">Recognition ({{ $appreciations->count() }})</button>
    </div>

    <section data-profile-panel="connections">
        <h2 style="margin-top:16px">Connections</h2>
        <div class="grid g3">
            @forelse($connectedStudents as $student)
                <article class="student-card">
                    <div class="student-card-header">
                        <x-student-avatar :user="$student" :size="48" />
                        <div class="student-card-meta">
                            <h3><a href="{{ route('profile.show', $student) }}">{{ $student->name }}</a></h3>
                            <p class="student-meta-line">{{ $student->school_level ?: ($student->course ?: 'Student') }}</p>
                            @if($student->school_name)
                                <p class="student-meta-line">{{ $student->school_name }}</p>
                            @endif
                        </div>
                    </div>
                    @auth
                        @if(auth()->user()->isConnectedWith($student))
                            <div class="student-card-footer">
                                <a class="button button-accent button-small" href="{{ route('messages.index', ['with' => $student->id]) }}">Message</a>
                            </div>
                        @endif
                    @endauth
                </article>
            @empty
                <x-empty-state title="No connections yet" message="No connections yet. Discover students and start building your network!" style="grid-column:1/-1">
                    @auth
                        @if(auth()->id() === $user->id)
                            <a class="button button-accent" href="{{ route('students.index') }}">Discover Students</a>
                        @endif
                    @endauth
                </x-empty-state>
            @endforelse
        </div>
    </section>

    <section data-profile-panel="requests">
        <h2 style="margin-top:32px">Help requests</h2>
        <div class="grid g2">
            @forelse($requests as $request)
                <x-ticket-card tab="{{ $request->subject }}"><h3><a href="{{ route('requests.show',$request) }}">{{ $request->title }}</a></h3><x-status-pill :status="$request->status" /></x-ticket-card>
            @empty
                <x-empty-state title="No help requests yet" style="grid-column:1/-1" />
            @endforelse
        </div>
    </section>

    <section data-profile-panel="resources">
        <h2 style="margin-top:32px">Shared resources</h2>
        <div class="grid g3">
            @forelse($resources as $resource)
                <x-ticket-card tab="{{ $resource->category }}" tone="ticket-lime" class="resource-mini-card">
                    <div class="resource-card-heading"><span class="material-symbols-outlined" aria-hidden="true">description</span><h3>{{ $resource->title }}</h3></div>
                    <p>{{ filled($resource->description) ? $resource->description : 'No description yet' }}</p>
                    @auth
                        <div class="card-actions">
                            <a class="button button-small" href="{{ route('resources.preview', $resource) }}">View</a>
                            @if(auth()->id() === $resource->user_id || auth()->user()->isAdmin())
                                @if(auth()->user()->isAdmin())
                                    <a class="lab" href="{{ route('admin.resources.edit',$resource) }}">Edit</a>
                                @else
                                    <a class="lab" href="{{ route('resources.index') }}">Manage</a>
                                @endif
                            @endif
                        </div>
                    @endauth
                </x-ticket-card>
            @empty
                <x-empty-state title="No resources yet" style="grid-column:1/-1" />
            @endforelse
        </div>
    </section>

    <section data-profile-panel="recognition">
        <h2 style="margin-top:32px">Recognition</h2>
        <div class="grid g3">
            @forelse($appreciations as $appreciation)
                <x-ticket-card tab="Thanks" tone="ticket-accent"><p>“{{ $appreciation->message }}”</p><span class="lab">— {{ $appreciation->sender->name }}</span></x-ticket-card>
            @empty
                <x-empty-state title="No appreciation yet" style="grid-column:1/-1" />
            @endforelse
        </div>
    </section>

    @auth
        @if(auth()->id() !== $user->id)
            <div class="card form-card" style="margin-top:24px;margin-left:0">
                <span class="eyebrow">Send appreciation</span>
                <h3>Thank {{ explode(' ', $user->name)[0] }}</h3>
                <form method="POST" action="{{ route('appreciations.store') }}">
                    @csrf
                    <input type="hidden" name="recipient_id" value="{{ $user->id }}">
                    <label>Thank-you message</label>
                    <textarea name="message" required></textarea>
                    @error('message')<div class="error">{{ $message }}</div>@enderror
                    <button class="button button-accent" type="submit"><span class="button-label">Send appreciation</span></button>
                </form>
            </div>
        @endif
    @endauth
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabBar = document.querySelector('[data-profile-tabs]');
    if (!tabBar) return;
    const buttons = tabBar.querySelectorAll('[data-profile-tab]');
    const panels = document.querySelectorAll('[data-profile-panel]');

    const activate = (selected) => {
        buttons.forEach((b) => {
            const active = b.dataset.profileTab === selected;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', String(active));
        });
        panels.forEach((panel) => {
            panel.hidden = selected !== 'all' && panel.dataset.profilePanel !== selected;
        });
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => activate(btn.dataset.profileTab));
    });

    const hash = window.location.hash.replace('#', '');
    if (hash && tabBar.querySelector(`[data-profile-tab="${hash}"]`)) {
        activate(hash);
    }
});
</script>
@endpush
