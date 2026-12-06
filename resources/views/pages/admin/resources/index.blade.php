@extends('layouts.app')
@section('title','Manage Resources - Admin')
@section('content')
<div class="container">
    @include('pages.admin.partials.tabs')
    <a class="lab" href="{{ route('admin.dashboard') }}">Back to admin dashboard</a>
    <h1>Resources</h1>
    <form class="filters" method="GET">
        <input name="search" value="{{ request('search') }}" placeholder="Search title">
        <input name="category" value="{{ request('category') }}" placeholder="Category">
        <button class="button" type="submit"><span class="button-label">Filter</span></button>
    </form>
    <div class="grid g3">
        @forelse($items as $item)
            <x-ticket-card tab="{{ $item->category }}" tone="ticket-lime">
                <h3>{{ $item->title }}</h3>
                <p><strong>Stored path:</strong><br><code style="overflow-wrap:anywhere">{{ $item->file_path }}</code></p>
                <p><strong>Size:</strong> {{ number_format(($item->file_size ?? 0) / 1024, 1) }} KB</p>
                <p class="status-pill {{ $item->on_disk ? 'resolved' : '' }}" @if(!$item->on_disk) style="background:#FFE3E0;color:#8A1C12" @endif>{{ $item->on_disk ? 'On disk' : 'Missing' }}</p>
                <p class="lab">Love {{ $item->loves_count }}</p>
                <p class="lab">{{ $item->user->name }}</p>
                <a class="button button-small" href="{{ route('resources.preview',$item) }}">Preview</a>
                <a class="button button-small button-soft" href="{{ route('resources.download',$item) }}">Download</a>
                <a class="button button-small button-soft" href="{{ route('admin.resources.edit',$item) }}">Edit</a>
                <form method="POST" action="{{ route('admin.resources.destroy',$item) }}" style="display:inline" onsubmit="return confirm('Delete this resource and its file?')">
                    @csrf @method('DELETE')
                    <button class="button button-small button-danger" type="submit"><span class="button-label">Delete</span></button>
                </form>
            </x-ticket-card>
        @empty
            <x-empty-state title="No resources found" style="grid-column:1/-1" />
        @endforelse
    </div>
    <div class="pagination">{{ $items->links() }}</div>
</div>
@endsection
