<?php

namespace Database\Seeders;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $owners = User::where('role', User::ROLE_FARMER)->get();
        if ($owners->isEmpty()) {
            return;
        }

        $vehicleSeeds = [
            [
                'category_slug' => 'tractors',
                'crop_name' => 'Tractors',
                'title' => 'Massey Ferguson 240 4WD Farm Tractor',
                'district' => 'Anuradhapura',
                'city' => 'Kekirawa',
                'asking_price_rs' => 2850000.00,
                'is_negotiable' => true,
                'image' => 'images/vehicles/tractor-mf240.webp',
                'vehicle_specs' => [
                    'brand' => 'Massey Ferguson',
                    'model' => '240 4WD',
                    'year' => 2019,
                    'condition' => 'Reconditioned',
                    'horsepower' => '47 HP',
                    'drive' => '4WD',
                    'hours_or_mileage' => '1,420 hrs',
                    'implements' => 'Rotavator, trailer hook',
                    'documents' => 'CR book, revenue licence',
                ],
            ],
            [
                'category_slug' => 'lorries',
                'crop_name' => 'Lorries',
                'title' => 'Isuzu Elf 14.5ft Freezer Lorry',
                'district' => 'Kurunegala',
                'city' => 'Dambulla Rd',
                'asking_price_rs' => 4650000.00,
                'is_negotiable' => false,
                'image' => 'images/vehicles/lorry-isuzu.webp',
                'vehicle_specs' => [
                    'brand' => 'Isuzu',
                    'model' => 'Elf 14.5ft',
                    'year' => 2017,
                    'condition' => 'Registered used',
                    'horsepower' => '4,334 cc Diesel',
                    'drive' => 'Rear Wheel (2WD)',
                    'hours_or_mileage' => '88,000 km',
                    'implements' => 'Insulated Chiller Box',
                    'documents' => 'CR book, fitness, insurance',
                ],
            ],
            [
                'category_slug' => 'pickups',
                'crop_name' => 'Pickups',
                'title' => 'Mahindra Bolero Double Cab Pickup',
                'district' => 'Badulla',
                'city' => 'Welimada',
                'asking_price_rs' => 3150000.00,
                'is_negotiable' => true,
                'image' => 'images/vehicles/pickup-bolero.webp',
                'vehicle_specs' => [
                    'brand' => 'Mahindra',
                    'model' => 'Bolero Pickup',
                    'year' => 2020,
                    'condition' => 'First Owner',
                    'horsepower' => '2,523 cc Turbo Diesel',
                    'drive' => '4WD',
                    'hours_or_mileage' => '64,000 km',
                    'implements' => 'Reinforced Canopy Frame',
                    'documents' => 'CR book, revenue licence',
                ],
            ],
            [
                'category_slug' => 'three-wheelers',
                'crop_name' => 'Three-wheelers',
                'title' => 'Bajaj Maxima Cargo Three-wheeler',
                'district' => 'Matale',
                'city' => 'Matale Town',
                'asking_price_rs' => 1180000.00,
                'is_negotiable' => true,
                'image' => 'images/vehicles/threewheeler-bajaj.webp',
                'vehicle_specs' => [
                    'brand' => 'Bajaj',
                    'model' => 'Maxima Cargo',
                    'year' => 2021,
                    'condition' => 'Mint',
                    'horsepower' => '236 cc Petrol/CNG',
                    'drive' => 'Rear Wheel',
                    'hours_or_mileage' => '29,500 km',
                    'implements' => 'Heavy-duty Steel Deck',
                    'documents' => 'CR book, revenue licence',
                ],
            ],
        ];

        $seededVehicles = [];
        foreach ($vehicleSeeds as $i => $v) {
            $owner = $owners[$i % $owners->count()];
            $vehicleListing = Listing::updateOrCreate(
                [
                    'vertical' => 'vehicles',
                    'title' => $v['title'],
                ],
                [
                    'farmer_id' => $owner->id,
                    'category_slug' => $v['category_slug'],
                    'crop_name' => $v['crop_name'],
                    'district' => $v['district'],
                    'city' => $v['city'],
                    'selling_mode' => 'full_only',
                    'total_quantity_kg' => 1,
                    'available_quantity_kg' => 1,
                    'min_order_kg' => 1,
                    'quality_grade' => 'A',
                    'base_price_per_kg' => $v['asking_price_rs'],
                    'asking_price_rs' => $v['asking_price_rs'],
                    'is_negotiable' => $v['is_negotiable'],
                    'vehicle_specs' => $v['vehicle_specs'],
                    'description' => 'Well-maintained agricultural vehicle available for direct inspection and semi-blind offers.',
                    'status' => 'open',
                    'ends_at' => now()->addDays(14),
                    'rank_at' => now()->subMinutes($i * 15),
                ]
            );

            ListingImage::updateOrCreate(
                ['listing_id' => $vehicleListing->id, 'sort' => 0],
                ['path' => $v['image']]
            );

            $seededVehicles[] = $vehicleListing;
        }

        // Seed realistic active bids on first vehicle if none exist yet
        $buyers = User::where('role', User::ROLE_BUYER)->take(2)->get();
        if (! empty($seededVehicles[0]) && $buyers->isNotEmpty()) {
            $tractor = $seededVehicles[0];
            $amounts = [2690000.00, 2550000.00];
            foreach ($buyers as $idx => $buyer) {
                Bid::firstOrCreate(
                    ['idempotency_key' => 'seed_vehicle_bid_' . $tractor->id . '_' . $idx],
                    [
                        'listing_id' => $tractor->id,
                        'buyer_id' => $buyer->id,
                        'bid_amount_per_kg' => $amounts[$idx] ?? 2500000.00,
                        'requested_quantity_kg' => 1,
                        'status' => Bid::STATUS_ACTIVE,
                    ]
                );
            }
            $tractor->update([
                'bids_count' => Bid::where('listing_id', $tractor->id)->where('status', Bid::STATUS_ACTIVE)->count(),
            ]);
        }

        // Upgrade any legacy seeded SVG crop paths to real WebP harvest photographs
        ListingImage::where('path', 'like', '%.svg')->get()->each(function (ListingImage $img) {
            $updated = str_replace(
                ['tomato.svg', 'carrot.svg', 'onion.svg', 'chilli.svg', 'cabbage.svg', 'leeks.svg', 'potato.svg', 'brinjal.svg', 'pumpkin.svg', 'harvest-default.svg'],
                ['tomato.webp', 'carrot.webp', 'onion.webp', 'chilli.webp', 'cabbage.webp', 'cabbage.webp', 'harvest-default.webp', 'harvest-default.webp', 'harvest-default.webp', 'harvest-default.webp'],
                $img->path
            );
            if ($updated !== $img->path) {
                $img->update(['path' => $updated]);
            }
        });
    }
}
