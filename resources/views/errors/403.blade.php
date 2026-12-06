@extends('errors.layout')

@section('title', 'Access denied')
@section('code', '403')
@section('heading', 'Access denied')
@section('message', 'You do not have permission to view this page. If you think this is a mistake, sign in with the right account or contact the KONEKTA team.')

@section('actions')
    <a class="button" href="{{ url('/') }}">Back to home</a>
    <a class="button button-ghost" href="{{ url('/login') }}">Sign in</a>
@endsection
