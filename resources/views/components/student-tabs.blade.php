@auth
    @php
        $tabUser = auth()->user();
        $pendingIncomingCount = $tabUser->pendingIncomingConnectionsCount();
        $unreadMessagesCount = $tabUser->unreadMessagesCount();
        $ownProfileActive = request()->routeIs('profile.show') && (int) optional(request()->route('user'))->id === $tabUser->id;
    @endphp
    <div class="workspace-tabs-shell">
        <nav class="workspace-tabs" aria-label="Student workspace navigation">
            <a class="workspace-tab {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
                <span>Dashboard</span>
            </a>
            <a class="workspace-tab {{ request()->routeIs('students.index') ? 'is-active' : '' }}" href="{{ route('students.index') }}" @if(request()->routeIs('students.index')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">group_add</span>
                <span>Discover Students</span>
            </a>
            <a class="workspace-tab {{ request()->routeIs('connections.*') ? 'is-active' : '' }}" href="{{ route('connections.index') }}" @if(request()->routeIs('connections.*')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">diversity_3</span>
                <span>My Connections</span>
                @if($pendingIncomingCount > 0)
                    <span class="nav-badge nav-badge-alert" title="Pending connection requests">{{ $pendingIncomingCount }}</span>
                @endif
            </a>
            <a class="workspace-tab {{ request()->routeIs('messages.*') ? 'is-active' : '' }}" href="{{ route('messages.index') }}" @if(request()->routeIs('messages.*')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">chat</span>
                <span>Messages</span>
                @if($unreadMessagesCount > 0)
                    <span class="nav-badge nav-badge-alert" title="Unread messages">{{ $unreadMessagesCount }}</span>
                @endif
            </a>
            <a class="workspace-tab {{ request()->routeIs('resources.*') ? 'is-active' : '' }}" href="{{ route('resources.index') }}" @if(request()->routeIs('resources.*')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                <span>Resource Library</span>
            </a>
            <a class="workspace-tab {{ request()->routeIs('requests.*') ? 'is-active' : '' }}" href="{{ route('requests.index') }}" @if(request()->routeIs('requests.*')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">help</span>
                <span>Help Requests</span>
            </a>
            <a class="workspace-tab {{ $ownProfileActive ? 'is-active' : '' }}" href="{{ route('profile.show', $tabUser) }}" @if($ownProfileActive) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                <span>My Profile</span>
            </a>
            <a class="workspace-tab {{ request()->routeIs('profile.edit', 'profile.edit.public', 'security.edit', 'appearance.edit') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit', 'profile.edit.public', 'security.edit', 'appearance.edit')) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">settings</span>
                <span>Settings</span>
            </a>
        </nav>
    </div>
@endauth
