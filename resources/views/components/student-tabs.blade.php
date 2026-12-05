@auth
    @php
        $tabUser              = auth()->user();
        $pendingIncomingCount = $tabUser->pendingIncomingConnectionsCount();
        $unreadMessagesCount  = $tabUser->unreadMessagesCount();
        $ownProfileActive     = request()->routeIs('profile.show')
            && (int) optional(request()->route('user'))->id === $tabUser->id;

        $tabs = [
            ['route' => 'dashboard',         'icon' => 'dashboard',   'label' => 'Dashboard',         'active' => request()->routeIs('dashboard')],
            ['route' => 'students.index',    'icon' => 'group_add',   'label' => 'Discover Students', 'active' => request()->routeIs('students.index')],
            ['route' => 'connections.index', 'icon' => 'diversity_3', 'label' => 'My Connections',    'active' => request()->routeIs('connections.*'), 'badge' => $pendingIncomingCount],
            ['route' => 'messages.index',    'icon' => 'chat',        'label' => 'Messages',          'active' => request()->routeIs('messages.*'),    'badge' => $unreadMessagesCount],
            ['route' => 'resources.index',   'icon' => 'menu_book',   'label' => 'Resource Library',  'active' => request()->routeIs('resources.*')],
            ['route' => 'requests.index',    'icon' => 'help',        'label' => 'Help Community',    'active' => request()->routeIs('requests.*')],
            ['route' => null,                'icon' => 'person',      'label' => 'My Profile',        'active' => $ownProfileActive, 'href' => route('profile.show', $tabUser)],
        ];
    @endphp

    {{-- Drawer backdrop --}}
    <div class="workspace-drawer-backdrop" id="workspace-drawer-backdrop" aria-hidden="true"></div>

    {{-- Slide-in drawer (opened by the header hamburger button) --}}
    <aside class="workspace-drawer" id="workspace-drawer" aria-label="Workspace menu" aria-hidden="true">

        <div class="workspace-drawer-header">
            <a class="workspace-drawer-profile" href="{{ route('profile.show', $tabUser) }}">
                @if($tabUser->profile_picture && Storage::disk('public')->exists($tabUser->profile_picture))
                    <img src="{{ Storage::disk('public')->url($tabUser->profile_picture) }}"
                         alt="{{ $tabUser->name }}" class="workspace-drawer-avatar" loading="lazy" decoding="async">
                @else
                    <span class="workspace-drawer-initials">{{ $tabUser->initials() }}</span>
                @endif
                <div class="workspace-drawer-identity">
                    <strong>{{ $tabUser->name }}</strong>
                    <small>{{ $tabUser->isAdmin() ? 'Administrator' : $tabUser->academicLabel() }}</small>
                </div>
            </a>
            <button type="button" class="icon-button workspace-drawer-close"
                    id="workspace-drawer-close" aria-label="Close menu">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <nav class="workspace-drawer-nav" aria-label="Workspace pages">
            @foreach($tabs as $tab)
                @php
                    $href  = $tab['href'] ?? route($tab['route']);
                    $badge = $tab['badge'] ?? 0;
                @endphp
                <a class="workspace-drawer-link {{ $tab['active'] ? 'is-active' : '' }}"
                   href="{{ $href }}"
                   @if($tab['active']) aria-current="page" @endif>
                    <span class="material-symbols-outlined" aria-hidden="true">{{ $tab['icon'] }}</span>
                    <span>{{ $tab['label'] }}</span>
                    @if($badge > 0)
                        <span class="nav-badge nav-badge-alert" style="margin-left:auto">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="workspace-drawer-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="workspace-drawer-link workspace-drawer-logout">
                    <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    <span>Log out</span>
                </button>
            </form>
        </div>

    </aside>
@endauth
