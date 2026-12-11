<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeAdminPasswordRequest;
use App\Http\Requests\ResetAdminPasswordRequest;
use App\Http\Requests\SendAdminPasswordResetOtpRequest;
use App\Http\Requests\VerifyAdminPasswordResetOtpRequest;
use App\Mail\AdminPasswordResetOtpMail;
use App\Models\AdminNotification;
use App\Models\AdminPasswordResetOtp;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class AdminLoginController extends Controller
{
    public function show(): View
    {
        if (Auth::check() && Auth::user()->is_admin) {
            $totalProducts = Product::query()->count();
            $liveProducts = Product::query()->visibleInStorefront()->count();

            return view('admin.index', [
                'dashboardMetrics' => [
                    'total_products' => $totalProducts,
                    'live_products' => $liveProducts,
                    'hidden_products' => max(0, $totalProducts - $liveProducts),
                    'categories' => Category::query()->count(),
                    'subcategories' => Subcategory::query()->count(),
                    'unread_notifications' => AdminNotification::query()->whereNull('read_at')->count(),
                ],
                'recentProducts' => Product::query()
                    ->with('category:id,name')
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'category_id', 'name', 'show_marketplace', 'created_at']),
                'categoryBreakdown' => Category::query()
                    ->withCount([
                        'products',
                        'products as live_products_count' => fn ($query) => $query->visibleInStorefront(),
                    ])
                    ->orderByDesc('products_count')
                    ->orderBy('name')
                    ->limit(5)
                    ->get(['id', 'name', 'status']),
            ]);
        }

        if (Auth::check()) {
            Auth::logout();
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['is_admin'] = true;

        if (! Auth::attempt($credentials)) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'These credentials do not match an admin account.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route('admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin');
    }

    private const SESSION_ID = 'admin_password_reset.id';

    private const SESSION_PENDING = 'admin_password_reset.pending';

    private const SESSION_EMAIL = 'admin_password_reset.email';

    private const SESSION_RESEND_AT = 'admin_password_reset.resend_at';

    private const SESSION_TOKEN = 'admin_password_reset.token';

    public function showForgot(Request $request): View|RedirectResponse
    {
        if ($request->user()?->is_admin) {
            return redirect()->route('admin');
        }

        return view('admin.auth.forgot-password');
    }

    public function sendOtp(SendAdminPasswordResetOtpRequest $request): RedirectResponse
    {
        $this->clearResetSession($request);

        $email = $request->validated('email');
        $admin = User::query()
            ->where('email', $email)
            ->where('is_admin', true)
            ->first();

        if ($admin === null) {
            $request->session()->put([
                self::SESSION_PENDING => true,
                self::SESSION_EMAIL => $email,
                self::SESSION_RESEND_AT => now()->addSeconds(
                    (int) config('auth.admin_password_reset.resend_cooldown_seconds')
                )->timestamp,
            ]);

            return redirect()
                ->route('admin.password.otp')
                ->with('status', 'A verification code has been sent to your email.');
        }

        [$passwordReset, $otp] = $this->issueOtp($admin);

        if ($otp !== null && ! $this->deliverOtp($passwordReset, $otp)) {
            $this->invalidateOtp($passwordReset);

            return back()
                ->withErrors(['email' => 'We could not send the OTP right now. Please try again.'])
                ->withInput();
        }

        $request->session()->put([
            self::SESSION_ID => $passwordReset->id,
            self::SESSION_PENDING => true,
            self::SESSION_EMAIL => $admin->email,
            self::SESSION_RESEND_AT => $passwordReset->resend_available_at->timestamp,
        ]);

        return redirect()
            ->route('admin.password.otp')
            ->with('status', 'A verification code has been sent to your email.');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get(self::SESSION_PENDING)) {
            return redirect()->route('admin.password.forgot');
        }

        $resendAt = (int) $request->session()->get(self::SESSION_RESEND_AT, 0);

        return view('admin.auth.verify-otp', [
            'email' => $request->session()->get(self::SESSION_EMAIL),
            'resendSeconds' => max(0, $resendAt - now()->timestamp),
        ]);
    }

    public function verifyOtp(VerifyAdminPasswordResetOtpRequest $request): RedirectResponse
    {
        $resetId = $request->session()->get(self::SESSION_ID);

        if (! is_numeric($resetId)) {
            return back()->withErrors(['otp' => 'The verification code is invalid or has expired.']);
        }

        $maxAttempts = (int) config('auth.admin_password_reset.max_attempts');
        $resetTokenExpireMinutes = (int) config('auth.admin_password_reset.reset_token_expire_minutes');
        $otp = $request->validated('otp');

        $result = DB::transaction(function () use ($resetId, $otp, $maxAttempts, $resetTokenExpireMinutes): array {
            $passwordReset = AdminPasswordResetOtp::query()
                ->lockForUpdate()
                ->find((int) $resetId);

            if ($passwordReset === null || $passwordReset->used_at !== null || $passwordReset->otp_hash === null) {
                return ['status' => 'invalid'];
            }

            if ($passwordReset->expires_at->isPast()) {
                $passwordReset->forceFill([
                    'otp_hash' => null,
                    'used_at' => now(),
                ])->save();

                return ['status' => 'expired'];
            }

            if ($passwordReset->attempts >= $maxAttempts) {
                return ['status' => 'attempts'];
            }

            if (! Hash::check($otp, $passwordReset->otp_hash)) {
                $attempts = $passwordReset->attempts + 1;
                $passwordReset->forceFill([
                    'attempts' => $attempts,
                    'used_at' => $attempts >= $maxAttempts ? now() : null,
                ])->save();

                return ['status' => $attempts >= $maxAttempts ? 'attempts' : 'invalid'];
            }

            $resetToken = Str::random(64);
            $passwordReset->forceFill([
                'otp_hash' => null,
                'verified_at' => now(),
                'reset_token_hash' => hash('sha256', $resetToken),
                'reset_token_expires_at' => now()->addMinutes($resetTokenExpireMinutes),
            ])->save();

            return [
                'status' => 'verified',
                'token' => $resetToken,
            ];
        });

        if ($result['status'] === 'expired') {
            return back()->withErrors(['otp' => 'The verification code has expired. Request a new code.']);
        }

        if ($result['status'] === 'attempts') {
            return back()->withErrors(['otp' => 'Too many incorrect attempts. Request a new code.']);
        }

        if ($result['status'] !== 'verified') {
            return back()->withErrors(['otp' => 'The verification code is incorrect.']);
        }

        $request->session()->put(self::SESSION_TOKEN, $result['token']);
        $request->session()->forget([self::SESSION_PENDING, self::SESSION_RESEND_AT]);

        return redirect()->route('admin.password.reset');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $resetId = $request->session()->get(self::SESSION_ID);
        $passwordReset = is_numeric($resetId)
            ? AdminPasswordResetOtp::query()->with('user')->find((int) $resetId)
            : null;

        if ($passwordReset === null || ! $passwordReset->user->is_admin) {
            $resendAt = (int) $request->session()->get(self::SESSION_RESEND_AT, 0);

            if ($resendAt > now()->timestamp) {
                $seconds = max(1, $resendAt - now()->timestamp);

                return back()->withErrors(['otp' => "Please wait {$seconds} seconds before requesting another code."]);
            }

            $request->session()->put(
                self::SESSION_RESEND_AT,
                now()->addSeconds((int) config('auth.admin_password_reset.resend_cooldown_seconds'))->timestamp,
            );

            return back()->with('status', 'A new verification code has been sent.');
        }

        if ($passwordReset->resend_available_at->isFuture()) {
            $seconds = max(1, (int) ceil(now()->diffInSeconds($passwordReset->resend_available_at)));
            $request->session()->put(self::SESSION_RESEND_AT, $passwordReset->resend_available_at->timestamp);

            return back()->withErrors(['otp' => "Please wait {$seconds} seconds before requesting another code."]);
        }

        [$passwordReset, $otp] = $this->issueOtp($passwordReset->user, ignoreCooldown: true);

        if ($otp === null || ! $this->deliverOtp($passwordReset, $otp)) {
            $this->invalidateOtp($passwordReset);

            return back()->withErrors(['otp' => 'We could not send a verification code right now. Please try again.']);
        }

        $request->session()->put([
            self::SESSION_PENDING => true,
            self::SESSION_EMAIL => $passwordReset->user->email,
            self::SESSION_RESEND_AT => $passwordReset->resend_available_at->timestamp,
        ]);

        return back()->with('status', 'A new verification code has been sent.');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        if (! $this->hasValidResetAuthorization($request)) {
            $this->clearResetSession($request);

            return redirect()
                ->route('admin.password.forgot')
                ->withErrors(['email' => 'Your password reset session has expired. Please start again.']);
        }

        return view('admin.auth.reset-password');
    }

    public function resetPassword(ResetAdminPasswordRequest $request): RedirectResponse
    {
        $resetId = (int) $request->session()->get(self::SESSION_ID);
        $resetToken = (string) $request->session()->get(self::SESSION_TOKEN);
        $password = $request->validated('password');

        $wasReset = DB::transaction(function () use ($resetId, $resetToken, $password): bool {
            $passwordReset = AdminPasswordResetOtp::query()
                ->with('user')
                ->lockForUpdate()
                ->find($resetId);

            if (! $this->passwordResetMatches($passwordReset, $resetToken)) {
                return false;
            }

            $passwordReset->user->forceFill(['password' => $password])->save();
            $passwordReset->forceFill([
                'reset_token_hash' => null,
                'reset_token_expires_at' => null,
                'used_at' => now(),
            ])->save();

            return true;
        });

        $this->clearResetSession($request);

        if (! $wasReset) {
            return redirect()
                ->route('admin.password.forgot')
                ->withErrors(['email' => 'Your password reset session has expired. Please start again.']);
        }

        return redirect()
            ->route('admin')
            ->with('status', 'Password reset successful. You can now sign in with your new password.');
    }

    /**
     * Issue an OTP for the supplied administrator.
     *
     * @return array{AdminPasswordResetOtp, string|null}
     */
    private function issueOtp(User $admin, bool $ignoreCooldown = false): array
    {
        return DB::transaction(function () use ($admin, $ignoreCooldown): array {
            $passwordReset = AdminPasswordResetOtp::query()
                ->where('user_id', $admin->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $ignoreCooldown
                && $passwordReset !== null
                && $passwordReset->used_at === null
                && $passwordReset->otp_hash !== null
                && $passwordReset->verified_at === null
                && $passwordReset->resend_available_at->isFuture()
            ) {
                return [$passwordReset, null];
            }

            $otp = (string) random_int(100000, 999999);
            $expiresInMinutes = (int) config('auth.admin_password_reset.otp_expire_minutes');
            $cooldownSeconds = (int) config('auth.admin_password_reset.resend_cooldown_seconds');
            $passwordReset ??= new AdminPasswordResetOtp(['user_id' => $admin->id]);
            $passwordReset->forceFill([
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes($expiresInMinutes),
                'resend_available_at' => now()->addSeconds($cooldownSeconds),
                'verified_at' => null,
                'reset_token_hash' => null,
                'reset_token_expires_at' => null,
                'used_at' => null,
            ])->save();

            return [$passwordReset, $otp];
        });
    }

    private function deliverOtp(AdminPasswordResetOtp $passwordReset, string $otp): bool
    {
        $passwordReset->loadMissing('user');

        try {
            Mail::to($passwordReset->user->email)->send(new AdminPasswordResetOtpMail(
                $otp,
                (int) config('auth.admin_password_reset.otp_expire_minutes'),
            ));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    private function invalidateOtp(AdminPasswordResetOtp $passwordReset): void
    {
        $passwordReset->forceFill([
            'otp_hash' => null,
            'used_at' => now(),
        ])->save();
    }

    private function hasValidResetAuthorization(Request $request): bool
    {
        $resetId = $request->session()->get(self::SESSION_ID);
        $resetToken = $request->session()->get(self::SESSION_TOKEN);

        if (! is_numeric($resetId) || ! is_string($resetToken)) {
            return false;
        }

        return $this->passwordResetMatches(
            AdminPasswordResetOtp::query()->find((int) $resetId),
            $resetToken,
        );
    }

    private function passwordResetMatches(?AdminPasswordResetOtp $passwordReset, string $resetToken): bool
    {
        return $passwordReset !== null
            && $passwordReset->verified_at !== null
            && $passwordReset->used_at === null
            && $passwordReset->reset_token_expires_at?->isFuture()
            && is_string($passwordReset->reset_token_hash)
            && hash_equals($passwordReset->reset_token_hash, hash('sha256', $resetToken));
    }

    private function clearResetSession(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_ID,
            self::SESSION_PENDING,
            self::SESSION_EMAIL,
            self::SESSION_RESEND_AT,
            self::SESSION_TOKEN,
        ]);
    }

    public function edit(): View
    {
        return view('admin.auth.change-password');
    }

    public function update(ChangeAdminPasswordRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $admin->forceFill([
            'password' => $request->validated('password'),
        ])->save();

        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $admin->getAuthPassword());

        return redirect()
            ->route('admin.password.change')
            ->with('status', 'Your password has been changed successfully.');
    }
}
