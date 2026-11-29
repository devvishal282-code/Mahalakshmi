<?php

namespace App\Http\Requests;

use App\Models\AdminPasswordResetOtp;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetAdminPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $resetId = $this->session()->get('admin_password_reset.id');
        $resetToken = $this->session()->get('admin_password_reset.token');

        if (! is_numeric($resetId) || ! is_string($resetToken)) {
            return false;
        }

        $passwordReset = AdminPasswordResetOtp::query()->find((int) $resetId);

        return $passwordReset !== null
            && $passwordReset->verified_at !== null
            && $passwordReset->used_at === null
            && $passwordReset->reset_token_expires_at?->isFuture()
            && is_string($passwordReset->reset_token_hash)
            && hash_equals($passwordReset->reset_token_hash, hash('sha256', $resetToken));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ];
    }
}
