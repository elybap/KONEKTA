@extends('layouts.app')
@section('title','Edit Response — Admin')
@section('content')
<div class="container">@include('pages.admin.partials.tabs')<div class="card form-card"><a class="lab" href="{{ route('admin.responses.index') }}">← Responses</a><h1>Edit response</h1><form method="POST" action="{{ route('admin.responses.update',$response) }}">@csrf @method('PUT')<label>Response</label><textarea name="response" required>{{ old('response',$response->response) }}</textarea>@error('response')<div class="error">{{ $message }}</div>@enderror<button class="button" type="submit"><span class="button-label">Save response</span></button></form></div></div>
@endsection
