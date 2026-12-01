<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceBidRequest;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Rating;
use App\Services\BiddingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BidController extends Controller
{
    public function __construct(
        private readonly BiddingService $biddingService
    ) {}

    /**
     * Unified Bids Hub for Buyers & Farmers:
     * - Placed Bids (with live rank #1/#2/total, status breakdown, farmer phone when won)
     * - Incoming Bids (for farmers, with count, unmasked bidder phones, one-click accept/report)
     */
    public function myBids(Request $request): View
    {
        $user = $request->user();
        $isFarmer = $user->isFarmer();

        $placedBids = Bid::where('buyer_id', $user->id)
            ->with([
                'listing.farmer:id,name,phone,district,city,shop_slug',
                'listing.images',
                'listing.crop',
            ])
            ->latest('updated_at')
            ->get();

        $ratedBidIds = Rating::where('rater_id', $user->id)
            ->whereIn('bid_id', $placedBids->pluck('id'))
            ->pluck('bid_id')
            ->flip();

        $leaderboardCache = [];
        $placedRows = [];
        $leadingCount = 0;
        $activePlacedCount = 0;
        $wonPlacedCount = 0;
        $endedPlacedCount = 0;

        foreach ($placedBids as $bid) {
            $listing = $bid->listing;
            if (! $listing) {
                continue;
            }

            $rank = null;
            $totalBidders = 0;

            if ($bid->status === Bid::STATUS_ACTIVE) {
                if (! isset($leaderboardCache[$listing->id])) {
                    $leaderboardCache[$listing->id] = $this->biddingService->buildLeaderboard($listing, $user);
                }
                $board = $leaderboardCache[$listing->id];
                $totalBidders = count($board);

                foreach ($board as $row) {
                    if ($row['bid_id'] === $bid->id) {
                        $rank = $row['rank'];
                        break;
                    }
                }

                $activePlacedCount++;
                if ($rank === 1) {
                    $leadingCount++;
                }
            } elseif ($bid->status === Bid::STATUS_WON) {
                $wonPlacedCount++;
            } else {
                $endedPlacedCount++;
            }

            $placedRows[] = [
                'bid' => $bid,
                'listing' => $listing,
                'rank' => $rank,
                'total_bidders' => $totalBidders,
                'is_leading' => $rank === 1 && $bid->status === Bid::STATUS_ACTIVE,
                'has_rated' => isset($ratedBidIds[$bid->id]),
            ];
        }

        // Farmer Incoming Bids Section
        $farmerListings = collect();
        $incomingActiveCount = 0;
        $incomingWonCount = 0;
        $listingsWithActiveBidsCount = 0;

        if ($isFarmer) {
            $farmerListings = Listing::where('farmer_id', $user->id)
                ->with([
                    'bids' => fn ($q) => $q->with('buyer:id,name,phone,city,district')->orderByDesc('bid_amount_per_kg')->latest('updated_at'),
                    'images',
                    'crop',
                ])
                ->latest()
                ->get()
                ->map(function (Listing $listing) use ($user, &$incomingActiveCount, &$incomingWonCount, &$listingsWithActiveBidsCount) {
                    $board = $this->biddingService->buildLeaderboard($listing, $user);
                    $activeCount = count($board);
                    $wonBids = $listing->bids->where('status', Bid::STATUS_WON)->values();
                    $pastBids = $listing->bids->whereIn('status', [Bid::STATUS_LOST, Bid::STATUS_REJECTED_FAKE, Bid::STATUS_CANCELLED])->values();

                    $incomingActiveCount += $activeCount;
                    $incomingWonCount += $wonBids->count();
                    if ($activeCount > 0 && $listing->isOpen()) {
                        $listingsWithActiveBidsCount++;
                    }

                    return [
                        'listing' => $listing,
                        'board' => $board,
                        'active_count' => $activeCount,
                        'top_price' => $board[0]['bid_amount_per_kg'] ?? null,
                        'won_bids' => $wonBids,
                        'past_bids' => $pastBids,
                    ];
                });
        }

        $requestedTab = (string) $request->query('tab', '');
        $activeTab = in_array($requestedTab, ['placed', 'received'], true)
            ? $requestedTab
            : ($isFarmer && ($incomingActiveCount > 0 || $farmerListings->isNotEmpty()) ? 'received' : 'placed');

        return view('bids.my-bids', [
            'user' => $user,
            'isFarmer' => $isFarmer,
            'activeTab' => $activeTab,
            'placedRows' => collect($placedRows),
            'placedStats' => [
                'total' => count($placedRows),
                'active' => $activePlacedCount,
                'leading' => $leadingCount,
                'won' => $wonPlacedCount,
                'ended' => $endedPlacedCount,
            ],
            'farmerListings' => $farmerListings,
            'incomingStats' => [
                'active_bids' => $incomingActiveCount,
                'won_deals' => $incomingWonCount,
                'listings_with_bids' => $listingsWithActiveBidsCount,
                'total_listings' => $farmerListings->count(),
            ],
        ]);
    }

    public function store(PlaceBidRequest $request, Listing $listing): RedirectResponse
    {
        $key = 'bidding:'.($request->user()?->id ?? $request->ip());

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'bid_amount_per_kg' => "Too many bid attempts. Try again in {$seconds} seconds.",
            ]);
        }

        RateLimiter::hit($key, 60);

        if (! $request->user()) {
            $guestKey = 'guest-creation:'.$request->ip();
            if (RateLimiter::tooManyAttempts($guestKey, 3)) {
                throw ValidationException::withMessages([
                    'phone' => 'Too many guest account creations from this IP. Try again later.',
                ]);
            }
        }

        try {
            $wasGuest = ! $request->user();
            $bid = $this->biddingService->placeOrUpdateBid(
                $listing,
                $request->user(),
                $request->validated(),
                $request->ip() ?? '0.0.0.0',
                $request->userAgent()
            );

            if ($wasGuest) {
                RateLimiter::hit('guest-creation:'.$request->ip(), 3600);
            }
        } catch (\Throwable $e) {
            $redirect = back()->withInput()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }

        return redirect()
            ->route('listings.show', $listing)
            ->with('success', app()->getLocale() === 'si'
                ? 'ඔබේ මිල යෝජනාව සාර්ථකව යොමු කරන ලදී! ලකුණු 1ක් අඩු විය.'
                : 'Your price offer is live on the semi-blind leaderboard. 1 Point deducted.');
    }

    public function accept(Request $request, Listing $listing, Bid $bid): RedirectResponse
    {
        $this->authorize('accept', $bid);

        try {
            $this->biddingService->acceptBid(
                $listing,
                $bid,
                $request->user(),
                $request->ip() ?? '0.0.0.0',
                $request->userAgent()
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bid accepted. Phone numbers have been mutually revealed to you and the winning buyer.');
    }

    public function report(Request $request, Listing $listing, Bid $bid): RedirectResponse
    {
        $this->authorize('report', $bid);

        $data = $request->validate([
            'reason' => ['required', 'string', 'in:unreachable,fake_bid,fake_details,refused_to_buy,no_answer,price_dispute,abusive,other'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->biddingService->reportAndRejectBuyer(
                $listing,
                $bid,
                $request->user(),
                $data['reason'],
                $data['details'] ?? null,
                $request->ip() ?? '0.0.0.0',
                $request->userAgent()
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Buyer reported. Quantity restored and leaderboard re-ranked.');
    }
}
