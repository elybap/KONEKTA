@extends('errors.layout')

@section('title', 'Page not found')
@section('code', '404')
@section('heading', 'Page not found')
@section('message', 'The page you are looking for does not exist or has moved. Check the address, or head back to the community.')

@section('actions')
    <a class="button" href="{{ url('/') }}">Back to home</a>
    <a class="button button-ghost" href="{{ url('/requests') }}">Browse help requests</a>
@endsection
