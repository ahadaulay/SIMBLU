<?php

namespace App\Http\Requests;

use App\Http\Controllers\AuthController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class LoginRequest extends FormRequest
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'captcha',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'captcha' => Str::upper(trim((string) $this->input('captcha'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('captcha')) {
                    return;
                }

                $expectedCode = $this->session()->pull(AuthController::CAPTCHA_CODE_SESSION_KEY);
                $expiresAt = $this->session()->pull(AuthController::CAPTCHA_EXPIRES_SESSION_KEY);

                if (
                    ! is_string($expectedCode)
                    || $expectedCode === ''
                    || ! is_numeric($expiresAt)
                    || now()->timestamp > (int) $expiresAt
                ) {
                    $validator->errors()->add('captcha', 'Kode captcha sudah kedaluwarsa. Muat ulang dan coba lagi.');

                    return;
                }

                if (! hash_equals($expectedCode, (string) $this->input('captcha'))) {
                    $validator->errors()->add('captcha', 'Kode captcha tidak sesuai.');
                }
            },
        ];
    }
}
