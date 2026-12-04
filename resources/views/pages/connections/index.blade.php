@extends('layouts.app')
@section('title', 'My Connections — KONEKTA')
@section('content')
<div class="container">
    <x-student-tabs />
    <livewire:connections-manager />
</div>
@endsection
