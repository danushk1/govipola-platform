<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendOtpRequest extends FormRequest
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
            'purpose' => ['nullable', 'string', 'in:auth,registration,guest_bid'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('auth.invalid_phone'),
        ];
    }
}
