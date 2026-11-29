@extends('admin.auth.layout')

@section('title', 'Reset Password')
@section('heading', 'Create New Password')
@section('intro', 'Choose a strong password with uppercase, lowercase, number, and special character.')

@section('content')
    <form method="POST" action="{{ route('admin.password.reset.update') }}" class="admin-login-form" data-admin-auth-form>
        @csrf

        <label for="password">New password</label>
        <div class="admin-password-input">
            <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
            <button type="button" data-password-toggle="password" aria-label="Show or hide new password" aria-pressed="false">Show</button>
        </div>
        @error('password')
            <p class="admin-login-error">{{ $message }}</p>
        @enderror

        <label for="password_confirmation">Confirm new password</label>
        <div class="admin-password-input">
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button type="button" data-password-toggle="password_confirmation" aria-label="Show or hide password confirmation" aria-pressed="false">Show</button>
        </div>

        <p class="admin-password-help">At least 8 characters with uppercase, lowercase, number, and special character.</p>
        <button type="submit" class="admin-login-submit" data-submit-label="Updating password...">Update Password</button>
    </form>
@endsection
