@extends('emails.layout')

@section('title', 'Reset your KONEKTA password')

@section('content')
    <h1 style="font-size:25px;line-height:1.25;text-align:center;margin:0 0 18px">Reset your password, {{ $name }}</h1>
    <p>We received a request to reset your KONEKTA password. Use the button below to choose a new one.</p>
    <p style="text-align:center;margin:28px 0"><a href="{{ $url }}" style="display:inline-block;padding:15px 26px;border-radius:999px;background:#1f5fe0;color:#fff;text-decoration:none;font-weight:700">Reset my password</a></p>
    <p style="font-size:13px;color:#425271">If the button does not work, copy this link into your browser:<br><a href="{{ $url }}" style="color:#1f5fe0;overflow-wrap:anywhere">{{ $url }}</a></p>
    <p style="font-size:13px;color:#425271">This link expires in {{ $expiresMinutes }} minutes. If you did not request a password reset, you can ignore this email.</p>
@endsection
