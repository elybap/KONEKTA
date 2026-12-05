<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1F5FE0">
    <title>@yield('title','KONEKTA — Connect. Collaborate. Help Each Other.')</title>
    <meta name="description" content="KONEKTA is a student peer-support and academic collaboration community.">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <meta property="og:image" content="{{ asset('images/brand/social-card.png') }}">
    <meta property="og:image:alt" content="KONEKTA — Connect. Collaborate. Help Each Other.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('images/brand/social-card.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700&family=Unbounded:wght@800;900&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body>
<div class="page-progress" id="page-progress" aria-hidden="true"></div>
<div class="page-loader" id="page-loader" role="status" aria-label="Loading KONEKTA">
    <div class="loader-inner"><img src="{{ asset('images/brand/logo-mark-3x.png') }}" alt="KONEKTA" width="150" height="109" decoding="async" class="loader-mark"><span>KONEKTA</span></div>
</div>
<header class="glass-header">
    <div class="header-inner">
        <a class="brand-link" href="{{ route('home') }}" aria-label="KONEKTA home"><x-logo variant="full" tone="dark" /></a>
        <button class="icon-button menu-button" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primary-navigation"><span class="material-symbols-outlined">menu</span></button>
        <nav class="primary-navigation" id="primary-navigation" aria-label="Primary navigation">
            <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a class="nav-link {{ request()->routeIs('how-it-works','about') ? 'is-active' : '' }}" href="{{ route('how-it-works') }}" @if(request()->routeIs('how-it-works','about')) aria-current="page" @endif>How It Works</a>
            <a class="nav-link {{ request()->routeIs('requests.*') ? 'is-active' : '' }}" href="{{ route('requests.index') }}" @if(request()->routeIs('requests.*')) aria-current="page" @endif>Help Community</a>
            <a class="nav-link {{ request()->routeIs('resources.*') ? 'is-active' : '' }}" href="{{ route('resources.index') }}" @if(request()->routeIs('resources.*')) aria-current="page" @endif>Resource Library</a>
            @auth
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                <a class="nav-link mobile-only-nav {{ request()->routeIs('students.index') ? 'is-active' : '' }}" href="{{ route('students.index') }}">Discover Students</a>
                <a class="nav-link mobile-only-nav {{ request()->routeIs('connections.*') ? 'is-active' : '' }}" href="{{ route('connections.index') }}">My Connections</a>
                <a class="nav-link mobile-only-nav {{ request()->routeIs('messages.*') ? 'is-active' : '' }}" href="{{ route('messages.index') }}">Messages</a>
                <a class="nav-link mobile-only-nav {{ request()->routeIs('profile.edit') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}">Account Settings</a>
                @if(auth()->user()->isAdmin())
                    <a class="nav-link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Admin</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="mobile-only-nav" style="margin-top:4px">@csrf<button class="nav-link" type="submit" style="border:0;background:transparent;text-align:left;cursor:pointer">Log out</button></form>
            @endauth
            @guest
                <a class="nav-link mobile-auth-link" href="{{ route('login') }}">Login</a>
                <a class="nav-link mobile-auth-link" href="{{ route('register') }}">Join KONEKTA</a>
            @endguest
        </nav>
        <div class="header-actions">
            @auth
                <a class="button button-accent header-cta" href="{{ route('requests.index') }}"><span>Ask for Help</span></a>
                    <div class="notification-wrap">
                    <button class="icon-button notification-button" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notification-panel">
                        <span class="material-symbols-outlined">notifications</span>
                        @if(auth()->user()->unreadNotifications->count())
                            <span class="notification-dot" aria-label="{{ auth()->user()->unreadNotifications->count() }} unread notifications"></span>
                        @endif
                    </button>
                    <div class="notification-panel" id="notification-panel" role="dialog" aria-label="Notifications">
                        <div class="panel-heading">
                            <b>Notifications</b>
                            <span class="notification-unread-label">{{ auth()->user()->unreadNotifications->count() }} unread</span>
                        </div>
                        @forelse(auth()->user()->notifications()->latest()->take(10)->get() as $notification)
                            @php
                                $data = $notification->data ?? [];
                                $link = $data['link'] ?? null;
                                $isUnread = is_null($notification->read_at);
                                $icon = match($data['type'] ?? '') {
                                    'love_received' => 'favorite',
                                    'shared_file_activity' => 'description',
                                    'appreciation' => 'volunteer_activism',
                                    'response' => 'forum',
                                    default => 'notifications',
                                };
                                $isLove = ($data['type'] ?? '') === 'love_received';
                            @endphp
                            <form method="POST" action="{{ route('notifications.markRead', $notification->id) }}" class="notification-read-form">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="notification-item {{ $isUnread ? 'is-unread' : '' }}">
                                    <span class="notif-icon material-symbols-outlined {{ $isLove ? 'notif-love' : '' }}">{{ $icon }}</span>
                                    <span class="notif-body">
                                        <span class="notif-message">{{ $data['message'] ?? 'New update' }}</span>
                                        <span class="notif-time">{{ $notification->created_at?->diffForHumans() }}</span>
                                    </span>
                                    @if($isUnread)<span class="notif-dot" aria-label="Unread"></span>@endif
                                </button>
                            </form>
                        @empty
                            <div class="notification-empty">
                                <span class="material-symbols-outlined">notifications_none</span>
                                <p>You're all caught up.</p>
                            </div>
                        @endforelse
                        <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="button button-soft button-small notification-read-all" type="submit">Mark all read</button></form>
                    </div>
                </div>
                <a class="profile-chip" href="{{ route('profile.show',auth()->user()) }}" aria-label="Open profile">
                    @if(auth()->user()->profile_picture && Storage::disk('public')->exists(auth()->user()->profile_picture))
                        <img src="{{ Storage::disk('public')->url(auth()->user()->profile_picture) }}" alt="{{ auth()->user()->name }}">
                    @else
                        <span class="initials-avatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</span>
                    @endif
                    <span class="profile-copy"><b>{{ Str::limit(auth()->user()->name,22) }}</b><small>{{ auth()->user()->isAdmin() ? 'ADMIN PROFILE' : auth()->user()->academicLabel() }}</small></span>
                </a>
                {{-- Hamburger: opens the workspace drawer defined in student-tabs --}}
                <button
                    type="button"
                    class="icon-button workspace-hamburger"
                    id="workspace-menu-btn"
                    aria-label="Open workspace menu"
                    aria-expanded="false"
                    aria-controls="workspace-drawer"
                >
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <form method="POST" action="{{ route('logout') }}" class="logout-form">@csrf<button class="icon-button" type="submit" aria-label="Log out"><span class="material-symbols-outlined">logout</span></button></form>
            @else
                <a class="button button-ghost" href="{{ route('login') }}">Login</a>
                <a class="button button-accent" href="{{ route('register') }}">Join KONEKTA</a>
            @endauth
        </div>
    </div>
