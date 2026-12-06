<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1F5FE0">
    <title>@yield('title', 'Something went wrong') | KONEKTA</title>
    <meta name="description" content="KONEKTA is a student peer-support and academic collaboration community.">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon" sizes="16x16 32x32 48x48">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--primary:#1F5FE0;--sunshine:#FFD93B;--ink:#0A1F55;--muted:#60708F;--line:#C9D8F4;--canvas:#F4F9FF;--soft:#E7F0FF}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;background:var(--canvas);color:var(--ink);font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif}
        a{color:inherit}
        .site-header{border-bottom:1px solid var(--line);background:rgba(255,255,255,.92);backdrop-filter:blur(12px)}
        .header-inner{max-width:1200px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .brand{display:inline-flex;align-items:center;gap:10px;font-weight:900;font-size:20px;letter-spacing:-.03em;text-decoration:none}
        .brand img{width:38px;height:38px;object-fit:contain}
        .brand b{color:var(--primary)}
        .site-nav{display:flex;gap:18px;flex-wrap:wrap;font-size:13px;font-weight:700}
        .site-nav a{text-decoration:none;color:var(--muted)}
        .site-nav a:hover{color:var(--primary)}
        main{flex:1;display:grid;place-items:center;padding:clamp(32px,7vw,80px) 20px}
        .error-card{width:100%;max-width:620px;background:#fff;border:1px solid var(--line);border-radius:26px;padding:clamp(28px,6vw,48px);text-align:center;box-shadow:0 18px 50px rgba(10,31,85,.09)}
        .error-code{display:inline-flex;align-items:center;justify-content:center;min-width:74px;min-height:40px;padding:6px 16px;border-radius:999px;background:var(--sunshine);color:var(--ink);font-size:13px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}
        h1{margin:20px 0 12px;font-size:clamp(1.7rem,5vw,2.6rem);line-height:1.08;letter-spacing:-.03em;font-weight:900}
        p{margin:0 auto;max-width:46ch;color:var(--muted);font-size:16px;line-height:1.65}
        .error-actions{display:flex;gap:12px;flex-wrap:wrap;justify-content:center;margin-top:28px}
        .button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:10px 20px;border:0;border-radius:999px;background:var(--primary);color:#fff;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;text-decoration:none;box-shadow:2px 3px 0 var(--ink);transition:transform .16s,box-shadow .16s}
        .button:hover{transform:translateY(-1px) scale(1.02);box-shadow:3px 4px 0 var(--ink)}
        .button-ghost{background:transparent;color:var(--ink);box-shadow:none;border:1px solid var(--line)}
        .button-ghost:hover{background:var(--soft);box-shadow:none;transform:none}
        .site-footer{border-top:1px solid var(--line);background:#fff}
        .footer-inner{max-width:1200px;margin:0 auto;padding:18px 24px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;color:var(--muted);font-size:12px}
        @media(max-width:640px){.site-nav{display:none}.error-actions{flex-direction:column}.button{width:100%}}
    </style>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ url('/') }}" aria-label="KONEKTA home">
            <img src="{{ asset('images/brand/logo-mark-1x.png') }}" alt="" width="38" height="38" loading="eager">
            <span>KONE<b>KTA</b></span>
        </a>
        <nav class="site-nav" aria-label="Primary navigation">
            <a href="{{ url('/') }}">Home</a>
            <a href="{{ url('/requests') }}">Help Community</a>
            <a href="{{ url('/resources') }}">Resource Library</a>
            <a href="{{ url('/login') }}">Sign in</a>
        </nav>
    </div>
</header>
<main id="main-content">
    <section class="error-card" role="alert">
        <span class="error-code">@yield('code', 'Error')</span>
        <h1>@yield('heading', 'Something went wrong')</h1>
        <p>@yield('message', 'Please try again. If the problem continues, contact the KONEKTA team.')</p>
        <div class="error-actions">
            @yield('actions')
        </div>
    </section>
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <span>&copy; {{ now()->year }} KONEKTA — Connect. Collaborate. Help Each Other.</span>
        <span>Student peer support</span>
    </div>
</footer>
</body>
</html>
