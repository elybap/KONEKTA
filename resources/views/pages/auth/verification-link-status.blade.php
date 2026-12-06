@extends('layouts.app')
@section('title', 'Email verification | KONEKTA')
@section('content')
<div class="auth-shell">
    <section class="auth-form">
        <x-logo variant="full" tone="dark" />
        <span class="eyebrow" style="display:block;margin-top:32px">Email verification</span>
        @if($reason === 'expired')
            <h1 style="font-size:clamp(2rem,5vw,3.25rem)">This link expired.</h1>
            <p>Verification links are valid for 60 minutes. Request a fresh link below.</p>
        @elseif($reason === 'already-verified')
            <h1 style="font-size:clamp(2rem,5vw,3.25rem)">Your email is verified.</h1>
            <p>Your KONEKTA account is ready. You can log in whenever you like.</p>
        @else
            <h1 style="font-size:clamp(2rem,5vw,3.25rem)">This link is not valid.</h1>
            <p>It may have been changed or used incorrectly. Request a fresh verification link below.</p>
        @endif
        @if(session('success'))<p class="lab">{{ session('success') }}</p>@endif
        <form method="POST" action="{{ route('verification.resend') }}" style="margin-top:20px">
            @csrf
            <label for="verification-email">Email address</label>
            <input id="verification-email" type="email" name="email" required autocomplete="email" value="{{ old('email') }}">
            @error('email')<p class="error">{{ $message }}</p>@enderror
            <button class="button" type="submit" style="margin-top:16px"><span class="button-label">Resend verification email</span></button>
        </form>
        <p style="margin-top:20px"><a class="lab" href="{{ route('login') }}">Log in</a></p>
    </section>
    <aside class="auth-visual gradient-grain"><div><x-logo variant="full" tone="light" /><h2>A secure link, whenever you need it.</h2></div></aside>
</div>
@endsection
