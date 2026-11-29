<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'regex:/^(?:0|94|\+94)?(?:7[01245678]\d{7})$/',
            ],
            'code' => ['required', 'string', 'digits:6'],
            'purpose' => ['nullable', 'string', 'in:auth,registration,guest_bid'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.digits' => __('auth.invalid_otp_format'),
        ];
    }
}
