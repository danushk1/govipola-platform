<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchasePointsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && ! auth()->user()->is_banned;
    }

    public function rules(): array
    {
        return [
            'pack_id' => ['required', 'integer', 'exists:point_packs,id'],
            'gateway' => ['required', 'string', 'in:payhere,bank_slip'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }
}
