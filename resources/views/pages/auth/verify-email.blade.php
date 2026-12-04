@extends('layouts.app')

@section('title', 'Verify your email | KONEKTA')

@section('content')
    <div class="auth-shell">
        <section class="auth-form">
            <x-logo variant="full" tone="dark" />
            <span class="eyebrow" style="display:block;margin-top:32px">Email verification</span>
            <h1 style="font-size:clamp(2rem,5vw,3.25rem)">Check your inbox</h1>
            <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.</p>
            <p>Verify your email first to post requests, share resources, and send hearts.</p>

            @if(session('status') === 'verification-link-sent')
                <p class="lab" role="status">A fresh verification link has been sent if mail is configured.</p>
            @endif

            @if(app()->environment('local'))
                <p class="lab">Local email is caught by Mailpit at <a href="http://localhost:8025" target="_blank" rel="noopener">localhost:8025</a>.</p>
            @endif

            <div style="display:flex;gap:12px;flex-wrap:wrap">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="button" type="submit">
                        <span class="button-label">Resend verification email</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-ghost" type="submit">
                        <span class="button-label">Log out</span>
                    </button>
                </form>
            </div>
        </section>
        <aside class="auth-visual gradient-grain">
            <div>
                <x-logo variant="full" tone="light" />
                <h2>One small step before you connect.</h2>
            </div>
        </aside>
    </div>
@endsection
