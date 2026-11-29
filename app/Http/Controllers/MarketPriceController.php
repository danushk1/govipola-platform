<?php

namespace App\Http\Controllers;

use App\Models\MarketPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketPriceController extends Controller
{
    /**
     * Display daily wholesale benchmark prices from major economic centers.
     */
    public function index(Request $request): View|JsonResponse
    {
        $selectedLocation = $request->query('location');
        $searchCrop = $request->query('crop');

        $query = MarketPrice::query()->latest('price_date');

        if ($selectedLocation) {
            $query->where('market_location', $selectedLocation);
        }

        if ($searchCrop) {
            $query->where('crop_name', 'like', "%{$searchCrop}%");
        }

        $prices = $query->paginate(24)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($prices);
        }

        $locations = MarketPrice::select('market_location')
            ->distinct()
            ->pluck('market_location')
            ->filter();

        return view('marketplace.prices', compact('prices', 'locations', 'selectedLocation', 'searchCrop'));
    }

    /**
     * API endpoint to get latest benchmark guidance for a specific crop name.
     */
    public function guidance(Request $request): JsonResponse
    {
        $cropName = $request->query('crop');
        if (empty($cropName)) {
            return response()->json(['found' => false]);
        }

        $latestPrice = MarketPrice::where('crop_name', 'like', "%{$cropName}%")
            ->latest('price_date')
            ->first();

        if (!$latestPrice) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'crop_name' => $latestPrice->crop_name,
            'market_location' => $latestPrice->market_location,
            'price_min' => (float) $latestPrice->wholesale_price_min,
            'price_max' => (float) $latestPrice->wholesale_price_max,
            'price_date' => $latestPrice->price_date->toDateString(),
        ]);
    }
}
