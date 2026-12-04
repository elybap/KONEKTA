@extends('layouts.app')
@section('title','Dashboard — KONEKTA')
@section('content')
<div class="container">
    <x-student-tabs />
    <livewire:student-dashboard />
</div>
<dialog id="requestModal" class="dialog">
    <div class="card">
        <button type="button" class="icon-button" style="float:right" onclick="this.closest('dialog').close()" aria-label="Close"><span class="material-symbols-outlined">close</span></button>
        <h2>New help request</h2>
        <form method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data">
            @csrf
            <label>Title</label>
            <input name="title" required>
            <label>Subject</label>
            <select name="subject" required>
                @foreach(['Math','Science','Programming','English','History','Other'] as $s)
                    <option>{{ $s }}</option>
                @endforeach
            </select>
            <label>Description</label>
            <textarea name="description" required minlength="10"></textarea>
            <label>Attachment</label>
            <input type="file" name="attachment">
            <button class="button" type="submit" style="margin-top:16px"><span class="button-label">Submit request</span></button>
        </form>
    </div>
</dialog>
<dialog id="resourceModal" class="dialog">
    <div class="card">
        <button type="button" class="icon-button" style="float:right" onclick="this.closest('dialog').close()" aria-label="Close"><span class="material-symbols-outlined">close</span></button>
        <h2>Upload resource</h2>
        <form method="POST" action="{{ route('resources.store') }}" enctype="multipart/form-data">
            @csrf
            <label>Title</label>
            <input name="title" required>
            <label>Description</label>
            <textarea name="description" minlength="20" maxlength="1000" required></textarea>
            <label>Category</label>
            <select name="category">
                @foreach(['Notes','Reviewers','Presentations','Study Guides','Practice Activities','Other Materials'] as $c)
                    <option>{{ $c }}</option>
                @endforeach
            </select>
            <label>File</label>
            <input type="file" name="file" required>
            <button class="button" type="submit" style="margin-top:16px"><span class="button-label">Upload resource</span></button>
        </form>
    </div>
</dialog>
@endsection
