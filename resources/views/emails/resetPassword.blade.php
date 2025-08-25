@extends('layout.layout')

@section('content')
    <h2>Hello!</h2>
    <h3>You are receiving this email because we received a password reset request for your account.</h3>
    <a href="{{ $url }}" class="btn">Reset Password</a>
    <h3>This password reset link will expire in 60 minutes.</h3>
    <h3>If you did not request a password reset, no further action is required.</h3>
    <h3>Regards,<br>{{ config('app.name') }}</h3>
    
    <hr />
    <p>
        If you're having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:
        <a href="{{ $url }}">{{ $url }}</a>
    </p>
@endsection
