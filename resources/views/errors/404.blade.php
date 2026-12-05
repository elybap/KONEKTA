<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1F5FE0">
    <title>Page not found | KONEKTA</title>
    <meta name="description" content="KONEKTA is a student peer-support and academic collaboration community.">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon" sizes="16x16 32x32 48x48">
    @vite(['resources/css/app.css'])
</head>
<body>
<header class="glass-header">
    <div class="header-inner">
        <a class="brand-link" href="{{ route('home') }}" aria-label="KONEKTA home"><x-logo variant="full" tone="dark" /></a>
        <nav class="primary-navigation" aria-label="Primary navigation">
            <a class="nav-link" href="{{ route('home') }}">Home</a>
            <a class="nav-link" href="{{ route('how-it-works') }}">How It Works</a>
            <a class="nav-link" href="{{ route('requests.index') }}">Help Community</a>
            <a class="nav-link" href="{{ route('resources.index') }}">Resource Library</a>
            <a class="nav-link" href="{{ route('login') }}">Login</a>
        </nav>
    </div>
</header>
<main id="main-content">
    <section class="container" style="padding:clamp(48px,10vw,96px) 0;text-align:center">
        <span class="eyebrow">404</span>
        <h1 style="font-size:clamp(2rem,5vw,3.25rem)">Page not found</h1>
        <p>The page you are looking for does not exist or has moved.</p>
        <div class="hero-actions" style="justify-content:center">
            <a class="button" href="{{ route('home') }}">Back to home</a>
            <a class="button button-ghost" href="{{ route('requests.index') }}">Browse help requests</a>
        </div>
    </section>
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <a class="brand-link" href="{{ route('home') }}" aria-label="KONEKTA home"><x-logo variant="full" tone="light" /></a>
        <p>Connect. Collaborate. Help Each Other.</p>
        <nav aria-label="Footer navigation"><a href="{{ route('home') }}">Home</a><a href="{{ route('how-it-works') }}">How It Works</a><a href="{{ route('requests.index') }}">Help Community</a><a href="{{ route('resources.index') }}">Resource Library</a><a href="{{ route('contact') }}">Contact</a></nav>
        <small>&copy; {{ now()->year }} KONEKTA</small>
    </div>
</footer>
</body>
</html>
