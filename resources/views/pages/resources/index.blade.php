@extends('layouts.app')
@section('title','Resource Library — KONEKTA')
@php
    $maxResourceMB = config('uploads.resource_max_kb') / 1024;
    $maxAvatarMB = config('uploads.avatar_max_kb') / 1024;
@endphp
@push('scripts')
    <script>window.KONEKTA_CONFIG = {resourceMaxKB: {{ config('uploads.resource_max_kb') }}, avatarMaxKB: {{ config('uploads.avatar_max_kb') }}};</script>
@endpush
@section('content')
<section class="hero-section gradient-green" style="background-image:linear-gradient(rgba(255,255,255,.24),rgba(255,255,255,.24)),url('{{ asset('images/brand/gradient-green-glow.webp') }}');background-size:cover;background-position:center">
    <div class="hero-inner" style="min-height:320px;padding-top:48px;padding-bottom:48px">
        <div>
            <span class="eyebrow">Resource library</span>
            <h1>Share what<br>you know.</h1>
            <p>Discover useful notes and study materials shared by students across every school level.</p>
        </div>
        <div class="hero-card">
            <span class="eyebrow">Upload a resource</span>
            <h3>PDF · DOC · PPT · XLS · TXT · PNG · JPG</h3>
            <p>Maximum file size: {{ $maxResourceMB }} MB.</p>
            @auth
                <button class="button button-accent" type="button" onclick="const d=document.getElementById('resourceModal');d.showModal();d.classList.add('dialog-open')">Upload resource</button>
            @else
                <a class="button button-accent" href="{{ route('login') }}">Login to upload</a>
            @endauth
        </div>
    </div>
</section>
<div class="container">
    <livewire:resource-library-browser />
</div>
@auth
<dialog id="resourceModal" class="dialog">
    <div class="card">
        <button type="button" class="icon-button" style="float:right" onclick="this.closest('dialog').close()" aria-label="Close">
            <span class="material-symbols-outlined">close</span>
        </button>
        <span class="eyebrow">Share a resource</span>
        <h2>Upload</h2>
        <form method="POST" action="{{ route('resources.store') }}" enctype="multipart/form-data">
            @csrf
            <label>Title</label>
            <input name="title" value="{{ old('title') }}" required>
            @error('title')<div class="error">{{ $message }}</div>@enderror
            <label>Description</label>
            <textarea name="description" minlength="20" maxlength="1000" required data-description-counter="resource-upload-description">{{ old('description') }}</textarea>
            <small class="lab"><span id="resource-upload-description-count">0</span>/1000 · Say what's inside: topics, number of slides or pages, and who it's for.</small>
            @error('description')<div class="error">{{ $message }}</div>@enderror
            <label>Category</label>
            <select name="category">
                @foreach(['Notes','Reviewers','Presentations','Study Guides','Practice Activities','Other Materials'] as $c)
                    <option>{{ $c }}</option>
                @endforeach
            </select>
            <label>File · PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, TXT, PNG or JPG · Max {{ $maxResourceMB }} MB</label>
            <input type="file" name="file" required id="resource-file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.png,.jpg,.jpeg">
            @error('file')<div class="error">{{ $message }}</div>@enderror
            <small id="file-hint" class="lab"></small>
            <button class="button" type="submit" style="margin-top:16px"><span class="button-label">Upload resource</span></button>
        </form>
    </div>
</dialog>
@endauth
@endsection
