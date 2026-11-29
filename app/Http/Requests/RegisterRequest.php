<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'regex:/^(?:0|94|\+94)?(?:7[01245678]\d{7})$/',
            ],
            'nic' => [
                'required',
                'string',
                'regex:/^([0-9]{9}[xXvV]|[0-9]{12})$/',
            ],
            'district' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:100'],
            'role' => ['required', 'string', Rule::in([User::ROLE_FARMER, User::ROLE_BUYER])],
            'shop_name' => ['nullable', 'string', 'max:150', 'required_if:role,' . User::ROLE_FARMER],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms_consent' => ['required', 'accepted'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $normalizedPhone = User::normalizePhone($this->input('phone', ''));

            // 1. Phone uniqueness check
            if (User::where('phone', $normalizedPhone)->exists()) {
                $validator->errors()->add('phone', __('auth.phone_taken'));
            }

            // 2. NIC uniqueness check using HMAC blind index
            $nic = $this->input('nic', '');
            if ($nic) {
                $nicHash = User::generateNicHash($nic);
                if (User::where('nic_hash', $nicHash)->exists()) {
                    $validator->errors()->add('nic', __('auth.nic_taken'));
                }
            }

            // 3. Farmer shop slug reservation check
            if ($this->input('role') === User::ROLE_FARMER && $this->input('shop_name')) {
                $slug = Str::slug($this->input('shop_name'));
                if (User::isReservedShopSlug($slug)) {
                    $validator->errors()->add('shop_name', __('auth.shop_slug_reserved'));
                }
                if (User::where('shop_slug', $slug)->exists()) {
                    $validator->errors()->add('shop_name', __('auth.shop_slug_taken'));
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('auth.invalid_phone'),
            'nic.regex' => __('auth.invalid_nic'),
            'terms_consent.accepted' => __('auth.consent_required'),
            'shop_name.required_if' => __('auth.shop_name_required'),
        ];
    }
}