</header>
@auth
    @if(!auth()->user()->hasVerifiedEmail())
        <aside class="verification-banner" role="status">
            <p><strong>Verify your email first</strong> to post, share resources, and send hearts.</p>
            <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="button button-small" type="submit"><span class="button-label">Resend verification</span></button></form>
        </aside>
    @endif
@endauth
<main id="main-content">
    @if(session('success'))<div class="toast toast-success" role="status" aria-live="polite" data-toast><span class="material-symbols-outlined">check_circle</span><span>{{ session('success') }}</span><button type="button" class="toast-close" aria-label="Dismiss">close</button></div>@endif
    @if(session('verification_delivery') === 'sent' && auth()->check())<div class="toast toast-success" role="status" aria-live="polite" data-toast><span class="material-symbols-outlined">check_circle</span><span>Verification email sent to {{ auth()->user()->email }}. Check your inbox and spam folder.</span><button type="button" class="toast-close" aria-label="Dismiss">close</button></div>@elseif(session('verification_delivery') === 'failed')<div class="toast toast-error" role="alert" aria-live="assertive" data-toast><span class="material-symbols-outlined">error</span><span>We couldn’t send your verification email right now. Please retry in a moment.</span><button type="button" class="toast-close" aria-label="Dismiss">close</button></div>@endif
    @if(session('email_verified_welcome') && !auth()->check())<div class="container" style="padding-top:12px;padding-bottom:0"><a class="button" href="{{ route('login') }}">Log in to KONEKTA</a></div>@endif
    @if($errors->any())<div class="toast toast-error" role="alert" aria-live="polite" data-toast><span class="material-symbols-outlined">error</span><span>Please review the highlighted fields.</span><button type="button" class="toast-close" aria-label="Dismiss">close</button></div>@endif
    @yield('content') {{ $slot ?? '' }}
</main>
@auth
@if(auth()->user()->isAdmin() && !request()->routeIs('admin.*'))
<a class="admin-float-button" href="{{ route('admin.dashboard') }}" aria-label="Open Admin Dashboard"><span class="material-symbols-outlined" aria-hidden="true">admin_panel_settings</span><span>Admin Dashboard</span></a>
@endif
@endauth
<button class="back-to-top" id="back-to-top" type="button" aria-label="Back to top"><span class="material-symbols-outlined">arrow_upward</span></button>
<footer class="site-footer">
    <div class="footer-inner">
        <a class="brand-link" href="{{ route('home') }}" aria-label="KONEKTA home"><x-logo variant="full" tone="light" /></a>
        <p>Connect. Collaborate. Help Each Other.</p>
        <nav aria-label="Footer navigation"><a href="{{ route('home') }}">Home</a><a href="{{ route('how-it-works') }}">How It Works</a><a href="{{ route('requests.index') }}">Help Community</a><a href="{{ route('resources.index') }}">Resource Library</a><a href="{{ route('contact') }}">Contact</a></nav>
        <small>© {{ now()->year }} KONEKTA</small>
    </div>
</footer>
@livewireScripts
@fluxScripts
@auth
    <x-student-tabs />
@endauth
@stack('scripts')
</body>
</html>
