@extends('layouts.app')

@section('title', $helpRequest->title.' — KONEKTA')

@section('content')
<div class="container">
    <a class="lab" href="{{ route('requests.index') }}">← Back to Help Community</a>

    <x-ticket-card tab="{{ $helpRequest->subject }}" tone="ticket-accent" style="margin-top:16px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <span class="eyebrow">Help request</span>
                <h1 style="font-size:clamp(2rem,5vw,3.25rem)">{{ $helpRequest->title }}</h1>
            </div>
            <x-status-pill :status="$helpRequest->status" />
        </div>
        <p>{{ $helpRequest->description }}</p>
        <p class="lab">Posted by <a href="{{ route('profile.show',$helpRequest->user) }}">{{ $helpRequest->user->name }}</a> · {{ $helpRequest->created_at->diffForHumans() }}</p>

        @if($helpRequest->attachment)
            <p>
                <a class="button button-small" href="{{ route('requests.attachments.preview',$helpRequest) }}">View attachment</a>
                <a class="button button-soft button-small" href="{{ route('requests.attachments.download',$helpRequest) }}">Download</a>
            </p>
        @endif

        @auth
            @if(auth()->user()->isAdmin())
                <a class="button button-soft button-small" href="{{ route('admin.help-requests.edit',$helpRequest) }}">Edit</a>
            @endif
            @if(auth()->id() === $helpRequest->user_id)
                <form method="POST" action="{{ route('requests.destroy',$helpRequest) }}" onsubmit="return confirm('Delete this request?')">
                    @csrf
                    @method('DELETE')
                    <button class="button button-danger button-small" type="submit"><span class="button-label">Delete request</span></button>
                </form>
            @endif
        @endauth
    </x-ticket-card>

    <span class="eyebrow" style="display:block;margin-top:32px">Responses</span>
    <h2>{{ $helpRequest->responses_count }} response{{ $helpRequest->responses_count === 1 ? '' : 's' }}</h2>

    <div class="grid g2">
        @forelse($helpRequest->responses as $response)
            <x-ticket-card tab="Reply">
                <p>{{ $response->response }}</p>
                <p class="lab"><a href="{{ route('profile.show',$response->user) }}">{{ $response->user->name }}</a> · {{ $response->created_at->diffForHumans() }}</p>
                @auth
                    @if(auth()->id() === $response->user_id || auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('responses.destroy',$response) }}">
                            @csrf
                            @method('DELETE')
                            <button class="button button-danger button-small" type="submit"><span class="button-label">Delete</span></button>
                        </form>
                    @endif
                @endauth
            </x-ticket-card>
        @empty
            <x-empty-state title="No responses yet" message="Be the first to offer a helpful explanation." style="grid-column:1/-1" />
        @endforelse
    </div>

    @auth
        <div class="card form-card" style="margin-top:24px;margin-left:0">
            <span class="eyebrow">Offer help</span>
            <h3>Your response</h3>
            <form method="POST" action="{{ route('requests.respond',$helpRequest) }}">
                @csrf
                <label>Your response</label>
                <textarea name="response" rows="5" required></textarea>
                @error('response')<div class="error">{{ $message }}</div>@enderror
                <button class="button" type="submit"><span class="button-label">Submit response</span></button>
            </form>

            @if(auth()->id() === $helpRequest->user_id || auth()->user()->isAdmin())
                <form method="POST" action="{{ route('requests.resolve',$helpRequest) }}" style="margin-top:12px">
                    @csrf
                    @method('PATCH')
                    <button class="button button-accent" type="submit"><span class="button-label">Mark as resolved</span></button>
                </form>
            @endif
        </div>
    @else
        <a class="button" href="{{ route('login') }}">Login to respond</a>
    @endauth
</div>
@endsection
