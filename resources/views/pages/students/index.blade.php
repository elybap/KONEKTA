@extends('layouts.app')
@section('title', 'Discover Students — KONEKTA')
@section('content')
<div class="container">
    <x-student-tabs />
    <span class="eyebrow">Student community</span>
    <h1>Discover Students</h1>
    <p style="margin-top:0;color:var(--muted)">Find fellow students across school levels and connect to learn together.</p>
    <livewire:discover-students />
</div>
@endsection
