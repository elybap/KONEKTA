<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <title>@yield('title','KONEKTA — Connect. Collaborate. Help Each Other.')</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
<nav class="nav"><a class="logo" href="{{ route('home') }}">KONEK<b>TA</b></a>
    <button class="burger" type="button" aria-label="Open menu" aria-expanded="false" onclick="this.nextElementSibling.classList.toggle('open')">☰</button>
    <div class="nav-links">
        <a class="nav-link {{ request()->routeIs('home')?'on':'' }}" href="{{ route('home') }}">Home</a>
        <a class="nav-link {{ request()->routeIs('how-it-works','about')?'on':'' }}" href="{{ route('how-it-works') }}">How It Works</a>
        <a class="nav-link {{ request()->routeIs('requests.*')?'on':'' }}" href="{{ route('requests.index') }}">Help Community</a>
        <a class="nav-link {{ request()->routeIs('resources.*')?'on':'' }}" href="{{ route('resources.index') }}">Resource Library</a>
        <a class="nav-link {{ request()->routeIs('access')?'on':'' }}" href="{{ route('access') }}">Access</a>
        @auth
            <a class="nav-link {{ request()->routeIs('dashboard')?'on':'' }}" href="{{ route('dashboard') }}">Dashboard</a>
        @else
            <a class="nav-link" href="{{ route('login') }}">Login</a>
            <a class="nav-link join" href="{{ route('register') }}">Join KONEKTA</a>
        @endauth
    </div>
    @auth
    <div class="nav-actions">
        <button class="notification-button" type="button" onclick="document.getElementById('notification-panel').classList.toggle('open')" aria-label="Notifications">🔔@if(auth()->user()->unreadNotifications->count())<i class="notification-dot"></i>@endif</button>
        <a class="avatar" href="{{ route('profile.show',auth()->user()) }}" title="Profile">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</a>
    </div>
    <div class="notification-panel" id="notification-panel"><b>NOTIFICATIONS</b>
        @forelse(auth()->user()->notifications()->latest()->take(8)->get() as $notification)
            <p class="{{ $notification->read_at?'':'unread' }}">{{ $notification->data['message'] ?? 'New update' }}</p>
        @empty <p>You're all caught up.</p> @endforelse
        <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="btn small">Mark read</button></form>
    </div>
    @endauth
</nav>
<main>@if(session('success'))<div class="toast success">{{ session('success') }}</div>@endif @yield('content') {{ $slot ?? '' }}</main>
<footer><a class="logo" href="{{ route('home') }}">KONEK<b>TA</b></a><p>Connect. Collaborate. Help Each Other.</p><div><a href="{{ route('home') }}">Home</a><a href="{{ route('how-it-works') }}">About</a><a href="{{ route('requests.index') }}">Help</a><a href="{{ route('resources.index') }}">Resources</a><a href="{{ route('contact') }}">Contact</a></div></footer>
</body></html>
