@extends('errors.layout')

@section('title', 'Session expired')
@section('code', '419')
@section('heading', 'Your session expired')
@section('message', 'For your security, this page expired after a period of inactivity. Go back, refresh the page, and submit the form again.')

@section('actions')
    <a class="button" href="{{ url('/login') }}">Sign in again</a>
    <a class="button button-ghost" href="{{ url('/') }}">Back to home</a>
@endsection
