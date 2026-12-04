@extends('layouts.app')
@section('title', $user->name.' — KONEKTA')
@section('content')
<div class="container">
    <div class="profile-cover" style="background-image:linear-gradient(rgba(255,255,255,.18),rgba(255,255,255,.18)),url('{{ asset('images/brand/gradient-liquid-pastel.webp') }}');background-size:cover;background-position:center"></div>
    <div class="profile-avatar">
        @if($user->profile_picture)
            <img src="{{ Storage::url($user->profile_picture) }}" alt="{{ $user->name }}">
        @else
            {{ strtoupper(substr($user->name,0,2)) }}
        @endif
    </div>
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center">
        <div>
            <span class="eyebrow">Student profile</span>
            <h1 style="font-size:clamp(2rem,5vw,3.25rem)">{{ $user->name }}</h1>
            <span class="lab">{{ $user->course }} · {{ $user->year_level }} Year · Section {{ $user->section }}</span>
            <p>{{ $user->bio }}</p>
        </div>
        @auth
            @if(auth()->id() === $user->id)
                <a class="button button-accent" href="{{ route('profile.edit.public',$user) }}">Edit profile</a>
            @endif
        @endauth
        @if(auth()->check() && auth()->id() !== $user->id)
            <x-heart-button type="profile" :id="$user->id" :count="$user->total_loves" :loved="$user->loved_by_user" />
        @elseif(auth()->guest())
            <x-heart-button type="profile" :id="$user->id" :count="$user->total_loves" :loved="false" />
        @else
            <div class="heart-button" aria-label="Your received profile and resource loves" aria-disabled="true"><span class="material-symbols-outlined">favorite</span><span class="heart-count">{{ $user->total_loves }}</span></div>
        @endif
    </div>
    <div class="grid g4" style="margin-top:20px">
        <div class="stat-card"><span class="eyebrow">Posted</span><div class="stat-number">{{ $user->help_requests_count }}</div></div>
        <div class="stat-card"><span class="eyebrow">Given</span><div class="stat-number">{{ $user->help_responses_count }}</div></div>
        <div class="stat-card"><span class="eyebrow">Shared</span><div class="stat-number">{{ $user->academic_resources_count }}</div></div>
        <div class="stat-card"><span class="eyebrow">Love</span><div class="stat-number">{{ $user->total_loves }}</div></div>
    </div>
    <h2 style="margin-top:32px">Help requests</h2>
    <div class="grid g2">
        @forelse($requests as $request)
            <x-ticket-card tab="{{ $request->subject }}"><h3><a href="{{ route('requests.show',$request) }}">{{ $request->title }}</a></h3><x-status-pill :status="$request->status" /></x-ticket-card>
        @empty
            <x-empty-state title="No help requests yet" style="grid-column:1/-1" />
        @endforelse
    </div>
    <h2 style="margin-top:32px">Shared resources</h2>
    <div class="grid g3">
        @forelse($resources as $resource)
            <x-ticket-card tab="{{ $resource->category }}" tone="ticket-lime">
                <h3>{{ $resource->title }}</h3>
                <p class="resource-description">{{ filled($resource->description) ? Str::limit($resource->description,160) : 'No description yet' }}</p><x-heart-button type="resource" :id="$resource->id" :count="$resource->loves_count" :loved="($resource->loves_exists ?? false)" :disabled="auth()->check() && auth()->id() === $resource->user_id" />
                @auth
                    @if(auth()->id() === $resource->user_id || auth()->user()->isAdmin())
                        @if(auth()->user()->isAdmin())
                            <a class="lab" href="{{ route('admin.resources.edit',$resource) }}">Add or edit description</a>
                        @else
                            <a class="lab" href="{{ route('resources.index') }}">Add or edit description</a>
                        @endif
                    @endif
                @endauth
            </x-ticket-card>
        @empty
            <x-empty-state title="No resources yet" style="grid-column:1/-1" />
        @endforelse
    </div>
    <h2 style="margin-top:32px">Recognition</h2>
    <div class="grid g3">
        @forelse($appreciations as $appreciation)
            <x-ticket-card tab="Thanks" tone="ticket-accent"><p>“{{ $appreciation->message }}”</p><span class="lab">— {{ $appreciation->sender->name }}</span></x-ticket-card>
        @empty
            <x-empty-state title="No appreciation yet" style="grid-column:1/-1" />
        @endforelse
    </div>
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
