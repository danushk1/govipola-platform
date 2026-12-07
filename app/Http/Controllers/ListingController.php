<?php

namespace App\Http\Controllers;

use App\Exceptions\BumpException;
use App\Http\Requests\StoreListingRequest;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\MarketPrice;
use App\Services\BiddingService;
use App\Services\BumpService;
use App\Services\ListingRankingService;
use App\Services\ListingService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected BiddingService $biddingService,
        protected SettingsService $settings,
        protected BumpService $bumpService,
        protected ListingRankingService $rankingService
    ) {}

    public function dashboard(Request $request): View
    {
        $farmer = $request->user()->fresh() ?? $request->user();
        abort_unless($farmer->isFarmer(), 403);

        $listings = Listing::where('farmer_id', $farmer->id)
            ->with([
                'bids' => fn ($q) => $q->with('buyer:id,name,phone,city,district')->orderByDesc('bid_amount_per_kg')->latest('updated_at'),
                'images',
                'crop',
            ])
            ->latest()
            ->get();

        $totalIncomingActiveBids = $listings->sum(fn (Listing $l) => $l->bids->where('status', 'active')->count());
        $totalWonDeals = $listings->sum(fn (Listing $l) => $l->bids->where('status', 'won')->count());
        $listingsWithActiveBidsCount = $listings->filter(fn (Listing $l) => $l->isOpen() && $l->bids->where('status', 'active')->isNotEmpty())->count();

        $freeSlotsMax = $this->settings->getFreeSlots();
        $openCount = $farmer->openListingsCount();
        $freeUsed = min($openCount, $freeSlotsMax);
        $extraSlots = (int) $farmer->extra_listing_slots;
        $pointsBalance = (int) $farmer->points_balance;
        $extraSlotCost = $this->settings->getExtraSlotCostPoints();

        $bumpStates = [];
        foreach ($listings as $listing) {
            if ($listing->isOpen()) {
                $bumpStates[$listing->id] = $this->bumpService->getBumpState($listing, $farmer, $this->rankingService);
            }
        }

        return view('farmer.dashboard', [
            'farmer' => $farmer,
            'listings' => $listings,
            'bumpStates' => $bumpStates,
            'totalIncomingActiveBids' => $totalIncomingActiveBids,
            'totalWonDeals' => $totalWonDeals,
            'listingsWithActiveBidsCount' => $listingsWithActiveBidsCount,
            'freeSlotsMax' => $freeSlotsMax,
            'freeUsed' => $freeUsed,
            'openCount' => $openCount,
            'extraSlots' => $extraSlots,
            'pointsBalance' => $pointsBalance,
            'extraSlotCost' => $extraSlotCost,
            'canCreateFree' => $openCount < $freeSlotsMax,
            'biddingService' => $this->biddingService,
            'boostPrices' => [
                '6h' => (int) $this->settings->get('boost_price_6h', 15),
                '24h' => (int) $this->settings->get('boost_price_24h', 30),
                '48h' => (int) $this->settings->get('boost_price_48h', 50),
                'featured' => (int) $this->settings->get('featured_price_points', 25),
                'urgent' => (int) $this->settings->get('urgent_price_points', 15),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Listing::class);

        $farmer = $request->user();
        $freeSlotsMax = $this->settings->getFreeSlots();
        $openCount = $farmer->openListingsCount();
        $extraSlots = (int) $farmer->extra_listing_slots;
        $extraSlotCost = $this->settings->getExtraSlotCostPoints();

        $needsExtraSlot = $openCount >= $freeSlotsMax;
        $hasSlotOrPoints = ($extraSlots >= 1) || ((int) $farmer->points_balance >= $extraSlotCost);

        $districts = District::where('is_active', true)->orderBy('name_en')->get();
        $crops = Crop::where('is_active', true)
            ->orderByRaw("CASE WHEN slug = 'other-produce' THEN 1 ELSE 0 END")
            ->orderBy('name_en')
            ->get();
        $vehicleCategories = \App\Models\Category::where('vertical', 'vehicles')
            ->whereNotNull('parent_slug')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $marketPrices = MarketPrice::latest('created_at')->take(10)->get();
        $initialVertical = $request->string('vertical', 'produce')->toString() === 'vehicles' ? 'vehicles' : 'produce';

        return view('farmer.create-listing', [
            'farmer' => $farmer,
            'openCount' => $openCount,
            'freeSlotsMax' => $freeSlotsMax,
            'extraSlots' => $extraSlots,
            'extraSlotCost' => $extraSlotCost,
            'needsExtraSlot' => $needsExtraSlot,
            'canProceed' => ! $needsExtraSlot || $hasSlotOrPoints,
            'districts' => $districts,
            'crops' => $crops,
            'vehicleCategories' => $vehicleCategories,
            'marketPrices' => $marketPrices,
            'initialVertical' => $initialVertical,
        ]);
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $this->authorize('create', Listing::class);

        try {
            $images = $request->file('images', []);
            if (! is_array($images)) {
                $images = $images ? [$images] : [];
            }

            $listing = $this->listingService->create(
                $request->user(),
                $request->validated(),
                $images,
                $request->ip() ?? '127.0.0.1',
                $request->userAgent()
            );

            $label = $listing->localizedListingTitle();

            return redirect()
                ->route('farmer.dashboard')
                ->with('success', $listing->isVehicle()
                    ? 'වාහන දැන්වීම සාර්ථකව පළකරන ලදී: ' . $label
                    : 'අස්වනු දැන්වීම සාර්ථකව පළකරන ලදී: ' . $label);
        } catch (\Throwable $e) {
            $redirect = back()->withInput()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }
    }

    public function close(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorize('close', $listing);

        try {
            $this->biddingService->closeListing(
                $listing,
                $request->user(),
                $request->ip() ?? '127.0.0.1',
                $request->userAgent()
            );

            return back()->with('success', 'දැන්වීම සාර්ථකව අවසන් කරන ලදී. අනෙකුත් ගැනුම්කරුවන්ට අනුමත මිල හෙළිදරව් නොකර රහස්‍යව දැනුම්දෙන ලදී.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function bump(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        $this->authorize('bump', $listing);

        $data = $request->validate([
            'mode' => ['nullable', 'string', 'in:free,paid'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        $mode = $data['mode'] ?? 'free';
        $idempotencyKey = $data['idempotency_key'] ?? $request->header('X-Idempotency-Key') ?: Str::random(40);
        $ip = $request->ip() ?? '127.0.0.1';
        $ua = $request->userAgent();
        $farmer = $request->user();

        try {
            if ($mode === 'paid') {
                $bump = $this->bumpService->paidBump($listing, $farmer, $idempotencyKey, $ip, $ua);
            } else {
                $bump = $this->bumpService->freeBump($listing, $farmer, $idempotencyKey, $ip, $ua);
            }

            $freshListing = $listing->fresh();
            $freshFarmer = $farmer->fresh();
            $state = $this->bumpService->getBumpState($freshListing, $freshFarmer, $this->rankingService);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'bump_id' => $bump->id,
                    'type' => $bump->type,
                    'message' => __('bump.success_toast'),
                    'state' => $state,
                ]);
            }

            return back()->with('success', __('bump.success_toast'));
        } catch (BumpException $e) {
            $state = $this->bumpService->getBumpState($listing->fresh() ?? $listing, $farmer->fresh(), $this->rankingService);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'error_code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'state' => $state,
                ], $e->httpStatus);
            }

            $redirect = back()->with('error', $e->getMessage());
            if ($e->errorCode === 'insufficient_points') {
                $redirect->with('open_points_packages', true);
            }

            return $redirect;
        }
    }
}
