@extends('admin.auth.layout')

@section('title', 'Forgot Password')
@section('heading', 'Forgot Password')
@section('intro', 'Enter your administrator email address and we will send a secure verification code.')

@section('content')
    <form method="POST" action="{{ route('admin.password.email') }}" class="admin-login-form" data-admin-auth-form>
        @csrf

        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        @error('email')
            <p class="admin-login-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="admin-login-submit" data-submit-label="Sending code...">Send OTP</button>
        <a class="admin-auth-back-link" href="{{ route('admin') }}">Back to Admin Login</a>
    </form>
@endsection
