<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UploadBankSlipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && ! auth()->user()->is_banned;
    }

    public function rules(): array
    {
        return [
            'pack_id' => ['required', 'integer', 'exists:point_packs,id'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'slip_file' => [
                'required',
                'file',
                'max:5120', // Max 5 MB
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! ($value instanceof UploadedFile)) {
                        $fail('කරුණාකර වලංගු බැංකු තැන්පතු පත්‍රිකාවක් තෝරන්න.');
                        return;
                    }

                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['jpeg', 'jpg', 'png', 'webp', 'pdf'], true)) {
                        $fail('අනුමත කරන්නේ JPG, PNG, WebP හෝ PDF ගොනු පමණි.');
                        return;
                    }

                    $realPath = $value->getRealPath();
                    if (! $realPath || ! is_file($realPath)) {
                        $fail('ගොනුව කියවීමට නොහැකි විය. කරුණාකර නැවත උත්සාහ කරන්න.');
                        return;
                    }

                    if ($ext === 'pdf') {
                        $mime = $value->getMimeType();
                        $head = (string) file_get_contents($realPath, false, null, 0, 1024);
                        if (! in_array($mime, ['application/pdf', 'application/x-pdf'], true) && ! str_contains($head, '%PDF-')) {
                            $fail('අනුමත කරන්නේ JPG, PNG, WebP හෝ PDF ගොනු පමණි.');
                        }
                        return;
                    }

                    $imageInfo = @getimagesize($realPath);
                    $mime = $value->getMimeType();
                    $validImageMime = in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true);
                    if ($imageInfo === false && ! $validImageMime) {
                        $fail('අනුමත කරන්නේ JPG, PNG, WebP හෝ PDF ගොනු පමණි.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'slip_file.required' => 'කරුණාකර බැංකු තැන්පතු පත්‍රිකාව (Bank Slip) උඩුගත කරන්න.',
            'slip_file.max' => 'ගොනුවේ උපරිම ප්‍රමාණය 5 MB විය යුතුය.',
        ];
    }
}
