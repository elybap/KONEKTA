@extends('layouts.app')
@section('title','File unavailable — KONEKTA')
@section('content')
<div class="container">
    <div class="empty-state" style="min-height:360px">
        <div>
            <span class="material-symbols-outlined" style="font-size:48px;color:var(--alert-coral)" aria-hidden="true">folder_off</span>
            <span class="eyebrow" style="display:block;margin-top:12px">File unavailable</span>
            <h1 style="font-size:clamp(1.8rem,5vw,3rem)">{{ $title }}</h1>
            <p>This file is missing from storage. It may have been removed or is temporarily unavailable.</p>
            <a class="button button-soft" href="{{ $backUrl }}">Back</a>
        </div>
    </div>
</div>
@endsection
