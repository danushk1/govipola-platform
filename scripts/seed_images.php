<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Listing;
use App\Models\ListingImage;

$count = 0;
foreach (Listing::with('images')->get() as $l) {
    if ($l->images->isEmpty()) {
        $cropName = $l->crop_name ?? '';
        $svg = match(true) {
            str_contains($cropName, 'තක්කාලි') || str_contains($cropName, 'Tomato') => 'images/crops/tomato.svg',
            str_contains($cropName, 'කැරට්') || str_contains($cropName, 'Carrot') => 'images/crops/carrot.svg',
            str_contains($cropName, 'ගෝවා') || str_contains($cropName, 'Cabbage') => 'images/crops/cabbage.svg',
            str_contains($cropName, 'ලීක්ස්') || str_contains($cropName, 'Leeks') => 'images/crops/leeks.svg',
            str_contains($cropName, 'අල') || str_contains($cropName, 'Potato') => 'images/crops/potato.svg',
            str_contains($cropName, 'ළූණු') || str_contains($cropName, 'Onion') => 'images/crops/onion.svg',
            str_contains($cropName, 'මිරිස්') || str_contains($cropName, 'Chilli') => 'images/crops/chilli.svg',
            default => 'images/crops/harvest-default.svg',
        };

        ListingImage::create([
            'listing_id' => $l->id,
            'path' => $svg,
            'sort' => 0,
        ]);
        $count++;
    }
}

echo "Successfully attached images to {$count} listings.\n";
