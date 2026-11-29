<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\MarketPrice;
use App\Models\Rating;
use App\Models\User;
use App\Models\WantedRequest;
use App\Services\BiddingService;
use App\Services\BrandManager;
use App\Services\ListingRankingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function __construct(
        protected ListingRankingService $rankingService,
        protected BiddingService $biddingService,
        protected BrandManager $brandManager
    ) {}

    public function index(Request $request): View
    {
        $requestedVertical = $request->string('vertical', $request->string('category', 'all')->toString())->trim()->toString();
        $activeVertical = in_array($requestedVertical, ['produce', 'vehicles', 'all'], true) ? $requestedVertical : 'all';

        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'vertical' => $activeVertical !== 'all' ? $activeVertical : '',
            'category_slug' => $request->string('category_slug')->trim()->toString(),
            'district' => $request->string('district')->trim()->toString(),
            'crop' => $request->string('crop')->trim()->toString(),
            'selling_mode' => $request->string('selling_mode')->trim()->toString(),
            'quality_grade' => $request->string('quality_grade')->trim()->toString(),
            'sort' => $request->string('sort', 'recommended')->toString(),
            'user_district' => $request->user()?->district,
            'preferred_crop' => $request->user()?->preferred_crop ?: $request->cookie('govipola_interest'),
        ];

        $page = max(1, (int) $request->input('page', 1));
        $listings = $this->rankingService->getRankedListings($filters, 12, $page);

        $hasActiveFilter = ! empty($filters['q'])
            || ! empty($filters['vertical'])
            || ! empty($filters['category_slug'])
            || ! empty($filters['district'])
            || ! empty($filters['crop'])
            || ! empty($filters['selling_mode'])
            || ! empty($filters['quality_grade'])
            || $filters['sort'] !== 'recommended'
            || $page > 1;

        $locale = app()->getLocale();
        $cacheVersion = ListingRankingService::cacheVersion();
        $brandVersion = (int) Cache::get(BrandManager::CACHE_VERSION_KEY, 1);

        // 60-second cached public showcase sections (personalization applied separately per request)
        $homeSections = Cache::remember("home_sections_v{$cacheVersion}_{$brandVersion}_{$locale}", 60, function () {
            $districts = District::where('is_active', true)->orderBy('name_en')->get();
            $crops = Crop::where('is_active', true)->orderBy('name_en')->get();

            $vehicleCategories = Schema::hasTable('categories')
                ? Category::where('vertical', 'vehicles')
                    ->where('parent_slug', 'vehicles')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get()
                : collect();

            $produceCategories = Schema::hasTable('categories')
                ? Category::where('vertical', 'produce')
                    ->where('parent_slug', 'produce')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->take(8)
                    ->get()
                : collect();

            $latestProduce = Listing::where('status', 'open')
                ->where('vertical', 'produce')
                ->with(['farmer:id,name,shop_slug,district,city,is_verified', 'images', 'crop'])
                ->orderByDesc('rank_at')
                ->take(8)
                ->get();

            $latestVehicles = Listing::where('status', 'open')
                ->where('vertical', 'vehicles')
                ->with(['farmer:id,name,shop_slug,district,city,is_verified', 'images'])
                ->orderByDesc('rank_at')
                ->take(4)
                ->get();

            $marketPrices = MarketPrice::orderByDesc('price_date')->take(8)->get();

            return compact(
                'districts',
                'crops',
                'vehicleCategories',
                'produceCategories',
                'latestProduce',
                'latestVehicles',
                'marketPrices'
            );
        });

        $districts = $homeSections['districts'];
        $crops = $homeSections['crops'];
        $vehicleCategories = $homeSections['vehicleCategories'];
        $produceCategories = $homeSections['produceCategories'];
        $latestProduce = $homeSections['latestProduce'];
        $latestVehicles = $homeSections['latestVehicles'];
        $marketPrices = $activeVertical === 'vehicles' ? collect() : $homeSections['marketPrices'];
        $brand = $this->brandManager;

        $featuredListings = collect();
        $featuredFarmers = collect();
        $wantedPreview = collect();

        return view('marketplace.index', compact(
            'listings',
            'districts',
            'crops',
            'vehicleCategories',
            'produceCategories',
            'latestProduce',
            'latestVehicles',
            'filters',
            'activeVertical',
            'hasActiveFilter',
            'featuredListings',
            'featuredFarmers',
            'marketPrices',
            'wantedPreview',
            'brand'
        ));
    }

    public function show(Listing $listing): View
    {
        $listing->load(['farmer:id,name,shop_slug,district,city,phone', 'images', 'crop']);

        $viewer = auth()->user();
        $leaderboard = $this->biddingService->buildLeaderboard($listing, $viewer);

        $myRank = null;
        $myBid = null;
        $myLatestBid = null;
        if ($viewer) {
            foreach ($leaderboard as $row) {
                if ($row['is_self']) {
                    $myRank = $row['rank'];
                    $myBid = $row;
                    break;
                }
            }

            $myLatestBid = \App\Models\Bid::where('listing_id', $listing->id)
                ->where('buyer_id', $viewer->id)
                ->latest('updated_at')
                ->first();
        }

        $alternatives = collect();
        $showSoldBanner = false;

        if ($listing->isCompleted() || $listing->status === 'expired' || $listing->status === 'cancelled') {
            $showSoldBanner = true;
            $alternatives = Listing::where('status', 'open')
                ->where('id', '!=', $listing->id)
                ->with(['farmer', 'images', 'crop'])
                ->latest()
                ->take(6)
                ->get();
        }

        $isOwner = $viewer && $viewer->id === $listing->farmer_id;
        $sevenDayPrice = $this->biddingService->getSevenDayMarketGuidance($listing->crop_name);
        $bumpState = $isOwner
            ? app(\App\Services\BumpService::class)->getBumpState($listing, $viewer, $this->rankingService)
            : null;

        $comments = $listing->comments()
            ->where(function ($query) use ($viewer) {
                $query->where('is_pending_moderation', false);
                if ($viewer) {
                    $query->orWhere('user_id', $viewer->id);
                }
            })
            ->with('user:id,name,role')
            ->latest()
            ->get();

        return view('marketplace.show', compact(
            'listing',
            'leaderboard',
            'myRank',
            'myBid',
            'myLatestBid',
            'alternatives',
            'showSoldBanner',
            'isOwner',
            'sevenDayPrice',
            'bumpState',
            'comments'
        ));
    }

    public function shop(string $shopSlug): View
    {
        $farmer = User::where('shop_slug', $shopSlug)
            ->where('role', User::ROLE_FARMER)
            ->firstOrFail();

        $openListings = Listing::where('farmer_id', $farmer->id)
            ->where('status', 'open')
            ->with(['farmer:id,name,shop_slug,district,city', 'images', 'crop'])
            ->orderByDesc('rank_at')
            ->orderByDesc('id')
            ->get();

        $completedListings = Listing::where('farmer_id', $farmer->id)
            ->where('status', 'completed')
            ->with(['images', 'crop'])
            ->latest()
            ->take(8)
            ->get();

        $ratingsCount = Rating::where('ratee_id', $farmer->id)->where('is_approved', true)->count();
        $avgRating = $ratingsCount > 0
            ? round((float) Rating::where('ratee_id', $farmer->id)->where('is_approved', true)->avg('score'), 1)
            : 5.0;

        $reviews = Rating::where('ratee_id', $farmer->id)
            ->where('is_approved', true)
            ->with('rater')
            ->latest()
            ->take(10)
            ->get();

        $qrCodeSvg = app(\App\Services\QrCodeService::class)->generateSvg(
            route('shop.show', $farmer->shop_slug),
            240
        );

        return view('marketplace.shop', compact('farmer', 'openListings', 'completedListings', 'ratingsCount', 'avgRating', 'reviews', 'qrCodeSvg'));
    }
}
