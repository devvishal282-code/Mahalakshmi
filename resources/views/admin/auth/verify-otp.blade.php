@extends('admin.auth.layout')

@section('title', 'Verify OTP')
@section('heading', 'Verify Code')
@section('intro')
    We sent a 6-digit code to <strong>{{ $email }}</strong>. The code expires in 5 minutes.
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.password.otp.verify') }}" class="admin-login-form" data-admin-auth-form>
        @csrf

        <label for="otp">Verification code</label>
        <input id="otp" class="admin-otp-input" name="otp" type="text" value="{{ old('otp') }}" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
        @error('otp')
            <p class="admin-login-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="admin-login-submit" data-submit-label="Verifying...">Verify OTP</button>
    </form>

    <form method="POST" action="{{ route('admin.password.otp.resend') }}" class="admin-resend-form" data-admin-auth-form>
        @csrf
        <button type="submit" class="admin-auth-text-button" data-resend-button data-seconds="{{ $resendSeconds }}" data-submit-label="Sending..." @disabled($resendSeconds > 0)>
            {{ $resendSeconds > 0 ? "Resend OTP in {$resendSeconds}s" : 'Resend OTP' }}
        </button>
    </form>

    <a class="admin-auth-back-link" href="{{ route('admin.password.forgot') }}">Use a different email</a>
@endsection

@push('scripts')
    <script>
        const resendButton = document.querySelector('[data-resend-button]');
        let resendSeconds = Number(resendButton?.dataset.seconds || 0);

        if (resendButton && resendSeconds > 0) {
            const countdown = window.setInterval(() => {
                resendSeconds -= 1;
                resendButton.textContent = resendSeconds > 0 ? `Resend OTP in ${resendSeconds}s` : 'Resend OTP';
                resendButton.disabled = resendSeconds > 0;

                if (resendSeconds <= 0) {
                    window.clearInterval(countdown);
                }
            }, 1000);
        }
    </script>
@endpush
