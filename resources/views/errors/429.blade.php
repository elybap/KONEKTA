@extends('errors.layout')

@section('title', 'Too many requests')
@section('code', '429')
@section('heading', 'Slow down a little')
@section('message', 'Too many requests were sent in a short time. Please wait a moment, then try again.')

@section('actions')
    <a class="button" href="{{ url('/') }}">Back to home</a>
    <a class="button button-ghost" href="{{ url('/login') }}">Sign in</a>
@endsection
