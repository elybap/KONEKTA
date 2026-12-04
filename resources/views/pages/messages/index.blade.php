@extends('layouts.app')
@section('title', 'Messages — KONEKTA')
@section('content')
<div class="container">
    <x-student-tabs />
    @if($connectionError)
        <div class="card" style="padding:14px 18px;margin-bottom:16px;border-left:5px solid var(--alert-coral)" role="alert">
            <strong>{{ $connectionError }}</strong>
        </div>
    @endif
    <livewire:messages-workspace :active-conversation-id="$activeConversationId" />
</div>
@endsection
