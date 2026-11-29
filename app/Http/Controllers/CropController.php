<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\Listing;
use App\Services\ListingRankingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CropController extends Controller
{
    public function __construct(
        protected ListingRankingService $rankingService
    ) {}

    public function show(Request $request, string $cropSlug): View
    {
        $crop = Crop::where('slug', $cropSlug)->first();

        // If not found by slug, check by name
        if (! $crop) {
            $crop = Crop::where('name_en', $cropSlug)
                ->orWhere('name_si', $cropSlug)
                ->orWhere('name_ta', $cropSlug)
                ->firstOrFail();

            if (!empty($crop->slug) && $crop->slug !== $cropSlug) {
                return redirect()->route('crop.show', $crop->slug, 301);
            }
        }

        // Section 12.3: Set 30-day govipola_interest cookie on visit
        cookie()->queue(cookie('govipola_interest', $crop->slug, 60 * 24 * 30, '/', null, true, false, false, 'Lax'));

        // If user logged in, update preferred_crop
        if ($user = $request->user()) {
            $user->preferred_crop = $crop->name_si;
            $user->save();
        }

        $filters = array_merge($request->query(), [
            'crop' => $crop->name_si,
            'interest' => $crop->slug,
            'sort' => $request->string('sort', 'rank')->toString(),
        ]);

        $listings = $this->rankingService->getRankedListings($filters, 12, (int) $request->input('page', 1));
        $marketPrices = \App\Models\MarketPrice::orderByDesc('price_date')->take(8)->get();

        return view('marketplace.crop', compact('crop', 'listings', 'marketPrices'));
    }
}
