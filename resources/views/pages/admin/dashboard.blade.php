@extends('layouts.app')
@section('title','Admin Dashboard — KONEKTA')
@section('content')
<div class="container">
    <span class="eyebrow">Administration</span><h1>Admin dashboard</h1>
    <nav class="chips" aria-label="Admin sections" style="margin-bottom:24px"><a class="chip is-active" href="{{ route('admin.dashboard') }}">Overview</a><a class="chip" href="{{ route('admin.users.index') }}">Users</a><a class="chip" href="{{ route('admin.help-requests.index') }}">Requests</a><a class="chip" href="{{ route('admin.responses.index') }}">Responses</a><a class="chip" href="{{ route('admin.resources.index') }}">Resources</a><a class="chip" href="{{ route('admin.appreciations.index') }}">Appreciations</a><a class="chip" href="{{ route('admin.feedback.index') }}">Feedback</a></nav>
    <div class="grid g4">
        <div class="stat-card"><span class="eyebrow">Users</span><div class="stat-number">{{ $counts['users'] }}</div></div><div class="stat-card"><span class="eyebrow">Requests</span><div class="stat-number">{{ $counts['requests'] }}</div></div><div class="stat-card"><span class="eyebrow">Responses</span><div class="stat-number">{{ $counts['responses'] }}</div></div><div class="stat-card"><span class="eyebrow">Resources</span><div class="stat-number">{{ $counts['resources'] }}</div></div>
        <div class="stat-card"><span class="eyebrow">Open</span><div class="stat-number">{{ $counts['open'] }}</div></div><div class="stat-card"><span class="eyebrow">In progress</span><div class="stat-number">{{ $counts['in_progress'] }}</div></div><div class="stat-card"><span class="eyebrow">Resolved</span><div class="stat-number">{{ $counts['resolved'] }}</div></div><div class="stat-card"><span class="eyebrow">Feedback</span><div class="stat-number">{{ $counts['feedback'] }}</div></div>
    </div>
    <div class="grid g2" style="margin-top:28px"><section><h2>Recent requests</h2><div class="grid g2">@forelse($recentRequests as $request)<x-ticket-card tab="{{ $request->subject }}"><h3><a href="{{ route('admin.help-requests.edit',$request) }}">{{ $request->title }}</a></h3><x-status-pill :status="$request->status" /></x-ticket-card>@empty<x-empty-state title="No recent requests" /></x-empty-state>@endforelse</div></section><section><h2>Audit activity</h2><div class="card">@forelse($activity as $log)<p><b>{{ $log->action }}</b><br><span class="lab">{{ $log->admin->name ?? 'Admin' }} · {{ $log->created_at?->diffForHumans() }}</span></p>@empty<p>No audit activity yet.</p>@endforelse</div></section></div>
</div>
@endsection
