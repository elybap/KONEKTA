@extends('errors.layout')

@section('title', 'Something went wrong')
@section('code', '500')
@section('heading', 'Something went wrong on our side')
@section('message', 'We hit an unexpected problem while loading this page. Your data is safe. Please try again in a moment, and let the KONEKTA team know if it keeps happening.')

@section('actions')
    <a class="button" href="{{ url('/') }}">Back to home</a>
    <a class="button button-ghost" href="{{ url('/contact') }}">Contact support</a>
@endsection
