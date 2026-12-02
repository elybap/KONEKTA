@extends('layouts.app')
@section('title',$title.' — Preview')
@section('content')
<div class="container preview-page">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap"><div><span class="eyebrow">File preview</span><h1 style="font-size:clamp(1.8rem,4vw,3rem)">{{ $title }}</h1></div><div style="display:flex;gap:8px;flex-wrap:wrap"><a class="button button-soft" href="@if(request()->routeIs('requests.*')){{ route('requests.show',$resource) }}@else{{ route('resources.index') }}@endif">Back</a><a class="button" href="{{ route($downloadRoute,$resource) }}">Download</a></div></div>
    @if($kind==='pdf')
        <iframe class="file-preview" src="{{ $previewUrl }}" title="PDF preview"></iframe>
    @elseif($kind==='image')
        <div class="file-preview file-preview-image"><img src="{{ $previewUrl }}" alt="Preview of {{ $title }}"></div>
    @elseif($kind==='text')
        <pre class="file-preview file-preview-text">{{ $content }}</pre>
    @else
        <x-empty-state title="Preview not available for this file type" message="This file type cannot be previewed safely in the browser. Use Download to open it." />
    @endif
</div>
@endsection
