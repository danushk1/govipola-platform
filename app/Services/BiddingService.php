<?php

namespace App\Services;

use App\Models\BannedIdentifier;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Notifications\BidAcceptedWinnerNotification;
use App\Notifications\ListingSoldToHigherBidNotification;
use App\Notifications\NewOfferReceivedNotification;
use App\Notifications\OutbidNotification;
use App\Services\Notify\NotificationGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class BiddingService
{
    public function __construct(
        protected PointsService $pointsService,
        protected SettingsService $settings
    ) {}

    /**
     * Resolve buyer, place or update bid with strict pessimistic locking in order: User -> Listing -> Bid.
     *
     * @param  array{name?:string,phone?:string,nic?:string,city?:string,district?:string,bid_amount_per_kg:float|int|string,requested_quantity_kg:float|int|string,idempotency_key?:string}  $data
     */
    public function placeOrUpdateBid(Listing $listing, ?User $authUser, array $data, string $ip, ?string $ua): Bid
    {
        $wasUpdated = false;
        $activeBidsCount = 1;

        $bid = DB::transaction(function () use ($listing, $authUser, $data, $ip, $ua, &$wasUpdated, &$activeBidsCount) {
            // Lock in order (Section 4.1): User -> Listing -> Bid
            $buyer = $this->resolveBuyer($authUser, $data, $ip, $ua);

            if ($buyer->is_banned || BannedIdentifier::isBanned($buyer->phone, null, $ip)) {
                throw new RuntimeException(__('auth.identifier_banned'));
            }

            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            if (! $lockedListing->isOpen()) {
                throw new RuntimeException('This listing is no longer open for bidding.');
            }

            if ($buyer->id === $lockedListing->farmer_id) {
                throw new RuntimeException('Farmers cannot bid on their own listings.');
            }

            $amount = (float) $data['bid_amount_per_kg'];
            $qty = (float) $data['requested_quantity_kg'];
            $maxPrice = $lockedListing->isVehicle() ? 99999999.00 : $this->settings->getMaxPricePerKg();

            if ($amount <= 0 || $amount > $maxPrice) {
                throw new RuntimeException(
                    $lockedListing->isVehicle()
                        ? 'Bid amount must be greater than zero and at most Rs. 99,999,999.'
                        : "Bid price must be greater than zero and at most Rs. {$maxPrice}/kg."
                );
            }

            // Section 12.4 Anti-typo price guard
            if ($lockedListing->base_price_per_kg && (float) $lockedListing->base_price_per_kg > 0) {
                $multiplier = (float) ($this->settings->get('price_guard_multiplier', 3) ?: 3);
                $threshold = (float) $lockedListing->base_price_per_kg * $multiplier;
                $isConfirmed = !empty($data['confirm_high_price']) && ((int) $data['confirm_high_price'] === 1 || $data['confirm_high_price'] === true);

                if ($amount > $threshold && !$isConfirmed) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'bid_amount_per_kg' => '⚠️ ඔබ ඇතුළත් කළ මිල සාමාන්‍ය මිලට වඩා ඉතා වැඩියි. මෙය නිවැරදිද?',
                    ]);
                }
            }

            if ($lockedListing->isFullOnly()) {
                $qty = (float) $lockedListing->available_quantity_kg;
            }

            if ($qty < (float) $lockedListing->min_order_kg) {
                throw new RuntimeException("Minimum order is {$lockedListing->min_order_kg} kg.");
            }

            if ($qty > (float) $lockedListing->available_quantity_kg) {
                throw new RuntimeException('Requested quantity exceeds available stock.');
            }

            // Track previous top bid before placing the new/updated bid
            $previousTopBid = Bid::where('listing_id', $lockedListing->id)
                ->where('status', Bid::STATUS_ACTIVE)
                ->orderByDesc('bid_amount_per_kg')
                ->orderByDesc('requested_quantity_kg')
                ->orderBy('created_at')
                ->first();

            $idempotencyKey = $data['idempotency_key'] ?? Str::random(40);

            $existing = Bid::where('listing_id', $lockedListing->id)
                ->where('buyer_id', $buyer->id)
                ->where('status', Bid::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->bid_amount_per_kg = $amount;
                $existing->requested_quantity_kg = $qty;
                $existing->idempotency_key = $idempotencyKey;
                $existing->save();
                $bid = $existing;
            } else {
                $bid = Bid::create([
                    'listing_id' => $lockedListing->id,
                    'buyer_id' => $buyer->id,
                    'bid_amount_per_kg' => $amount,
                    'requested_quantity_kg' => $qty,
                    'status' => Bid::STATUS_ACTIVE,
                    'idempotency_key' => $idempotencyKey,
                ]);

                // Increment bids_count on listing
                $lockedListing->increment('bids_count');
            }

            // Deduct Points
            $this->pointsService->deductBidPoints($buyer, $bid->id, $ip, $ua);

            // Activity Bump (when enabled, new valid bid from non-colluding verified buyer)
            app(BumpService::class)->maybeTriggerActivityBump(
                lockedListing: $lockedListing,
                bid: $bid,
                buyer: $buyer,
                isNewBid: ! $existing,
                buyerIp: $ip,
                buyerUa: $ua
            );

            // Outbid Notification: If someone previously held rank #1 and is now overtaken
            if ($previousTopBid && $previousTopBid->buyer_id !== $buyer->id) {
                $newLeaderboard = $this->buildLeaderboard($lockedListing->fresh(), null);
                $newRank = null;
                foreach ($newLeaderboard as $row) {
                    if ($row['bid_id'] === $previousTopBid->id) {
                        $newRank = $row['rank'];
                        break;
                    }
                }

                if ($newRank && $newRank > 1) {
                    $previousBuyer = User::find($previousTopBid->buyer_id);
                    $previousBuyer?->notify(new OutbidNotification($lockedListing->fresh(), $previousTopBid, $newRank));
                }
            }

            AuditLogger::log(
                action: $existing ? 'bid.updated' : 'bid.placed',
                subject: $bid,
                oldValues: null,
                newValues: [
                    'listing_id' => $lockedListing->id,
                    'bid_id' => $bid->id,
                    'quantity_kg' => $qty,
                ],
                actor: $buyer
            );

            $wasUpdated = (bool) $existing;
            $activeBidsCount = Bid::where('listing_id', $lockedListing->id)
                ->where('status', Bid::STATUS_ACTIVE)
                ->count();

            return $bid->fresh(['buyer', 'listing.farmer']);
        }, 3);

        // Notify Farmer (in-app notification bell + WhatsApp) when a new/updated offer is placed
        $farmer = $bid->listing?->farmer;
        $buyer = $bid->buyer;
        if ($farmer && $buyer && $bid->listing) {
            try {
                $farmer->notify(new NewOfferReceivedNotification($bid->listing, $buyer, $bid, $wasUpdated));
            } catch (\Throwable $e) {
                Log::warning('Farmer in-app offer notification failed: ' . $e->getMessage());
            }

            if (! empty($farmer->phone)) {
                $totalRs = number_format($bid->totalValue(), 2);
                $priceRs = number_format((float) $bid->bid_amount_per_kg, $bid->listing->isVehicle() ? 0 : 2);
                $qtyKg = number_format((float) $bid->requested_quantity_kg, 0);
                if ($bid->listing->isVehicle()) {
                    $actionHeader = $wasUpdated
                        ? '🔄 *ඔබේ වාහන දැන්වීමට ලැබුණු මිල යෝජනාවක් යාවත්කාලීන විය!*'
                        : '📩 *ඔබේ වාහන දැන්වීමට නව මිල යෝජනාවක් ලැබී ඇත!*';

                    $waMessage = "{$actionHeader}\n\n"
                        . "🚜 වාහනය: {$bid->listing->localizedListingTitle()}\n"
                        . "👤 ගැණුම්කරු: {$buyer->name}" . ($buyer->city ? " ({$buyer->city})" : '') . "\n"
                        . "💰 යෝජිත මිල: රු. {$priceRs}\n"
                        . "📊 දැනට මුළු සක්‍රිය මිල යෝජනා: {$activeBidsCount}\n\n"
                        . "මිල යෝජනා බලා අනුමත කිරීමට පිවිසෙන්න:\n"
                        . route('farmer.dashboard');
                } else {
                    $actionHeader = $wasUpdated
                        ? '🔄 *ඔබේ අස්වැන්නට ලැබුණු මිල යෝජනාවක් යාවත්කාලීන විය!*'
                        : '📩 *ඔබේ අස්වැන්නට නව මිල යෝජනාවක් ලැබී ඇත!*';

                    $waMessage = "{$actionHeader}\n\n"
                        . "🌾 අස්වැන්න: {$bid->listing->crop_name}\n"
                        . "👤 ගැණුම්කරු: {$buyer->name}" . ($buyer->city ? " ({$buyer->city})" : '') . "\n"
                        . "📦 ප්‍රමාණය: {$qtyKg} kg\n"
                        . "💰 මිල: රු. {$priceRs}/kg\n"
                        . "💵 මුළු වටිනාකම: රු. {$totalRs}\n"
                        . "📊 දැනට මුළු සක්‍රිය මිල යෝජනා: {$activeBidsCount}\n\n"
                        . "මිල යෝජනා බලා අනුමත කිරීමට පිවිසෙන්න:\n"
                        . route('farmer.dashboard');
                }

                $this->dispatchSafeWhatsApp($farmer->phone, $waMessage, [
                    'event' => 'bid_placed',
                    'bid_id' => $bid->id,
                    'listing_id' => $bid->listing->id,
                ]);
            }
        }

        return $bid;
    }

    /**
     * Farmer accepts a bid — deduct stock, mark won, reveal phones, close if needed.
     */
    public function acceptBid(Listing $listing, Bid $bid, User $farmer, string $ip, ?string $ua = null): Bid
    {
        $otherBidders = collect();
        $wasClosed = false;

        $acceptedBid = DB::transaction(function () use ($listing, $bid, $farmer, &$otherBidders, &$wasClosed) {
            if ($listing->farmer_id !== $farmer->id) {
                throw new RuntimeException('Unauthorized bid acceptance.');
            }

            // Fixed lock order: Farmer User -> Listing -> Bid
            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();
            $lockedBid = Bid::where('id', $bid->id)->lockForUpdate()->firstOrFail();

            if (! $lockedListing->isOpen()) {
                throw new RuntimeException('Listing is not open.');
            }

            if ($lockedBid->listing_id !== $lockedListing->id || ! $lockedBid->isActive()) {
                throw new RuntimeException('Bid is not active on this listing.');
            }

            $qty = (float) $lockedBid->requested_quantity_kg;

            if ($qty > (float) $lockedListing->available_quantity_kg) {
                throw new RuntimeException('Insufficient available quantity for this bid.');
            }

            $lockedListing->available_quantity_kg = (float) $lockedListing->available_quantity_kg - $qty;
            $lockedBid->status = Bid::STATUS_WON;
            $lockedBid->accepted_at = now();
            $lockedBid->save();

            $shouldClose = $lockedListing->isFullOnly()
                || (float) $lockedListing->available_quantity_kg <= 0;
            $wasClosed = $shouldClose;

            if ($shouldClose) {
                $otherBidders = $this->finalizeListing($lockedListing, $lockedBid);
            } else {
                $lockedListing->save();
                $otherBidders = Bid::where('listing_id', $lockedListing->id)
                    ->where('status', Bid::STATUS_ACTIVE)
                    ->where('id', '!=', $lockedBid->id)
                    ->with('buyer')
                    ->get()
                    ->pluck('buyer')
                    ->filter();
            }

            $winner = User::findOrFail($lockedBid->buyer_id);
            $winner->notify(new BidAcceptedWinnerNotification($lockedListing->fresh(), $lockedBid->fresh(), $farmer));

            AuditLogger::log(
                action: 'bid.accepted',
                subject: $lockedBid,
                oldValues: ['status' => 'active'],
                newValues: [
                    'status' => 'won',
                    'listing_id' => $lockedListing->id,
                    'buyer_id' => $lockedBid->buyer_id,
                    'closed' => $shouldClose,
                ],
                actor: $lockedFarmer
            );

            return $lockedBid->fresh(['buyer', 'listing']);
        }, 3);

        // 1. Send WhatsApp to the Approved / Winning Buyer
        $winner = $acceptedBid->buyer;
        $freshListing = $acceptedBid->listing;
        if ($winner && ! empty($winner->phone) && $freshListing) {
            $qtyKg = number_format((float) $acceptedBid->requested_quantity_kg, 0);
            $priceRs = number_format((float) $acceptedBid->bid_amount_per_kg, 2);
            $totalRs = number_format($acceptedBid->totalValue(), 2);

            $winnerWaMsg = "🎉 *සුබ පැතුම්! ඔබගේ මිල යෝජනාව අනුමත කරන ලදී!*\n\n"
                . "🌾 අස්වැන්න: {$freshListing->crop_name}\n"
                . "📦 ප්‍රමාණය: {$qtyKg} kg @ රු. {$priceRs}/kg\n"
                . "💵 මුළු වටිනාකම: රු. {$totalRs}\n\n"
                . "👨‍🌾 ගොවියා: {$farmer->name}\n"
                . "📞 සම්බන්ධ කරගන්න: {$farmer->phone}\n\n"
                . "ගනුදෙනුව සම්පූර්ණ කිරීමට ඉහත අංකයෙන් ගොවියා අමතන්න. ස්තූතියි!";

            $this->dispatchSafeWhatsApp($winner->phone, $winnerWaMsg, [
                'event' => 'bid_accepted_winner',
                'bid_id' => $acceptedBid->id,
                'listing_id' => $freshListing->id,
            ]);
        }

        // 2. Send Thank-You WhatsApp messages to all OTHER bidders on this harvest
        if ($freshListing && $otherBidders->isNotEmpty()) {
            $uniqueOthers = $otherBidders
                ->unique('id')
                ->reject(fn ($u) => ! $u || (string) $u->id === (string) ($winner?->id ?? ''));

            foreach ($uniqueOthers as $otherBuyer) {
                if (empty($otherBuyer->phone)) {
                    continue;
                }

                if ($wasClosed) {
                    $thankYouMsg = "🙏 *ස්තූතියි {$otherBuyer->name}!*\n\n"
                        . "🌾 '{$freshListing->crop_name}' ({$freshListing->district}) අස්වැන්න සඳහා ඔබ මිල යෝජනාවක් ඉදිරිපත් කිරීම ගැන බෙහෙවින් ස්තූතිවන්ත වෙමු.\n\n"
                        . "මෙම අස්වැන්න ගොවියා විසින් අනුමත කර අවසන් කර ඇත. ඔබට අවශ්‍ය වෙනත් අලුත් අස්වනු සඳහා Govipola වෙළඳපොළ පරීක්ෂා කරන්න:\n"
                        . route('marketplace.index');
                } else {
                    $remainingKg = number_format((float) $freshListing->available_quantity_kg, 0);
                    $thankYouMsg = "🙏 *ස්තූතියි {$otherBuyer->name}!*\n\n"
                        . "🌾 '{$freshListing->crop_name}' ({$freshListing->district}) අස්වැන්න සඳහා මිල යෝජනාවක් ඉදිරිපත් කිරීම ගැන ස්තූතිවන්ත වෙමු.\n\n"
                        . "එහි කොටසක් ගොවියා විසින් අනුමත කර ඇති අතර, තවමත් *{$remainingKg} kg* ඉතිරිව ඇත. ඔබගේ මිල යෝජනාව තවමත් සක්‍රියව පවතී!\n"
                        . route('bids.my');
                }

                $this->dispatchSafeWhatsApp($otherBuyer->phone, $thankYouMsg, [
                    'event' => $wasClosed ? 'bid_approved_thanks_closed' : 'bid_approved_thanks_partial',
                    'listing_id' => $freshListing->id,
                    'buyer_id' => $otherBuyer->id,
                ]);
            }
        }

        ListingRankingService::bumpCacheVersion();

        return $acceptedBid;
    }

    /**
     * Farmer closes a listing early — all remaining active bids become lost without revealing winning price.
     */
    public function closeListing(Listing $listing, User $farmer, string $ip, ?string $ua): void
    {
        DB::transaction(function () use ($listing, $farmer, $ip, $ua) {
            if ($listing->farmer_id !== $farmer->id) {
                throw new RuntimeException('Unauthorized action.');
            }

            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            if (! $lockedListing->isOpen()) {
                throw new RuntimeException('Listing is already closed or completed.');
            }

            $this->finalizeListing($lockedListing, null);

            AuditLogger::log(
                action: 'listing.closed',
                subject: $lockedListing,
                oldValues: ['status' => 'open'],
                newValues: ['status' => 'completed'],
                actor: $lockedFarmer
            );
        }, 3);

        ListingRankingService::bumpCacheVersion();
    }

    /**
     * Farmer reports and rejects a buyer (fake bid, non-responsive, refusing payment).
     * Restores stock if bid was won, applies complaint strikes, auto-bans if strikes >= 3.
     */
    public function reportAndRejectBuyer(
        Listing $listing,
        Bid $bid,
        User $farmer,
        string $reason,
        ?string $details,
        string $ip,
        ?string $ua
    ): Report {
        return DB::transaction(function () use ($listing, $bid, $farmer, $reason, $details, $ip, $ua) {
            if ($listing->farmer_id !== $farmer->id) {
                throw new RuntimeException('Unauthorized report action.');
            }

            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();
            $lockedListing = Listing::where('id', $listing->id)->lockForUpdate()->firstOrFail();
            $lockedBid = Bid::where('id', $bid->id)->lockForUpdate()->firstOrFail();

            if ($lockedBid->listing_id !== $lockedListing->id) {
                throw new RuntimeException('Bid does not belong to this listing.');
            }

            if (! in_array($lockedBid->status, [Bid::STATUS_ACTIVE, Bid::STATUS_WON], true)) {
                throw new RuntimeException('Only active or won bids can be reported and rejected.');
            }

            $wasWon = ($lockedBid->status === Bid::STATUS_WON);
            $qty = (float) $lockedBid->requested_quantity_kg;

            // Mark bid as rejected
            $lockedBid->status = Bid::STATUS_REJECTED_FAKE;
            $lockedBid->rejected_at = now();
            $lockedBid->reject_reason = $reason;
            $lockedBid->save();

            // If bid was previously won, restore stock and re-open listing if completed
            if ($wasWon) {
                $lockedListing->available_quantity_kg = (float) $lockedListing->available_quantity_kg + $qty;
                if ($lockedListing->status === 'completed') {
                    $lockedListing->status = 'open';
                }
                $lockedListing->save();
            }

            // Create Report record
            $report = Report::create([
                'bid_id' => $lockedBid->id,
                'farmer_id' => $farmer->id,
                'buyer_id' => $lockedBid->buyer_id,
                'reason' => $reason,
                'details' => $details,
                'status' => Report::STATUS_PENDING,
            ]);

            // Apply complaint strike to buyer (Section 4.4 / Section 8)
            $buyer = User::where('id', $lockedBid->buyer_id)->lockForUpdate()->firstOrFail();
            $buyer->complaint_strikes = (int) $buyer->complaint_strikes + 1;

            // 3-strike rule: auto-ban if strikes >= 3
            if ((int) $buyer->complaint_strikes >= 3 && ! $buyer->is_banned) {
                $buyer->is_banned = true;
                $buyer->banned_at = now();
                $buyer->banned_reason = 'Accumulated 3 complaint strikes from farmers.';

                BannedIdentifier::create([
                    'type' => 'phone',
                    'hash' => BannedIdentifier::hashValue($buyer->phone),
                    'reason' => 'Accumulated 3 complaint strikes',
                ]);

                if ($buyer->nic_hash) {
                    BannedIdentifier::create([
                        'type' => 'nic',
                        'hash' => $buyer->nic_hash,
                        'reason' => 'Accumulated 3 complaint strikes',
                    ]);
                }
            }
            $buyer->save();

            AuditLogger::log(
                action: 'buyer.reported_and_rejected',
                subject: $report,
                oldValues: [
                    'bid_status' => $wasWon ? 'won' : 'active',
                    'buyer_strikes' => (int) $buyer->complaint_strikes - 1,
                ],
                newValues: [
                    'bid_status' => Bid::STATUS_REJECTED_FAKE,
                    'reason' => $reason,
                    'stock_restored' => $wasWon ? $qty : 0,
                    'buyer_strikes' => (int) $buyer->complaint_strikes,
                    'buyer_banned' => (bool) $buyer->is_banned,
                ],
                actor: $lockedFarmer
            );

            return $report;
        }, 3);
    }

    /**
     * Build ranked leaderboard rows with role-aware masking.
     *
     * @return list<array<string, mixed>>
     */
    public function buildLeaderboard(Listing $listing, ?User $viewer): array
    {
        $bids = $listing->activeBids()->with('buyer')->get();
        $isOwner = $viewer && $viewer->id === $listing->farmer_id;
        $rows = [];
        $rank = 1;

        foreach ($bids as $bid) {
            $isSelf = $viewer && $viewer->id === $bid->buyer_id;

            // Safe masked identity: Nimal T. - 077****452
            $buyerName = $bid->buyer?->name ?? 'Buyer';
            $buyerPhone = $bid->buyer?->phone ?? '';
            $maskedName = Str::limit($buyerName, 6) . '...';
            $maskedPhone = strlen($buyerPhone) > 7
                ? substr($buyerPhone, 0, 3) . '****' . substr($buyerPhone, -3)
                : '077****000';

            $row = [
                'rank' => $rank,
                'bid_id' => $bid->id,
                'requested_quantity_kg' => (float) $bid->requested_quantity_kg,
                'is_self' => (bool) $isSelf,
                'buyer_display' => $isOwner ? $buyerName : ($maskedName . ' - ' . $maskedPhone),
                'city' => $isOwner ? $bid->buyer?->city : null,
                'phone' => null,
                'bid_amount_per_kg' => null,
                'bid_amount_display' => 'රු. *** 🔒',
                'total_value' => null,
                'percentage_of_asking' => null,
                'can_accept' => false,
            ];

            $asking = (float) ($listing->asking_price_rs ?? $listing->base_price_per_kg ?? 0);

            if ($isOwner) {
                $row['phone'] = $bid->buyer?->phone;
                $row['bid_amount_per_kg'] = (float) $bid->bid_amount_per_kg;
                $row['bid_amount_display'] = 'රු. ' . number_format((float) $bid->bid_amount_per_kg, $listing->isVehicle() ? 0 : 2);
                $row['total_value'] = $bid->totalValue();
                $row['percentage_of_asking'] = $asking > 0 ? (int) round(((float) $bid->bid_amount_per_kg / $asking) * 100) : null;
                $row['can_accept'] = $listing->isOpen();
            } elseif ($isSelf) {
                $row['bid_amount_per_kg'] = (float) $bid->bid_amount_per_kg;
                $row['bid_amount_display'] = 'රු. ' . number_format((float) $bid->bid_amount_per_kg, $listing->isVehicle() ? 0 : 2);
                $row['total_value'] = $bid->totalValue();
                $row['percentage_of_asking'] = $asking > 0 ? (int) round(((float) $bid->bid_amount_per_kg / $asking) * 100) : null;
            }

            $rows[] = $row;
            $rank++;
        }

        return $rows;
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function finalizeListing(Listing $lockedListing, ?Bid $winningBid): \Illuminate\Support\Collection
    {
        $lockedListing->status = 'completed';
        $lockedListing->available_quantity_kg = max(0, (float) $lockedListing->available_quantity_kg);
        $lockedListing->save();

        $losingBids = Bid::where('listing_id', $lockedListing->id)
            ->where('status', Bid::STATUS_ACTIVE)
            ->when($winningBid, fn ($q) => $q->where('id', '!=', $winningBid->id))
            ->lockForUpdate()
            ->get();

        $openAlternatives = Listing::where('status', 'open')
            ->where('id', '!=', $lockedListing->id)
            ->latest()
            ->take(6)
            ->get(['id', 'crop_name', 'district', 'available_quantity_kg']);

        $notifiedBuyers = collect();
        foreach ($losingBids as $lost) {
            $lost->status = Bid::STATUS_LOST;
            $lost->save();

            $buyer = User::find($lost->buyer_id);
            if ($buyer) {
                $buyer->notify(new ListingSoldToHigherBidNotification(
                    $lockedListing->fresh(),
                    $openAlternatives
                ));
                $notifiedBuyers->push($buyer);
            }
        }

        return $notifiedBuyers;
    }

    /**
     * @param  array{name?:string,phone?:string,nic?:string,city?:string,district?:string}  $data
     */
    private function resolveBuyer(?User $authUser, array $data, string $ip, ?string $ua): User
    {
        if ($authUser) {
            return User::where('id', $authUser->id)->lockForUpdate()->firstOrFail();
        }

        $phone = User::normalizePhone($data['phone'] ?? '');
        $nic = $data['nic'] ?? '';

        if (BannedIdentifier::isBanned($phone, $nic, $ip)) {
            throw new RuntimeException(__('auth.identifier_banned'));
        }

        $existingBuyer = User::where('phone', $phone)->first();

        if ($existingBuyer) {
            throw new RuntimeException(
                app()->getLocale() === 'si'
                    ? 'මෙම දුරකථන අංකය දැනටමත් ලියාපදිංචි කර ඇත. කරුණාකර ඔබගේ ගිණුමට ඇතුල්වන්න (Sign In).'
                    : 'This mobile number is already registered. Please sign in to submit your offer.'
            );
        }

        $normalizedNic = $nic ? User::normalizeNic($nic) : '';
        $nicHash = $normalizedNic !== '' ? User::generateNicHash($normalizedNic) : null;

        if ($nicHash && User::where('nic_hash', $nicHash)->exists()) {
            throw new RuntimeException(__('auth.nic_taken'));
        }

        $plainPassword = ! empty($data['password']) ? (string) $data['password'] : Str::random(32);

        $buyer = new User([
            'name' => $data['name'] ?? 'Buyer',
            'phone' => $phone,
            'nic_encrypted' => $normalizedNic,
            'nic_hash' => $nicHash,
            'city' => $data['city'] ?? 'Unknown',
            'district' => $data['district'] ?? ($data['city'] ?? 'Colombo'),
            'consent_version' => 'v1.0',
            'consent_at' => now(),
            'consent_ip' => $ip,
            'last_login_ip' => $ip,
            'password' => \Illuminate\Support\Facades\Hash::make($plainPassword),
        ]);
        $buyer->role = User::ROLE_BUYER;
        $buyer->phone_verified_at = now();
        $buyer->save();
        $isNew = true;

        $locked = User::where('id', $buyer->id)->lockForUpdate()->firstOrFail();

        if ($locked->is_banned) {
            throw new RuntimeException(__('auth.account_banned'));
        }

        if ($isNew) {
            $this->pointsService->grantTrialPoints($locked, $ip, $ua);
            $locked->refresh();
        }

        auth()->login($locked);

        return $locked;
    }

    /**
     * Calculate 7-day average won bid guidance for a crop (Section 12.6).
     */
    public function getSevenDayMarketGuidance(string $cropName): ?float
    {
        $avgWon = DB::table('bids')
            ->join('listings', 'bids.listing_id', '=', 'listings.id')
            ->where('listings.crop_name', $cropName)
            ->where('bids.status', 'won')
            ->where('bids.updated_at', '>=', now()->subDays(7))
            ->avg('bids.bid_amount_per_kg');

        if ($avgWon && $avgWon > 0) {
            return round((float) $avgWon, 2);
        }

        $marketPrice = DB::table('market_prices')
            ->where('crop_name', 'like', "%{$cropName}%")
            ->latest('price_date')
            ->selectRaw('(wholesale_price_min + wholesale_price_max) / 2 as avg_price')
            ->value('avg_price');

        return $marketPrice ? round((float) $marketPrice, 2) : null;
    }

    /**
     * Dispatch transactional WhatsApp messages safely without failing core bidding commits.
     *
     * @param  array<string, mixed>  $metadata
     */
    private function dispatchSafeWhatsApp(string $phone, string $message, array $metadata = []): void
    {
        try {
            app(NotificationGatewayManager::class)->sendWhatsApp($phone, $message, $metadata);
        } catch (\Throwable $e) {
            Log::warning('Transactional WhatsApp dispatch failed: ' . $e->getMessage(), $metadata);
        }
    }
}
