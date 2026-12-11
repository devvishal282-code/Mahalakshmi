<?php

use App\Mail\AdminPasswordResetOtpMail;
use App\Models\AdminPasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('mail.default', 'smtp');
});

function createAdminForPasswordTests(array $attributes = []): User
{
    $admin = User::factory()->create($attributes);
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

it('links the admin login page to the forgot password form', function () {
    $this->get(route('admin'))
        ->assertOk()
        ->assertSee(route('admin.password.forgot'))
        ->assertSee('Forgot Password?');

    $this->get(route('admin.password.forgot'))
        ->assertOk()
        ->assertSee('Send OTP')
        ->assertSee('name="email"', false);
});

it('sends a hashed six digit OTP to the submitted admin email', function () {
    Mail::fake();
    $admin = createAdminForPasswordTests();
    $sentOtp = null;

    $this->post(route('admin.password.email'), ['email' => $admin->email])
        ->assertRedirect(route('admin.password.otp'))
        ->assertSessionHas('admin_password_reset.id')
        ->assertSessionHas('status', 'A verification code has been sent to your email.');

    Mail::assertSent(AdminPasswordResetOtpMail::class, function (AdminPasswordResetOtpMail $mail) use (&$sentOtp, $admin): bool {
        $sentOtp = $mail->otp;

        return $mail->hasTo($admin->email);
    });

    expect($sentOtp)->toMatch('/^\d{6}$/');

    $passwordReset = AdminPasswordResetOtp::query()->where('user_id', $admin->id)->firstOrFail();

    expect($passwordReset->otp_hash)
        ->not->toBe($sentOtp)
        ->and(Hash::check($sentOtp, $passwordReset->otp_hash))->toBeTrue()
        ->and($passwordReset->expires_at->isFuture())->toBeTrue();
});

it('does not reveal whether the submitted email belongs to an admin', function () {
    Mail::fake();

    $this->post(route('admin.password.email'), ['email' => 'unknown@example.com'])
        ->assertRedirect(route('admin.password.otp'))
        ->assertSessionHas('admin_password_reset.pending', true)
        ->assertSessionHas('status', 'A verification code has been sent to your email.')
        ->assertSessionDoesntHaveErrors();

    $this->from(route('admin.password.otp'))
        ->post(route('admin.password.otp.resend'))
        ->assertRedirect(route('admin.password.otp'))
        ->assertSessionHasErrors('otp');

    $this->travel((int) config('auth.admin_password_reset.resend_cooldown_seconds'))->seconds();

    $this->from(route('admin.password.otp'))
        ->post(route('admin.password.otp.resend'))
        ->assertRedirect(route('admin.password.otp'))
        ->assertSessionHas('status', 'A new verification code has been sent.')
        ->assertSessionDoesntHaveErrors();

    Mail::assertNothingSent();
});

it('shows the submitted email on the OTP verification page', function () {
    Mail::fake();
    $admin = createAdminForPasswordTests();

    $this->post(route('admin.password.email'), ['email' => $admin->email])
        ->assertRedirect(route('admin.password.otp'));

    $this->get(route('admin.password.otp'))
        ->assertOk()
        ->assertSee($admin->email)
        ->assertSee('We sent a 6-digit code to');
});

it('verifies an OTP and resets the password with single use authorization', function () {
    Mail::fake();
    $admin = createAdminForPasswordTests(['password' => 'OldPassword1!']);
    $sentOtp = null;

    $this->post(route('admin.password.email'), ['email' => $admin->email]);
    Mail::assertSent(AdminPasswordResetOtpMail::class, function (AdminPasswordResetOtpMail $mail) use (&$sentOtp): bool {
        $sentOtp = $mail->otp;

        return true;
    });

    $this->post(route('admin.password.otp.verify'), ['otp' => $sentOtp])
        ->assertRedirect(route('admin.password.reset'))
        ->assertSessionHas('admin_password_reset.token');

    $this->get(route('admin.password.reset'))
        ->assertOk()
        ->assertSee('Create New Password');

    $this->post(route('admin.password.reset.update'), [
        'password' => 'NewPassword1!',
        'password_confirmation' => 'NewPassword1!',
    ])->assertRedirect(route('admin'));

    expect(Hash::check('NewPassword1!', $admin->refresh()->password))->toBeTrue();

    $passwordReset = AdminPasswordResetOtp::query()->where('user_id', $admin->id)->firstOrFail();

    expect($passwordReset->used_at)->not->toBeNull()
        ->and($passwordReset->reset_token_hash)->toBeNull();

    $this->post(route('admin.password.reset.update'), [
        'password' => 'AnotherPassword1!',
        'password_confirmation' => 'AnotherPassword1!',
    ])->assertForbidden();
});

it('rejects expired OTPs and locks a code after five incorrect attempts', function () {
    Mail::fake();
    $admin = createAdminForPasswordTests();

    $this->post(route('admin.password.email'), ['email' => $admin->email]);
    $this->travel(6)->minutes();

    $this->post(route('admin.password.otp.verify'), ['otp' => '000000'])
        ->assertSessionHasErrors('otp');

    expect(AdminPasswordResetOtp::query()->where('user_id', $admin->id)->firstOrFail()->used_at)->not->toBeNull();

    $this->travelBack();
    $passwordReset = AdminPasswordResetOtp::query()->where('user_id', $admin->id)->firstOrFail();
    $passwordReset->forceFill(['resend_available_at' => now()->subSecond()])->save();
    $this->post(route('admin.password.otp.resend'));

    foreach (range(1, 5) as $attempt) {
        $this->post(route('admin.password.otp.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
    }

    expect($passwordReset->refresh()->attempts)->toBe(5)
        ->and($passwordReset->used_at)->not->toBeNull();
});

it('lets an authenticated admin change password and stay signed in', function () {
    $admin = createAdminForPasswordTests(['password' => 'CurrentPassword1!']);

    $this->actingAs($admin)
        ->get(route('admin.password.change'))
        ->assertOk()
        ->assertSee('Change Password')
        ->assertSee('Current password');

    $this->actingAs($admin)
        ->put(route('admin.password.change.update'), [
            'current_password' => 'CurrentPassword1!',
            'password' => 'UpdatedPassword2@',
            'password_confirmation' => 'UpdatedPassword2@',
        ])
        ->assertRedirect(route('admin.password.change'))
        ->assertSessionHas('status');

    $this->assertAuthenticatedAs($admin);
    expect(Hash::check('UpdatedPassword2@', $admin->refresh()->password))->toBeTrue();
});

it('rejects an incorrect current password and current password reuse', function () {
    $admin = createAdminForPasswordTests(['password' => 'CurrentPassword1!']);

    $this->actingAs($admin)
        ->from(route('admin.password.change'))
        ->put(route('admin.password.change.update'), [
            'current_password' => 'IncorrectPassword1!',
            'password' => 'UpdatedPassword2@',
            'password_confirmation' => 'UpdatedPassword2@',
        ])
        ->assertRedirect(route('admin.password.change'))
        ->assertSessionHasErrors('current_password');

    $this->actingAs($admin)
        ->from(route('admin.password.change'))
        ->put(route('admin.password.change.update'), [
            'current_password' => 'CurrentPassword1!',
            'password' => 'CurrentPassword1!',
            'password_confirmation' => 'CurrentPassword1!',
        ])
        ->assertRedirect(route('admin.password.change'))
        ->assertSessionHasErrors('password');

    expect(Hash::check('CurrentPassword1!', $admin->refresh()->password))->toBeTrue();
});
