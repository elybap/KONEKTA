@extends('emails.layout')

@section('title', 'Verify your KONEKTA account')

@section('content')
    <h1 style="font-size:25px;line-height:1.25;text-align:center;margin:0 0 18px">Welcome to KONEKTA, {{ $name }}!</h1>
    <p>Thanks for joining our student community. Please verify your email address to finish setting up your account.</p>
    <p style="text-align:center;margin:28px 0"><a href="{{ $url }}" style="display:inline-block;padding:15px 26px;border-radius:999px;background:#f5f23a;color:#0a1f55;text-decoration:none;font-weight:700">VERIFY MY EMAIL</a></p>
    <p style="font-size:13px;color:#425271">If the button does not work, copy this link into your browser:<br><a href="{{ $url }}" style="color:#1f5fe0;overflow-wrap:anywhere">{{ $url }}</a></p>
    <p style="font-size:13px;color:#425271">This link expires in {{ $expiresMinutes }} minutes. If you did not create a KONEKTA account, you can ignore this email.</p>
@endsection
