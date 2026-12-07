<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFarmer() && ! $this->user()->is_banned;
    }

    public function rules(): array
    {
        $isVehicle = $this->input('vertical', 'produce') === 'vehicles';

        $common = [
            'vertical' => ['nullable', Rule::in(['produce', 'vehicles'])],
            'category_slug' => ['nullable', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2500'],
            'ends_at' => ['nullable', 'date', 'after:now'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => [
                'file',
                'mimes:jpeg,jpg,png,webp',
                'max:2048', // Max 2 MB per image (Section 4.5)
            ],
        ];

        if ($isVehicle) {
            $allowedVehicleSlugs = \App\Models\Category::where('vertical', 'vehicles')
                ->whereNotNull('parent_slug')
                ->where('is_active', true)
                ->pluck('slug')
                ->all();

            if (empty($allowedVehicleSlugs)) {
                $allowedVehicleSlugs = [
                    'tractors', 'two-wheel-tractors', 'lorries', 'pickups', 'three-wheelers',
                    'harvesters', 'trailers', 'vans', 'cars', 'motorbikes', 'suvs-jeeps', 'buses', 'other-vehicles',
                ];
            }

            return $common + [
                'category_slug' => ['required', Rule::in($allowedVehicleSlugs)],
                'title' => ['required', 'string', 'min:3', 'max:150'],
                'asking_price_rs' => ['required', 'numeric', 'min:1000', 'max:99999999'],
                'is_negotiable' => ['nullable', 'boolean'],
                'vehicle_specs' => ['nullable', 'array'],
                'vehicle_specs.brand' => ['nullable', 'string', 'max:60'],
                'vehicle_specs.model' => ['nullable', 'string', 'max:60'],
                'vehicle_specs.year' => ['required', 'integer', 'min:1960', 'max:' . (date('Y') + 1)],
                'vehicle_specs.condition' => ['required', 'string', 'max:60'],
                'vehicle_specs.horsepower' => ['nullable', 'string', 'max:60'],
                'vehicle_specs.drive' => ['nullable', 'string', 'max:60'],
                'vehicle_specs.hours_or_mileage' => ['nullable', 'string', 'max:60'],
                'vehicle_specs.implements' => ['nullable', 'string', 'max:120'],
                'vehicle_specs.documents' => ['nullable', 'string', 'max:120'],
            ];
        }

        return $common + [
            'crop_name' => ['required', 'string', 'max:100'],
            'selling_mode' => ['required', Rule::in(['full_only', 'partial_allowed'])],
            'total_quantity_kg' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'min_order_kg' => [
                'nullable',
                'numeric',
                'min:0.5',
                'lte:total_quantity_kg',
            ],
            'quality_grade' => ['required', Rule::in(['A', 'B', 'C'])],
            'harvest_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'crop_name.required' => 'අස්වනු භෝගයේ නම ඇතුළත් කිරීම අනිවාර්යයි.',
            'title.required' => 'Vehicle title is required.',
            'asking_price_rs.required' => 'Please enter an asking price in Rs.',
            'district.required' => 'දිස්ත්‍රික්කය තෝරන්න.',
            'total_quantity_kg.min' => 'අස්වැන්න අවම වශයෙන් කිලෝග්‍රෑම් 1 ක් විය යුතුය.',
            'min_order_kg.lte' => 'අවම ඇණවුම් ප්‍රමාණය සම්පූර්ණ තොග ප්‍රමාණය නොඉක්මවිය යුතුය.',
            'images.max' => 'උඩුගත කළ හැක්කේ උපරිම ඡායාරූප 5 ක් පමණි.',
            'images.*.mimes' => 'අනුමත කරන්නේ JPEG, PNG හෝ WebP ඡායාරූප පමණි.',
            'images.*.max' => 'එක් ඡායාරූපයක උපරිම ප්‍රමාණය 2 MB විය යුතුය.',
        ];
    }
}
