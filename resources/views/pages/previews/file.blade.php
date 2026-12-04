@extends('layouts.app')
@section('title', $title.' — Preview')
@section('content')
<div class="container preview-page">
    <div class="preview-header">
        <div>
            <span class="eyebrow">File preview</span>
            <h1>{{ $title }}</h1>
            @if(isset($resource->category))
                <span class="chip is-active">{{ $resource->category }}</span>
            @endif
        </div>
        <div class="preview-actions">
            @if(request()->routeIs('requests.*'))
                <a class="button button-soft" href="{{ route('requests.show',$resource) }}">Back</a>
            @else
                <a class="button button-soft" href="{{ route('resources.index') }}">Back</a>
            @endif
            <a class="button" href="{{ route($downloadRoute,$resource) }}">Download</a>@if(isset($resource->loves_count) && request()->routeIs('resources.*'))<x-heart-button type="resource" :id="$resource->id" :owner-id="$resource->user_id" :count="$resource->loves_count" :loved="$resource->loved_by_user ?? false" :disabled="auth()->check() && auth()->id() === $resource->user_id" />@endif
        </div>
    </div>

    @if(isset($resource->user) && isset($resource->original_file_name))
        <section class="card preview-details" aria-label="File details">
            <div><span class="lab">Uploaded by</span><p><a href="{{ route('profile.show',$resource->user) }}">{{ $resource->user->name }}</a></p></div>
            <div><span class="lab">Uploaded</span><p>{{ $resource->created_at->format('M j, Y') }}</p></div>
            <div><span class="lab">File type</span><p>{{ strtoupper(pathinfo($resource->original_file_name,PATHINFO_EXTENSION)) }}</p></div>
            <div><span class="lab">Size</span><p>{{ number_format($resource->file_size/1024,1) }} KB</p></div>
            <div class="preview-description">
                <span class="lab">Description</span>
                <p style="white-space:pre-line">{{ filled($resource->description) ? $resource->description : 'No description yet' }}</p>
                @auth
                    @if(auth()->id() === $resource->user_id || auth()->user()->isAdmin())
                        @if(auth()->user()->isAdmin())
                            <a class="lab" href="{{ route('admin.resources.edit',$resource) }}">Add or edit description</a>
                        @else
                            <a class="lab" href="{{ route('resources.index') }}">Add or edit description</a>
                        @endif
                    @endif
                @endauth
            </div>
        </section>
    @endif

    @if($kind === 'pdf')
        <iframe class="file-preview" src="{{ $previewUrl }}" title="PDF preview"></iframe>
    @elseif($kind === 'image')
        <div class="file-preview file-preview-image"><img src="{{ $previewUrl }}" alt="Preview of {{ $title }}"></div>
    @elseif($kind === 'text')
        <pre class="file-preview file-preview-text">{{ $content }}</pre>
    @else
        <x-empty-state title="Preview not available for this file type" message="This file type cannot be previewed safely in the browser. Use Download to open it." />
    @endif
</div>
@endsection
