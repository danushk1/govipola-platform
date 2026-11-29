<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlaceBidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $digits = preg_replace('/\D+/', '', (string) $this->input('phone')) ?? '';
            if (str_starts_with($digits, '94') && strlen($digits) === 11) {
                $digits = '0'.substr($digits, 2);
            }
            $this->merge(['phone' => $digits]);
        }

        if ($this->filled('nic')) {
            $this->merge(['nic' => strtoupper(trim((string) $this->input('nic')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $guestRules = [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^(?:0|94|\+94)?(?:7[01245678]\d{7})$/'],
            'nic' => ['required', 'regex:/^([0-9]{9}[xXvV]|[0-9]{12})$/'],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'website' => ['prohibited'], // honeypot
            'company_url' => ['nullable', 'max:0'], // honeypot alternate
        ];

        $listing = $this->route('listing');
        $maxBid = ($listing instanceof \App\Models\Listing && $listing->isVehicle()) ? 99999999 : 100000;

        $bidRules = [
            'bid_amount_per_kg' => ['required', 'numeric', 'gt:0', 'max:' . $maxBid],
            'requested_quantity_kg' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'confirm_high_price' => ['nullable'],
        ];

        if ($this->user()) {
            return $bidRules + [
                'website' => ['prohibited'],
                'company_url' => ['nullable', 'max:0'],
            ];
        }

        return $guestRules + $bidRules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Sri Lankan mobile number (e.g. 0771234567).',
            'nic.regex' => 'Enter a valid Sri Lankan NIC (old 9+V/X or new 12-digit).',
            'bid_amount_per_kg.gt' => 'Bid price must be greater than zero.',
            'website.prohibited' => 'Bot submission detected.',
            'company_url.max' => 'Bot submission detected.',
        ];
    }
}
