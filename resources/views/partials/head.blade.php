<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta property="og:image" content="{{ asset('images/brand/social-card.png') }}">
<meta property="og:image:alt" content="KONEKTA — Connect. Collaborate. Help Each Other.">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ asset('images/brand/social-card.png') }}">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
