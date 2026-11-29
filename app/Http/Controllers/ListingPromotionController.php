<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingPromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ListingPromotionController extends Controller
{
    public function __construct(
        protected ListingPromotionService $promotionService
    ) {}

    public function boost(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorize('update', $listing);

        $data = $request->validate([
            'tier' => ['required', 'string', 'in:6h,24h,48h'],
        ]);

        try {
            $this->promotionService->applyBoost(
                $listing,
                $request->user(),
                $data['tier'],
                $request->ip() ?? '127.0.0.1',
                $request->userAgent()
            );

            return back()->with('success', "දැන්වීම සාර්ථකව Boost කරන ලදී ({$data['tier']})! එය සෙවුම් ප්‍රතිඵලවල ඉහළින්ම ප්‍රදර්ශනය වේ.");
        } catch (\Throwable $e) {
            $redirect = back()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }
    }

    public function feature(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorize('update', $listing);

        try {
            $this->promotionService->applyFeatured(
                $listing,
                $request->user(),
                7,
                $request->ip() ?? '127.0.0.1',
                $request->userAgent()
            );

            return back()->with('success', 'දැන්වීම දින 7ක් සඳහා Featured ලෙස ලකුණු කරන ලදී!');
        } catch (\Throwable $e) {
            $redirect = back()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }
    }

    public function urgent(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorize('update', $listing);

        try {
            $this->promotionService->applyUrgent(
                $listing,
                $request->user(),
                48,
                $request->ip() ?? '127.0.0.1',
                $request->userAgent()
            );

            return back()->with('success', 'දැන්වීම පැය 48ක් සඳහා Urgent (හදිසි අස්වනු) ලාංඡනය සහිතව සක්‍රිය කරන ලදී!');
        } catch (\Throwable $e) {
            $redirect = back()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }
    }
}
