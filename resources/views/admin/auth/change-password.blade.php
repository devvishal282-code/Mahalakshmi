@extends('admin.adminLayout')

@section('title', 'Change Password | Mahalakshmi Admin')

@section('content')
    <section class="admin-password-page" aria-labelledby="change-password-title">
        <div class="admin-password-panel">
            <div class="admin-password-heading">
                <p class="eyebrow">ACCOUNT SECURITY</p>
                <h1 id="change-password-title">Change Password</h1>
                <p>Confirm your current password, then choose a new strong password.</p>
            </div>

            <form method="POST" action="{{ route('admin.password.change.update') }}" class="admin-login-form" data-dashboard-password-form>
                @csrf
                @method('PUT')

                <label for="current_password">Current password</label>
                <div class="admin-password-input">
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required autofocus>
                    <button type="button" data-password-toggle="current_password" aria-label="Show or hide current password" aria-pressed="false">Show</button>
                </div>
                @error('current_password')
                    <p class="admin-login-error">{{ $message }}</p>
                @enderror

                <label for="password">New password</label>
                <div class="admin-password-input">
                    <input id="password" name="password" type="password" autocomplete="new-password" required>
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

                <div class="admin-password-actions">
                    <a href="{{ route('admin') }}">Cancel</a>
                    <button type="submit" class="admin-login-submit" data-submit-label="Updating password...">Update Password</button>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const input = document.getElementById(toggle.dataset.passwordToggle);

                if (!input) {
                    return;
                }

                const shouldShow = input.type === 'password';
                input.type = shouldShow ? 'text' : 'password';
                toggle.textContent = shouldShow ? 'Hide' : 'Show';
                toggle.setAttribute('aria-pressed', String(shouldShow));
            });
        });

        document.querySelector('[data-dashboard-password-form]')?.addEventListener('submit', (event) => {
            const button = event.currentTarget.querySelector('button[type="submit"]');

            if (button?.disabled) {
                event.preventDefault();
                return;
            }

            if (button) {
                button.disabled = true;
                button.classList.add('is-loading');
                button.textContent = button.dataset.submitLabel;
            }
        });
    </script>
@endpush
