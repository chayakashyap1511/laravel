@extends('layout.layout')

@section('content')
    <h2>Hello!</h2>
    <h3>Your Verification Code is: </h3>
    <h3>{{ $otp }}</h3>
    <h3>This code will expire in 10 minutes.</h3>
    <h3>If you did not request this code, please ignore this email.</h3>

    <h3>Regards</h3>
    <h3>{{ config('app.name') }}</h3>
@endsection
