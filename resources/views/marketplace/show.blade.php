@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $isVehicle = $listing->isVehicle();
    $displayTitle = $listing->localizedListingTitle($locale);
    $gallery = $listing->galleryImageUrls();
    $specs = is_array($listing->vehicle_specs) ? $listing->vehicle_specs : [];
    $askingPrice = (float) ($listing->asking_price_rs ?? ($listing->base_price_per_kg ?? 0));
    $seller = $listing->farmer;
    $isVerifiedSeller = (bool) ($seller?->getAttributes()['is_verified'] ?? false);

    $locationLabel = trim(($listing->city ? $listing->city . ', ' : '') . ($listing->district ?? 'Sri Lanka'));
    $defaultSeoSummary = $isVehicle
        ? ($isEn
            ? "{$displayTitle} available in {$locationLabel} on Govipola. View specifications and submit your direct price offer."
            : "{$locationLabel} හි {$displayTitle} — විස්තර බලා ඔබේ මිල යෝජනාව යොමු කරන්න.")
        : ($isEn
            ? "Fresh {$displayTitle} (" . number_format((float) $listing->available_quantity_kg, 0) . " kg) from {$locationLabel}. Submit bulk price offers directly on Govipola."
            : "{$locationLabel} වෙතින් {$displayTitle} (" . number_format((float) $listing->available_quantity_kg, 0) . " kg) — සෘජුවම මිල යෝජනා යොමු කරන්න.");
    $seoSummary = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($listing->description ?: $defaultSeoSummary))), 160);

    $isPublicAvailable = $listing->status === 'open'
        && ($listing->ends_at === null || $listing->ends_at->isFuture())
        && ($isVehicle || (float) $listing->available_quantity_kg > 0);

    $productOffer = [
        '@type' => 'Offer',
        'url' => route('listings.show', $listing),
        'priceCurrency' => 'LKR',
        'availability' => $isPublicAvailable ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'areaServed' => [
            '@type' => 'Place',
            'name' => $locationLabel . ', Sri Lanka',
        ],
    ];
    if ($askingPrice > 0) {
        $productOffer['price'] = number_format($askingPrice, 2, '.', '');
    }
    if ($listing->ends_at && $listing->ends_at->isFuture()) {
        $productOffer['priceValidUntil'] = $listing->ends_at->toDateString();
    }

    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $displayTitle,
        'description' => $seoSummary,
        'image' => $gallery,
        'category' => $isVehicle ? 'Farm Vehicles & Machinery' : ($listing->crop?->name_en ?? $listing->crop_name ?? 'Agricultural Produce'),
        'offers' => $productOffer,
    ];
@endphp

@section('title', $displayTitle . ' (' . $listing->city . ') | Govipola')
@section('meta_description', $seoSummary)
@section('canonical_url', route('listings.show', $listing))
@section('og_type', 'product')
@section('og_image', $gallery[0] ?? asset('images/hero-farmer.jpg'))

@push('head')
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-6 sm:py-10">
        {{-- Breadcrumb Back Link --}}
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('marketplace.index') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 px-3.5 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 shadow-sm hover:border-emerald-500 transition">
                <span>←</span>
                <span>{{ $isEn ? 'Back to Marketplace' : ($isTa ? 'சந்தைக்குத் திரும்பு' : 'වෙළඳපොළට ආපසු') }}</span>
            </a>
            <div class="flex items-center gap-2 text-xs">
                <span
                    class="rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300 px-3 py-1 font-bold border border-emerald-200 dark:border-emerald-800">
                    ● {{ ucfirst($listing->status) }}
                </span>
                @if ($listing->ends_at && $listing->ends_at->isFuture())
                    <span
                        class="rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 px-3 py-1 font-semibold border border-amber-200 dark:border-amber-800">
                        ⏳
                        {{ $isEn ? 'Ends ' . $listing->ends_at->diffForHumans() : 'අවසන් වන්නේ: ' . $listing->ends_at->diffForHumans() }}
                    </span>
                @endif
            </div>
        </div>

        @if ($showSoldBanner)
            <div
                class="mb-6 animate-fade-up rounded-2xl border border-amber-400/50 bg-amber-50 dark:bg-amber-950/40 p-5 shadow-sm">
                <p class="font-display text-lg font-bold text-gray-900 dark:text-amber-200">
                    {{ $isEn ? 'This listing has been closed or sold above your offer.' : 'ස්තූතියි! මෙම දැන්වීම ඔබ යොමු කළ මිලට වඩා වැඩි වටිනාකමකට අලෙවි විය.' }}
                </p>
                <p class="mt-1 text-sm text-gray-700 dark:text-amber-300/80">
                    {{ $isEn ? 'Winning price and buyer identity are never revealed to the public or losing bidders.' : 'ජයග්‍රාහී මිල සහ ගැනුම්කරුගේ තොරතුරු රහසිගතව තබා ඇත.' }}
                </p>
            </div>
        @endif

        @if ($isVehicle)
            {{-- ==================== VEHICLE DETAIL & LIVE BIDS LAYOUT (Image 2) ==================== --}}
            <div class="grid gap-6 lg:grid-cols-12 items-start">
                {{-- Left Column: Mosaic Photos, Asking Price & Spec Table --}}
                <div class="lg:col-span-7 space-y-6" x-data="{
                    images: @js($gallery),
                    activeIdx: 0,
                    lightbox: false,
                    get currentUrl() { return this.images[this.activeIdx] || this.images[0]; },
                    prev() { this.activeIdx = (this.activeIdx - 1 + this.images.length) % this.images.length; },
                    next() { this.activeIdx = (this.activeIdx + 1) % this.images.length; }
                }" @keydown.escape.window="lightbox = false">

                    <div
                        class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200/90 dark:border-gray-700 p-5 sm:p-6 shadow-sm space-y-5">
                        {{-- Mosaic Photo Grid --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div
                                class="{{ count($gallery) > 1 ? 'sm:col-span-2' : 'sm:col-span-3' }} relative aspect-[16/10] overflow-hidden rounded-2xl bg-gray-100 dark:bg-darkbg-950">
                                <img :src="currentUrl" alt="{{ $displayTitle }}" @click="lightbox = true"
                                    class="h-full w-full object-cover cursor-zoom-in transition duration-300">
                            </div>
                            @if (count($gallery) > 1)
                                <div class="grid grid-cols-2 sm:grid-cols-1 gap-2.5">
                                    @foreach (array_slice($gallery, 1, 2) as $thumbIdx => $thumbUrl)
                                        <button type="button" @click="activeIdx = {{ $thumbIdx + 1 }}"
                                            class="relative aspect-[16/10] sm:aspect-auto sm:h-full overflow-hidden rounded-2xl bg-gray-100 dark:bg-darkbg-950 border-2 transition cursor-pointer"
                                            :class="activeIdx === {{ $thumbIdx + 1 }} ? 'border-primary-700' :
                                                'border-transparent hover:border-gray-300'">
                                            <img src="{{ $thumbUrl }}" alt="Thumbnail {{ $thumbIdx + 2 }}"
                                                class="h-full w-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Lightbox Modal --}}
                        <div x-show="lightbox" x-cloak
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-md">
                            <button type="button" @click="lightbox = false"
                                class="absolute top-4 right-4 h-11 w-11 rounded-full bg-white/15 hover:bg-white/25 text-white text-xl font-bold flex items-center justify-center cursor-pointer">✕</button>
                            <div class="relative max-w-4xl w-full flex flex-col items-center">
                                <img :src="currentUrl"
                                    class="max-h-[78vh] w-auto rounded-2xl object-contain shadow-2xl"
                                    alt="{{ $displayTitle }}">
                            </div>
                        </div>

                        {{-- Title, Metadata Line & Badges --}}
                        <div>
                            <h1
                                class="font-display text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                                {{ $displayTitle }}
                            </h1>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                {{ collect([$listing->district, $specs['year'] ?? null, $specs['condition'] ?? null])->filter()->implode(' · ') }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                @if ($isVerifiedSeller)
                                    <span
                                        class="inline-flex items-center rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-3 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                                        {{ __('home.verified_listing') }}
                                    </span>
                                @endif
                                <span
                                    class="inline-flex items-center rounded-full bg-blue-100 dark:bg-blue-900/50 px-3 py-1 text-xs font-bold text-blue-800 dark:text-blue-300">
                                    {{ $listing->crop_name ?: __('home.vehicles_label') }}
                                </span>
                                @if ($listing->is_negotiable)
                                    <span
                                        class="inline-flex items-center rounded-full bg-gray-100 dark:bg-darkbg-900 px-3 py-1 text-xs font-semibold text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                        {{ __('home.negotiable') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Asking Price --}}
                        <div class="pt-1">
                            <div class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ __('home.asking_price') }}</div>
                            <div class="mt-0.5 font-display text-3xl font-extrabold text-gray-900 dark:text-gold-400">
                                Rs. {{ number_format($askingPrice, 0) }}
                            </div>
                        </div>

                        {{-- Key-Value Vehicle Specs Table (Image 2 Style) --}}
                        @php
                            $specLabels = [
                                'brand' => $isEn ? 'Brand' : 'සන්නාමය',
                                'model' => $isEn ? 'Model' : 'මාදිලිය',
                                'horsepower' => $isEn ? 'Horsepower / Engine' : 'එන්ජින් බලය',
                                'drive' => $isEn ? 'Drive' : 'ධාවන පද්ධතිය',
                                'hours_or_mileage' => $isEn ? 'Hours / Mileage' : 'ධාවනය කළ ප්‍රමාණය',
                                'hours' => $isEn ? 'Hours used' : 'භාවිත කළ පැය',
                                'mileage' => $isEn ? 'Mileage' : 'කිලෝමීටර් ගණන',
                                'implements' => $isEn ? 'Implements / Body' : 'අමතර උපාංග',
                                'documents' => $isEn ? 'Documents' : 'ලියකියවිලි',
                            ];
                            $displaySpecs = collect($specs)
                                ->except(['year', 'condition'])
                                ->filter(fn($v) => !empty($v));
                        @endphp
                        @if ($displaySpecs->isNotEmpty())
                            <dl
                                class="divide-y divide-gray-100 dark:divide-gray-700/80 border-t border-gray-100 dark:border-gray-700/80">
                                @foreach ($displaySpecs as $sKey => $sVal)
                                    <div class="py-3 flex items-center justify-between gap-4 text-sm">
                                        <dt class="text-gray-500 dark:text-gray-400 font-medium">
                                            {{ $specLabels[$sKey] ?? ucfirst(str_replace('_', ' ', $sKey)) }}</dt>
                                        <dd class="font-bold text-gray-900 dark:text-white text-right">{{ $sVal }}
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif

                        @if ($listing->description)
                            <p
                                class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed border-t border-gray-100 dark:border-gray-700/80 pt-4">
                                {{ $listing->description }}
                            </p>
                        @endif

                        {{-- Seller Footer + WhatsApp Share --}}
                        <div
                            class="pt-4 border-t border-gray-100 dark:border-gray-700/80 flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-10 w-10 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 flex items-center justify-center font-extrabold text-sm">
                                    {{ mb_substr($seller?->name ?? 'S', 0, 1) }}
                                </div>
                                <div>
                                    <span
                                        class="block text-[11px] text-gray-500 dark:text-gray-400">{{ $isEn ? 'Seller' : 'විකුණුම්කරු' }}</span>
                                    @if (!empty($seller?->shop_slug))
                                        <a href="{{ route('shop.show', $seller->shop_slug) }}"
                                            class="text-sm font-bold text-emerald-700 dark:text-gold-400 hover:underline">
                                            {{ $seller->name }} &rarr;
                                        </a>
                                    @else
                                        <span
                                            class="text-sm font-bold text-gray-900 dark:text-white">{{ $seller?->name ?? 'Verified Seller' }}</span>
                                    @endif
                                </div>
                            </div>

                            @php
                                $shareText =
                                    "Govipola: {$displayTitle} (Rs. " .
                                    number_format($askingPrice, 0) .
                                    " - {$listing->city}): " .
                                    route('listings.show', $listing);
                                $waUrl = 'https://wa.me/?text=' . rawurlencode($shareText);
                            @endphp
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z" />
                                </svg>
                                <span>{{ $isEn ? 'Share on WhatsApp' : 'WhatsApp හරහා බෙදාගන්න' }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Live Bids Card (Image 2 Design) --}}
                <div class="lg:col-span-5 space-y-4">
                    @if ($myLatestBid && $myLatestBid->status === 'won')
                        <div
                            class="rounded-3xl border-2 border-emerald-500 bg-gradient-to-br from-emerald-50 to-green-100/80 dark:from-emerald-950/60 dark:to-darkbg-800 p-5 text-emerald-950 dark:text-emerald-100 shadow-lg space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-3 py-1 text-xs font-extrabold text-white">
                                    🎉 {{ $isEn ? 'Offer Accepted / Won!' : 'මිල යෝජනාව අනුමතයි!' }}
                                </span>
                                <a href="{{ route('bids.my') }}"
                                    class="text-xs font-bold text-emerald-700 dark:text-gold-400 hover:underline">{{ $isEn ? 'My Offers →' : 'මගේ මිල යෝජනා →' }}</a>
                            </div>
                            <p class="text-sm font-bold">
                                {{ $isEn ? 'Your offer of Rs. ' . number_format((float) $myLatestBid->bid_amount_per_kg, 0) . ' was accepted!' : 'රු. ' . number_format((float) $myLatestBid->bid_amount_per_kg, 0) . ' සඳහා ඔබේ මිල යෝජනාව අනුමත කර ඇත!' }}
                            </p>
                            @if ($seller?->phone)
                                <a href="tel:{{ $seller->phone }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-extrabold text-white shadow">
                                    📞 {{ $seller->name }}: {{ $seller->phone }}
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200/90 dark:border-gray-700 p-5 sm:p-6 shadow-sm space-y-5"
                        @if ($listing->isOpen() && !$isOwner) x-data="vehicleBidWidget({ asking: {{ $askingPrice }}, initialBid: {{ (float) ($myBid['bid_amount_per_kg'] ?? 0) }} })" @endif>
                        <div>
                            <h2 class="font-display text-lg sm:text-xl font-extrabold text-gray-900 dark:text-white">
                                {{ $isEn ? 'Live offers' : ($isTa ? 'நேரடி விலை முன்மொழிவுகள்' : 'සජීවී මිල යෝජනා (Live offers)') }}
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                {{ $isEn ? 'Prices of other buyers are hidden.' : 'අනෙකුත් ගැනුම්කරුවන්ගේ මිල ගණන් රහසිගතව පවතී.' }}
                            </p>
                        </div>

                        {{-- Stacked Semi-Blind Live Bids List --}}
                        <div class="space-y-2.5">
                            @forelse($leaderboard as $row)
                                @if ($row['is_self'])
                                    <div
                                        class="rounded-2xl border border-blue-200 dark:border-blue-800 bg-blue-50/90 dark:bg-blue-950/40 px-4 py-3 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span
                                                class="text-sm font-bold text-blue-700 dark:text-blue-300 shrink-0">#{{ $row['rank'] }}</span>
                                            <div class="min-w-0">
                                                <div class="text-sm font-extrabold text-blue-800 dark:text-blue-200">You
                                                </div>
                                                @if (!empty($row['percentage_of_asking']))
                                                    <div class="text-xs font-semibold text-blue-600 dark:text-blue-300">
                                                        {{ $row['percentage_of_asking'] }}% of asking</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div
                                            class="text-sm sm:text-base font-extrabold text-blue-700 dark:text-blue-300 whitespace-nowrap">
                                            Rs. {{ number_format((float) $row['bid_amount_per_kg'], 0) }}
                                        </div>
                                    </div>
                                @else
                                    <div
                                        class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-darkbg-900/70 px-4 py-3 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span
                                                class="text-sm font-semibold text-gray-500 dark:text-gray-400 shrink-0">#{{ $row['rank'] }}</span>
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-gray-900 dark:text-white truncate">
                                                    {{ $row['buyer_display'] }}</div>
                                                @if ($isOwner && !empty($row['phone']))
                                                    <div class="text-xs font-mono text-emerald-700 dark:text-gold-400">
                                                        {{ $row['phone'] }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if ($isOwner)
                                                <span class="text-sm font-extrabold text-gray-900 dark:text-gold-400">Rs.
                                                    {{ number_format((float) $row['bid_amount_per_kg'], 0) }}</span>
                                                @if ($row['can_accept'])
                                                    <form method="POST"
                                                        action="{{ route('bids.accept', [$listing, $row['bid_id']]) }}"
                                                        class="inline">
                                                        @csrf
                                                        <button
                                                            class="rounded-xl bg-primary-700 hover:bg-primary-800 px-3 py-1.5 text-xs font-bold text-white shadow-xs cursor-pointer">Accept</button>
                                                    </form>
                                                @endif
                                            @else
                                                <span
                                                    class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $row['bid_amount_display'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <div
                                    class="rounded-2xl border border-dashed border-gray-200 dark:border-gray-700 p-5 text-center text-xs text-gray-500 dark:text-gray-400">
                                    {{ $isEn ? 'No offers submitted yet — be the first to submit your price!' : 'තවමත් මිල යෝජනා නොමැත — පළමු මිල යෝජනාව ඔබ යොමු කරන්න!' }}
                                </div>
                            @endforelse
                        </div>

                        @if ($myBid)
                            <p
                                class="text-xs font-semibold {{ $myRank === 1 ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-700 dark:text-gray-300' }}">
                                @if ($myRank === 1)
                                    {{ $isEn ? 'You are #1 — currently holding the leading offer.' : 'ඔබ දැනට #1 මුල් ස්ථානයේ සිටී.' }}
                                @else
                                    {{ $isEn ? "You are #{$myRank}. Raise your offer to move to #1." : "ඔබ #{$myRank} ස්ථානයේ සිටී. #1 ස්ථානයට යාමට ඔබේ මිල වැඩි කරන්න." }}
                                @endif
                            </p>
                        @endif

                        @if ($listing->isOpen() && !$isOwner)
                            <form method="POST" action="{{ route('bids.store', $listing) }}"
                                class="space-y-3 pt-2 border-t border-gray-100 dark:border-gray-700" x-ref="bidForm"
                                @submit="handleSubmit($event)">
                                @csrf
                                <input type="hidden" name="requested_quantity_kg" value="1">
                                <input type="hidden" name="confirm_high_price" :value="confirmedHighPrice ? '1' : ''">

                                <div class="hidden honeypot-field" style="display: none !important;" aria-hidden="true">
                                    <label>Website<input type="text" name="website" tabindex="-1"
                                            autocomplete="off"></label>
                                    <label>Company<input type="text" name="company_url" tabindex="-1"
                                            autocomplete="off"></label>
                                </div>

                                @guest
                                    <div
                                        class="space-y-2 p-3.5 rounded-2xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200 dark:border-gray-700">
                                        <div class="flex items-center justify-between gap-2">
                                            <p
                                                class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                {{ $isEn ? 'New Buyer Quick Account' : 'නව ගැනුම්කරුගේ විස්තර' }}</p>
                                            <a href="{{ route('login') }}"
                                                class="text-[11px] font-bold text-primary-700 dark:text-gold-400 hover:underline">
                                                {{ $isEn ? 'Have an account? Sign In' : 'ගිණුමක් තිබේද? ඇතුල්වන්න' }}
                                            </a>
                                        </div>
                                        <input type="text" name="name" value="{{ old('name') }}"
                                            placeholder="{{ $isEn ? 'Full name' : 'සම්පූර්ණ නම' }}"
                                            class="input-field !text-sm" required>
                                        <div>
                                            <input type="tel" name="phone" value="{{ old('phone') }}"
                                                placeholder="{{ $isEn ? 'Mobile 07XXXXXXXX' : 'ජංගම දුරකථන අංකය (07XXXXXXXX)' }}"
                                                class="input-field !text-sm @error('phone') border-red-500 ring-1 ring-red-500 @enderror"
                                                required>
                                            @error('phone')
                                                <p class="mt-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                                                    {{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <input type="text" name="nic" value="{{ old('nic') }}"
                                                placeholder="NIC Number"
                                                class="input-field !text-sm @error('nic') border-red-500 ring-1 ring-red-500 @enderror"
                                                required>
                                            @error('nic')
                                                <p class="mt-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                                                    {{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <input type="password" name="password" minlength="8"
                                                autocomplete="new-password"
                                                placeholder="{{ $isEn ? 'Create Password (min 8 chars)' : 'මුරපදයක් සාදන්න (අවම අකුරු 8)' }}"
                                                class="input-field !text-sm @error('password') border-red-500 ring-1 ring-red-500 @enderror"
                                                required>
                                            @error('password')
                                                <p class="mt-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                                                    {{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="text" name="city" value="{{ old('city') }}"
                                                placeholder="{{ $isEn ? 'City' : 'නගරය' }}" class="input-field !text-sm"
                                                required>
                                            <input type="text" name="district" value="{{ old('district') }}"
                                                placeholder="{{ $isEn ? 'District' : 'දිස්ත්‍රික්කය' }}"
                                                class="input-field !text-sm">
                                        </div>
                                    </div>
                                @endguest

                                <div>
                                    <label for="vehicle-bid-input"
                                        class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                        {{ $isEn ? 'Your Price Offer (Rs.)' : 'ඔබේ මිල (රු.)' }}
                                    </label>
                                    <input id="vehicle-bid-input" type="number" step="1" min="1000"
                                        max="99999999" name="bid_amount_per_kg" x-model="bidAmount"
                                        value="{{ old('bid_amount_per_kg', $myBid['bid_amount_per_kg'] ?? '') }}"
                                        placeholder="{{ $askingPrice > 0 ? number_format($askingPrice * 0.95, 0, '.', '') : '5450000' }}"
                                        class="input-field font-mono text-base font-bold" required>
                                    <p x-show="hasPct" x-text="pctText"
                                        class="mt-1.5 text-xs font-medium text-gray-600 dark:text-gray-300"></p>
                                </div>

                                <button type="submit"
                                    class="w-full min-h-[44px] rounded-xl border border-gray-300 dark:border-gray-600 bg-primary-700 hover:bg-primary-800 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                                    {{ $myBid ? ($isEn ? 'Update your price' : 'ඔබේ මිල යාවත්කාලීන කරන්න') : ($isEn ? 'Submit your price' : 'ඔබේ මිල යොමු කරන්න') }}
                                </button>

                                <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                                    {{ $isEn ? 'Costs 1 Point (Rs. 1.50) per active price offer. Competitor prices remain hidden.' : 'මිල යෝජනාවක් යොමු කිරීමට ලකුණු 1ක් (රු. 1.50) වැයවේ. අනෙකුත් මිල ගණන් රහසිගතයි.' }}
                                </p>
                            </form>

                            {{-- Anti-typo confirmation modal --}}
                            <div x-show="showConfirmModal" x-cloak
                                class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm">
                                <div
                                    class="w-full max-w-md rounded-2xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 p-6 shadow-2xl text-gray-900 dark:text-white">
                                    <h3 class="font-display text-lg font-bold text-amber-600">⚠️
                                        {{ $isEn ? 'Confirm High Offer Amount' : 'මිල තහවුරු කිරීම' }}</h3>
                                    <p class="mt-2 text-sm text-gray-700 dark:text-gray-200">
                                        {{ $isEn ? 'Your offer is more than 3x the asking price. Please confirm this is not a typo.' : 'ඔබ ඇතුළත් කළ මිල අපේක්ෂිත මිල මෙන් 3 ගුණයකට වඩා වැඩියි. මෙය නිවැරදිද?' }}
                                    </p>
                                    <div class="mt-5 flex justify-end gap-3">
                                        <button type="button" @click="showConfirmModal = false"
                                            class="btn-secondary !text-xs !py-2">Edit</button>
                                        <button type="button" @click="confirmAndSubmit()"
                                            class="btn-primary !text-xs !py-2">Confirm</button>
                                    </div>
                                </div>
                            </div>
                        @elseif($isOwner && $listing->isOpen() && !empty($bumpState))
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700">
                                <x-listing-bump-panel :listing="$listing" :bump-state="$bumpState" />
                            </div>
                        @endif
                    </div>

                    <x-ad-slot slot-key="listing_sidebar_card" page-type="listing_sidebar" :crop="$listing->crop_name"
                        :district="$listing->district" />
                </div>
            </div>
        @else
            {{-- ==================== EXISTING PRODUCE DETAIL & SEMI-BLIND BIDDING LAYOUT ==================== --}}
            <div class="grid gap-8 lg:grid-cols-5 items-start">
                <div class="lg:col-span-3 space-y-6" x-data="{
                    images: @js($gallery),
                    activeIdx: 0,
                    lightbox: false,
                    get currentUrl() { return this.images[this.activeIdx] || this.images[0]; },
                    prev() { this.activeIdx = (this.activeIdx - 1 + this.images.length) % this.images.length; },
                    next() { this.activeIdx = (this.activeIdx + 1) % this.images.length; }
                }" @keydown.escape.window="lightbox = false"
                    @keydown.left.window="if (lightbox && images.length > 1) prev()"
                    @keydown.right.window="if (lightbox && images.length > 1) next()">

                    <div
                        class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#122618] via-[#0d1c11] to-[#08120b] border border-emerald-900/40 shadow-2xl">
                        <div class="relative aspect-[16/10] sm:aspect-[16/10]">
                            <img :src="currentUrl" alt="{{ $displayTitle }}" @click="lightbox = true"
                                :class="currentUrl.endsWith('.svg') ? 'object-contain p-8' : 'object-cover'"
                                class="h-full w-full cursor-zoom-in transition duration-300">

                            <div class="absolute left-3 top-3 flex flex-wrap items-center gap-2 z-10">
                                <span
                                    class="rounded-full bg-black/65 px-3 py-1 text-xs font-bold text-white backdrop-blur-md border border-white/15 shadow">
                                    📷 <span x-text="(activeIdx + 1) + ' / ' + images.length"></span>
                                </span>
                                <button type="button" @click="lightbox = true"
                                    class="rounded-full bg-black/65 hover:bg-black/85 px-2.5 py-1 text-xs font-semibold text-gold-400 backdrop-blur-md border border-white/15 shadow transition cursor-pointer"
                                    title="Full Screen">
                                    🔍 {{ $isEn ? 'Zoom' : 'විශාල කරන්න' }}
                                </button>
                            </div>

                            <div class="absolute right-3 top-3 flex flex-col items-end gap-1.5 z-10 pointer-events-none">
                                <span
                                    class="rounded-full bg-emerald-600/95 px-3 py-1 text-xs font-extrabold uppercase text-white backdrop-blur border border-emerald-400/50 shadow-lg">
                                    Grade {{ $listing->quality_grade ?? 'A' }}
                                </span>
                                @if ($listing->is_organic)
                                    <span
                                        class="rounded-full bg-emerald-700/95 px-3 py-0.5 text-[11px] font-bold text-white shadow backdrop-blur border border-white/20">
                                        🌿 {{ $isEn ? 'Organic' : 'කාබනික (Organic)' }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <template x-if="images.length > 1">
                            <div
                                class="bg-black/50 backdrop-blur-md border-t border-white/10 px-4 py-3 flex items-center gap-3 overflow-x-auto">
                                <template x-for="(imgUrl, idx) in images" :key="idx">
                                    <button type="button" @click="activeIdx = idx"
                                        :class="activeIdx === idx ?
                                            'ring-2 ring-gold-400 border-gold-400 scale-105 opacity-100' :
                                            'border-white/20 opacity-60 hover:opacity-100'"
                                        class="relative h-16 w-22 sm:h-18 sm:w-24 shrink-0 overflow-hidden rounded-xl border-2 bg-soil-950 transition-all cursor-pointer">
                                        <img :src="imgUrl" class="h-full w-full object-cover"
                                            :alt="'Photo ' + (idx + 1)">
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div x-show="lightbox" x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-md">
                        <button type="button" @click="lightbox = false"
                            class="absolute top-4 right-4 h-11 w-11 rounded-full bg-white/15 hover:bg-white/25 text-white text-xl font-bold flex items-center justify-center cursor-pointer">✕</button>
                        <div class="relative max-w-4xl w-full flex flex-col items-center">
                            <img :src="currentUrl" class="max-h-[78vh] w-auto rounded-2xl object-contain shadow-2xl"
                                alt="{{ $displayTitle }}">
                        </div>
                    </div>

                    <div
                        class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200/80 dark:border-emerald-900/40 p-6 sm:p-7 shadow-lg">
                        <div
                            class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">
                            <span>📍 {{ $listing->district }} · {{ $listing->city }}</span>
                        </div>

                        <h1
                            class="mt-2 font-display text-3xl sm:text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                            {{ $displayTitle }}
                        </h1>

                        @if ($listing->description)
                            <p class="mt-3 text-sm sm:text-base text-gray-600 dark:text-gray-300 leading-relaxed">
                                {{ $listing->description }}
                            </p>
                        @endif

                        <dl class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-4">
                            <div
                                class="rounded-2xl bg-emerald-50/70 dark:bg-darkbg-900 border border-emerald-200/70 dark:border-emerald-800/40 p-3.5">
                                <dt
                                    class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-400">
                                    {{ $isEn ? 'Available' : 'පවතින ප්‍රමාණය' }}
                                </dt>
                                <dd class="mt-1 font-display text-lg font-extrabold text-gray-900 dark:text-white">
                                    {{ number_format((float) $listing->available_quantity_kg, 0) }} kg
                                </dd>
                            </div>
                            <div
                                class="rounded-2xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200/80 dark:border-gray-700/70 p-3.5">
                                <dt
                                    class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    {{ $isEn ? 'Selling Mode' : 'විකිණුම් ක්‍රමය' }}
                                </dt>
                                <dd class="mt-1 font-display text-base font-bold text-gray-900 dark:text-white">
                                    {{ $listing->selling_mode === 'full_only' ? ($isEn ? 'Full lot only' : 'සම්පූර්ණ තොගය') : ($isEn ? 'Partial OK' : 'කොටස් වශයෙන්') }}
                                </dd>
                            </div>
                            <div
                                class="rounded-2xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200/80 dark:border-gray-700/70 p-3.5">
                                <dt
                                    class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    {{ $isEn ? 'Min Order' : 'අවම ඇණවුම' }}
                                </dt>
                                <dd class="mt-1 font-display text-lg font-extrabold text-gray-900 dark:text-white">
                                    {{ number_format((float) $listing->min_order_kg, 0) }} kg
                                </dd>
                            </div>
                            <div
                                class="rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/40 p-3.5">
                                <dt
                                    class="text-[11px] font-semibold uppercase tracking-wider text-amber-800 dark:text-amber-400">
                                    {{ $isEn ? 'Quality' : 'තත්ත්වය' }}
                                </dt>
                                <dd class="mt-1 font-display text-lg font-extrabold text-gray-900 dark:text-gold-400">
                                    Grade {{ $listing->quality_grade ?? 'A' }}
                                </dd>
                            </div>
                        </dl>

                        <div
                            class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 dark:border-gray-700/80 pt-5">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-10 w-10 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-800 dark:text-emerald-300 flex items-center justify-center font-extrabold text-sm">
                                    {{ mb_substr($seller?->name ?? 'F', 0, 1) }}
                                </div>
                                <div>
                                    <span
                                        class="block text-[11px] text-gray-500 dark:text-gray-400">{{ $isEn ? 'Farmer Shop' : 'ගොවි වෙළඳසැල' }}</span>
                                    @if (!empty($seller?->shop_slug))
                                        <a href="{{ route('shop.show', $seller->shop_slug) }}"
                                            class="text-sm font-bold text-emerald-700 dark:text-gold-400 hover:underline">
                                            {{ $seller->name }} →
                                        </a>
                                    @else
                                        <span
                                            class="text-sm font-bold text-gray-900 dark:text-white">{{ $seller?->name ?? 'Verified Farmer' }}</span>
                                    @endif
                                </div>
                            </div>

                            @php
                                $shareText =
                                    "Govipola Marketplace: {$displayTitle} (" .
                                    number_format((float) $listing->available_quantity_kg, 0) .
                                    " kg - {$listing->city}): " .
                                    route('listings.show', $listing);
                                $waUrl = 'https://wa.me/?text=' . rawurlencode($shareText);
                            @endphp
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-md transition">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z" />
                                </svg>
                                {{ $isEn ? 'Share on WhatsApp' : 'WhatsApp හරහා බෙදාගන්න' }}
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Place Your Bid Card (Produce) --}}
                <div class="lg:col-span-2 space-y-4">
                    @if ($myLatestBid && $myLatestBid->status === 'won')
                        <div
                            class="rounded-3xl border-2 border-emerald-500 bg-gradient-to-br from-emerald-50 to-green-100/80 dark:from-emerald-950/60 dark:to-darkbg-800 p-5 text-emerald-950 dark:text-emerald-100 shadow-lg space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-3 py-1 text-xs font-extrabold text-white">
                                    🎉 {{ $isEn ? 'Offer Approved / Won!' : 'මිල යෝජනාව අනුමතයි!' }}
                                </span>
                                <a href="{{ route('bids.my') }}"
                                    class="text-xs font-bold text-emerald-700 dark:text-gold-400 hover:underline">
                                    {{ $isEn ? 'All My Offers →' : 'මගේ මිල යෝජනා →' }}
                                </a>
                            </div>
                            <p class="text-sm font-bold">
                                {{ $isEn ? 'Your offer of Rs. ' . number_format((float) $myLatestBid->bid_amount_per_kg, 2) . '/kg (' . number_format((float) $myLatestBid->requested_quantity_kg, 0) . ' kg) was accepted!' : 'රු. ' . number_format((float) $myLatestBid->bid_amount_per_kg, 2) . '/kg (' . number_format((float) $myLatestBid->requested_quantity_kg, 0) . ' kg) සඳහා ඔබේ මිල යෝජනාව අනුමත කර ඇත!' }}
                            </p>
                            @if ($seller?->phone)
                                <div class="pt-1 flex flex-wrap items-center gap-2">
                                    <a href="tel:{{ $seller->phone }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-extrabold text-white shadow">
                                        📞 {{ $seller->name }}: {{ $seller->phone }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    @elseif($myLatestBid && $myLatestBid->status === 'lost')
                        <div
                            class="rounded-2xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-darkbg-800 p-4 text-xs font-semibold text-gray-700 dark:text-gray-300 flex items-center justify-between gap-2">
                            <span>🔴
                                {{ $isEn ? 'Your offer ended — harvest was closed or sold to another offer.' : 'ඔබ යොමු කළ මිල යෝජනාව අවසන් වී ඇත (වෙනත් ඉහළ මිල යෝජනාවකට අවසන් විය).' }}</span>
                            <a href="{{ route('bids.my') }}"
                                class="text-emerald-700 dark:text-gold-400 font-bold hover:underline shrink-0">{{ $isEn ? 'My Offers →' : 'මගේ මිල යෝජනා →' }}</a>
                        </div>
                    @endif

                    @if ($listing->isOpen() && !$isOwner)
                        <div class="overflow-hidden rounded-3xl bg-white dark:bg-darkbg-800 shadow-2xl border border-gray-200/80 dark:border-emerald-900/50"
                            x-data="bidCalculator({{ (float) $listing->available_quantity_kg }}, {{ (float) $listing->min_order_kg }}, '{{ $listing->selling_mode }}', {{ (float) ($myBid['bid_amount_per_kg'] ?? 0) }}, {{ (float) ($listing->base_price_per_kg ?? 0) }}, {{ (float) ($myBid['requested_quantity_kg'] ?? 0) }})">

                            <div class="bg-gradient-to-r from-[#0e3813] to-[#1b5e20] p-5 text-white">
                                <div class="flex items-center justify-between">
                                    <h2 class="font-display text-xl font-extrabold">
                                        {{ $isEn ? 'Submit Your Price' : ($isTa ? 'உங்கள் விலையை முன்மொழியுங்கள்' : 'ඔබේ මිල යොමු කරන්න') }}
                                    </h2>
                                    <span
                                        class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold text-gold-400 border border-white/20">🔒
                                        Semi-Blind</span>
                                </div>
                                <p class="mt-1 text-xs text-emerald-100/90">
                                    {{ $isEn ? 'Costs 1 Point (Rs. 1.50). No minimum price — competitor offers stay strictly masked.' : 'මිල යෝජනාවක් සඳහා ලකුණු 1ක් (රු. 1.50) වැයවේ. අනෙකුත් මිල ගණන් රහසිගතව පවතී.' }}
                                </p>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                @if (!empty($sevenDayPrice))
                                    <div
                                        class="flex items-center justify-between rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 px-3.5 py-2.5 text-xs">
                                        <span class="font-medium text-emerald-900 dark:text-emerald-300">
                                            📊 {{ $isEn ? '7-Day Market Avg:' : 'පසුගිය දින 7 සාමාන්‍ය මිල:' }}
                                        </span>
                                        <span class="font-mono font-extrabold text-emerald-800 dark:text-gold-400">
                                            Rs. {{ number_format($sevenDayPrice, 2) }} / kg
                                        </span>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('bids.store', $listing) }}" class="space-y-4"
                                    x-ref="bidForm" @submit="handleSubmit($event)">
                                    @csrf
                                    <input type="hidden" name="confirm_high_price"
                                        :value="confirmedHighPrice ? '1' : ''">

                                    <div class="hidden honeypot-field" style="display: none !important;"
                                        aria-hidden="true">
                                        <label>Website<input type="text" name="website" tabindex="-1"
                                                autocomplete="off"></label>
                                        <label>Company<input type="text" name="company_url" tabindex="-1"
                                                autocomplete="off"></label>
                                    </div>

                                    @guest
                                        <div
                                            class="space-y-2.5 p-3.5 rounded-2xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200 dark:border-gray-700">
                                            <div class="flex items-center justify-between gap-2">
                                                <p
                                                    class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                    {{ $isEn ? 'New Buyer Quick Account' : 'නව ගැනුම්කරුගේ විස්තර' }}</p>
                                                <a href="{{ route('login') }}"
                                                    class="text-[11px] font-bold text-primary-700 dark:text-gold-400 hover:underline">
                                                    {{ $isEn ? 'Have an account? Sign In' : 'ගිණුමක් තිබේද? ඇතුල්වන්න' }}
                                                </a>
                                            </div>
                                            <input type="text" name="name" value="{{ old('name') }}"
                                                placeholder="{{ $isEn ? 'Full name' : 'සම්පූර්ණ නම' }}"
                                                class="input-field !text-sm" required>
                                            <div>
                                                <input type="tel" name="phone" value="{{ old('phone') }}"
                                                    placeholder="{{ $isEn ? 'Mobile 07XXXXXXXX' : 'ජංගම දුරකථන අංකය (07XXXXXXXX)' }}"
                                                    class="input-field !text-sm @error('phone') border-red-500 ring-1 ring-red-500 @enderror"
                                                    required>
                                                @error('phone')
                                                    <p class="mt-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                                                        {{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div>
                                                <input type="text" name="nic" value="{{ old('nic') }}"
                                                    placeholder="NIC Number"
                                                    class="input-field !text-sm @error('nic') border-red-500 ring-1 ring-red-500 @enderror"
                                                    required>
                                                @error('nic')
                                                    <p class="mt-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                                                        {{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div>
                                                <input type="password" name="password" minlength="8"
                                                    autocomplete="new-password"
                                                    placeholder="{{ $isEn ? 'Create Password (min 8 chars)' : 'මුරපදයක් සාදන්න (අවම අකුරු 8)' }}"
                                                    class="input-field !text-sm @error('password') border-red-500 ring-1 ring-red-500 @enderror"
                                                    required>
                                                @error('password')
                                                    <p class="mt-1 text-[11px] font-bold text-red-600 dark:text-red-400">
                                                        {{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <input type="text" name="city" value="{{ old('city') }}"
                                                    placeholder="{{ $isEn ? 'City' : 'නගරය' }}" class="input-field !text-sm"
                                                    required>
                                                <input type="text" name="district" value="{{ old('district') }}"
                                                    placeholder="{{ $isEn ? 'District' : 'දිස්ත්‍රික්කය' }}"
                                                    class="input-field !text-sm">
                                            </div>
                                        </div>
                                    @endguest

                                    <div>
                                        <label
                                            class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            {{ $isEn ? 'Price per kg (LKR)' : 'කිලෝවකට ඔබේ මිල (LKR)' }}
                                        </label>
                                        <div class="relative mt-1">
                                            <span
                                                class="pointer-events-none absolute left-3.5 top-3 text-xs font-bold text-gray-400">Rs.</span>
                                            <input type="number" step="0.01" min="0.01" name="bid_amount_per_kg"
                                                x-model="price" value="{{ old('bid_amount_per_kg') }}"
                                                placeholder="150.00" class="input-field pl-10 font-mono font-bold"
                                                required>
                                        </div>
                                    </div>

                                    <div>
                                        <label
                                            class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            {{ $isEn ? 'Quantity (kg)' : 'අවශ්‍ය ප්‍රමාණය (kg)' }}
                                        </label>
                                        @if ($listing->selling_mode === 'full_only')
                                            <input type="number" name="requested_quantity_kg"
                                                value="{{ (float) $listing->available_quantity_kg }}" readonly
                                                class="input-field mt-1 bg-gray-100 dark:bg-darkbg-900 font-mono font-bold text-gray-700 dark:text-gray-300 cursor-not-allowed">
                                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ $isEn ? 'Full lot only — entire available quantity.' : 'සම්පූර්ණ තොගයම සඳහා ඔබේ මිල යොමු කළ යුතුය.' }}
                                            </p>
                                        @else
                                            <input type="number" step="0.01" name="requested_quantity_kg"
                                                x-model="qty" min="{{ (float) $listing->min_order_kg }}"
                                                max="{{ (float) $listing->available_quantity_kg }}"
                                                class="input-field mt-1 font-mono font-bold" required>
                                        @endif
                                    </div>

                                    <div
                                        class="rounded-2xl bg-gradient-to-r from-[#0e3813] to-[#142318] border border-emerald-500/30 px-4 py-3.5 text-white shadow-inner">
                                        <p class="text-[11px] uppercase tracking-wider text-emerald-200 font-semibold">
                                            {{ $isEn ? 'Estimated Total Deal Value' : 'ඇස්තමේන්තුගත මුළු වටිනාකම' }}</p>
                                        <p class="font-display text-2xl font-black text-gold-400 mt-0.5">Rs. <span
                                                x-text="total">0.00</span></p>
                                    </div>

                                    @auth
                                        <div
                                            class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-300 px-1">
                                            <span>{{ $isEn ? 'Available Balance:' : 'ඔබේ ශේෂය:' }} <strong
                                                    class="text-emerald-700 dark:text-gold-400">{{ auth()->user()->pointsBalance() }}
                                                    {{ __('points.label') }}</strong></span>
                                            <a href="{{ route('points.index') }}"
                                                class="text-emerald-700 dark:text-emerald-400 font-bold hover:underline">+
                                                {{ __('points.buy_points') }}</a>
                                        </div>
                                    @endauth

                                    <button type="submit"
                                        class="btn-primary w-full !py-3 !text-sm font-extrabold shadow-lg cursor-pointer"
                                        :disabled="!validQty">
                                        @if ($myBid)
                                            🔄 {{ $isEn ? 'Update Your Price' : 'ඔබේ මිල යාවත්කාලීන කරන්න' }}
                                        @else
                                            🚀 {{ $isEn ? 'Submit Your Price' : 'ඔබේ මිල යොමු කරන්න' }}
                                        @endif
                                    </button>
                                </form>
                            </div>

                            <div x-show="showConfirmModal" x-cloak
                                class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm">
                                <div
                                    class="w-full max-w-md rounded-2xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-700 p-6 shadow-2xl text-gray-900 dark:text-white animate-fade-up">
                                    <div class="flex items-center gap-3 text-amber-500 mb-4">
                                        <span class="text-3xl">⚠️</span>
                                        <h3 class="font-display text-lg font-bold">
                                            {{ $isEn ? 'Confirm High Offer Price' : 'මිල තහවුරු කිරීම' }}</h3>
                                    </div>
                                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200 leading-relaxed">
                                        {{ $isEn ? 'Your entered price is more than 3x the reference market price. Please verify this is not a typo.' : '⚠️ ඔබ ඇතුළත් කළ මිල සාමාන්‍ය මිලට වඩා ඉතා වැඩියි. මෙය නිවැරදිද?' }}
                                    </p>
                                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                        Your offer: <strong class="text-gold-400">Rs. <span
                                                x-text="price"></span>/kg</strong>
                                    </p>
                                    <div class="mt-6 flex justify-end gap-3">
                                        <button type="button" @click="showConfirmModal = false"
                                            class="btn-secondary !text-xs !py-2">
                                            {{ $isEn ? 'Edit Price' : 'නැත, නැවත සකසන්න' }}
                                        </button>
                                        <button type="button" @click="confirmAndSubmit()"
                                            class="btn-gold !text-xs !py-2">
                                            {{ $isEn ? 'Yes, Confirm Offer' : 'ඔව්, තහවුරු කරන්න' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @elseif($isOwner)
                        <div
                            class="rounded-3xl bg-gradient-to-br from-[#0e3813] to-[#142318] border border-emerald-500/30 p-6 text-white shadow-2xl">
                            <span
                                class="inline-block rounded-full bg-gold-500/20 px-3 py-1 text-[11px] font-bold text-gold-400 border border-gold-500/30">👨‍🌾
                                Farmer Owner View</span>
                            <h2 class="mt-3 font-display text-xl font-extrabold text-white">
                                {{ $isEn ? 'You own this listing' : 'මෙය ඔබේ අස්වනු දැන්වීමයි' }}</h2>
                            <p class="mt-2 text-xs sm:text-sm text-emerald-100/80 leading-relaxed">
                                {{ $isEn ? 'All unmasked offers and buyer phone numbers appear in the leaderboard below. Open your Farmer Desk for boosts and full controls.' : 'සියලුම සැබෑ මිල යෝජනා පහත වගුවේ දිස්වේ. වැඩි විස්තර සඳහා ගොවි පුවරුව වෙත යන්න.' }}
                            </p>
                            @if ($listing->isOpen() && !empty($bumpState))
                                <x-listing-bump-panel :listing="$listing" :bump-state="$bumpState" />
                            @endif
                            <a href="{{ route('farmer.dashboard') }}"
                                class="btn-gold mt-5 w-full !text-xs !py-2.5">{{ $isEn ? 'Open Farmer Desk →' : 'ගොවි පුවරුව විවෘත කරන්න →' }}</a>
                        </div>
                    @endif

                    @php $boardCount = count($leaderboard); @endphp
                    @if ($myBid && $myRank > 1)
                        <div
                            class="rounded-2xl border border-amber-400/50 bg-amber-50 dark:bg-amber-950/40 p-4 text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200 shadow space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span>⚡
                                    {{ $isEn ? "Rank #{$myRank} of {$boardCount} active offers" : "සක්‍රිය මිල යෝජනා {$boardCount} න් #{$myRank} වන ස්ථානයේ" }}</span>
                                <a href="{{ route('bids.my') }}"
                                    class="text-xs font-bold underline shrink-0">{{ $isEn ? 'My Offers →' : 'මගේ මිල යෝජනා →' }}</a>
                            </div>
                            <p class="text-xs font-normal">
                                {{ $isEn ? 'Increase your price above to climb to #1 — competitor prices remain masked.' : 'ඔබට ඉදිරියෙන් මිල යෝජනා ' . ($myRank - 1) . 'ක් ඇත. #1 ස්ථානයට පැමිණීමට ඔබේ මිල වැඩි කරන්න.' }}
                            </p>
                        </div>
                    @elseif($myBid && $myRank === 1)
                        <div
                            class="rounded-2xl border border-emerald-500/50 bg-emerald-50 dark:bg-emerald-950/40 p-4 text-xs sm:text-sm font-semibold text-emerald-900 dark:text-emerald-200 shadow space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span>🏆
                                    {{ $isEn ? "You are #1 of {$boardCount}!" : "මිල යෝජනා {$boardCount} න් ඔබ #1 මුල් ස්ථානයේ!" }}</span>
                                <a href="{{ route('bids.my') }}"
                                    class="text-xs font-bold underline shrink-0">{{ $isEn ? 'My Offers →' : 'මගේ මිල යෝජනා →' }}</a>
                            </div>
                            <p class="text-xs font-normal">
                                {{ $isEn ? 'Waiting for the farmer to accept your leading offer.' : 'ගොවියාගේ අනුමැතිය අපේක්ෂාවෙන් පවතී.' }}
                            </p>
                        </div>
                    @endif
                    <x-ad-slot slot-key="listing_sidebar_card" page-type="listing_sidebar" :crop="$listing->crop_name"
                        :district="$listing->district" />
                </div>
            </div>
        @endif

        {{-- Semi-blind Leaderboard Table (Shown for Produce or for Vehicle Owners) --}}
        @if (!$isVehicle || $isOwner)
            <section class="mt-10">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="font-display text-2xl font-extrabold text-gray-900 dark:text-white">
                            {{ $isEn ? 'Live Ranked Offers' : ($isTa ? 'நேரடி விலை தரவரிசை' : 'සජීවී ශ්‍රේණිගත මිල යෝජනා පුවරුව') }}
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                            {{ $isVehicle
                                ? ($isEn
                                    ? 'Ordered by offer amount. Competitor prices stay strictly masked 🔒'
                                    : 'මිල යෝජනාව අනුව ශ්‍රේණිගත කෙරේ.')
                                : ($isEn
                                    ? 'Ordered by price/kg, then quantity. Competitor prices stay strictly masked 🔒'
                                    : 'මිල සහ ප්‍රමාණය අනුව ශ්‍රේණිගත කෙරේ. අනෙකුත් මිල ගණන් රහසිගතයි 🔒') }}
                        </p>
                    </div>
                </div>

                <div
                    class="overflow-x-auto rounded-3xl bg-white dark:bg-darkbg-800 shadow-lg border border-gray-200/80 dark:border-emerald-900/40">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#0e3813] text-white">
                            <tr>
                                <th class="px-5 py-3.5 font-display text-xs uppercase tracking-wider">Rank</th>
                                <th class="px-5 py-3.5 font-display text-xs uppercase tracking-wider">Buyer</th>
                                @if (!$isVehicle)
                                    <th class="px-5 py-3.5 font-display text-xs uppercase tracking-wider">Qty (kg)</th>
                                @endif
                                <th class="px-5 py-3.5 font-display text-xs uppercase tracking-wider">
                                    {{ $isVehicle ? 'Offer (Rs.)' : 'Price / kg' }}</th>
                                @if ($isOwner)
                                    @if (!$isVehicle)
                                        <th class="px-5 py-3.5 font-display text-xs uppercase tracking-wider">Total</th>
                                    @endif
                                    <th class="px-5 py-3.5 font-display text-xs uppercase tracking-wider">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/70">
                            @forelse($leaderboard as $row)
                                <tr
                                    class="{{ $row['is_self'] ? 'bg-amber-50/70 dark:bg-amber-950/30 font-semibold' : 'hover:bg-gray-50 dark:hover:bg-darkbg-900/60' }} transition">
                                    <td
                                        class="px-5 py-3.5 font-display text-base font-extrabold text-gray-900 dark:text-white">
                                        @if ($row['rank'] === 1)
                                            🥇
                                        @elseif($row['rank'] === 2)
                                            🥈
                                        @elseif($row['rank'] === 3)
                                            🥉
                                        @endif
                                        #{{ $row['rank'] }}
                                    </td>
                                    <td class="px-5 py-3.5 text-gray-800 dark:text-gray-200">
                                        {{ $row['buyer_display'] }}
                                        @if ($row['is_self'])
                                            <span
                                                class="ml-1.5 rounded-full bg-gold-500/20 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:text-gold-400">You</span>
                                        @endif
                                        @if ($isOwner && $row['city'])
                                            <span
                                                class="block text-xs text-gray-500 dark:text-gray-400">{{ $row['city'] }}</span>
                                        @endif
                                        @if ($isOwner && !empty($row['phone']))
                                            <span
                                                class="block text-xs font-mono text-emerald-700 dark:text-gold-400">{{ $row['phone'] }}</span>
                                        @endif
                                    </td>
                                    @if (!$isVehicle)
                                        <td class="px-5 py-3.5 font-mono text-gray-800 dark:text-gray-200">
                                            {{ number_format($row['requested_quantity_kg'], 0) }} kg</td>
                                    @endif
                                    <td class="px-5 py-3.5 font-mono font-bold text-emerald-700 dark:text-gold-400">
                                        {{ $row['bid_amount_display'] }}</td>
                                    @if ($isOwner)
                                        @if (!$isVehicle)
                                            <td class="px-5 py-3.5 font-mono font-bold text-gray-900 dark:text-white">Rs.
                                                {{ number_format($row['total_value'] ?? 0, 2) }}</td>
                                        @endif
                                        <td class="px-5 py-3.5">
                                            @if ($row['can_accept'])
                                                <form method="POST"
                                                    action="{{ route('bids.accept', [$listing, $row['bid_id']]) }}"
                                                    class="inline">
                                                    @csrf
                                                    <button
                                                        class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-1.5 text-xs font-bold text-white shadow cursor-pointer">✅
                                                        Accept</button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isOwner ? 6 : 4 }}"
                                        class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                        {{ $isEn ? 'No offers submitted yet — be the first to submit your price!' : 'තවමත් මිල යෝජනා කිසිවක් නොමැත — පළමු මිල යෝජනාව ඔබ යොමු කරන්න!' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- Section 12.5 Listing Comments & Q&A --}}
        <section
            class="mt-10 rounded-3xl bg-white dark:bg-darkbg-800 p-6 sm:p-8 shadow-lg border border-gray-200/80 dark:border-emerald-900/40">
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-700 pb-4">
                <div>
                    <h2 class="font-display text-2xl font-extrabold text-gray-900 dark:text-white">
                        {{ $isEn ? 'Questions & Answers (Q&A)' : 'ප්‍රශ්න සහ පිළිතුරු (Q&A)' }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        {{ $isEn ? 'Ask the seller about condition, inspection, or transport. Phone numbers are automatically filtered.' : 'විස්තර පිළිබඳ විමසීම් කරන්න. දුරකථන අංක හා මිල ගණන් ස්වයංක්‍රීයව පාලනය වේ.' }}
                    </p>
                </div>
                <span
                    class="rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-3.5 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                    {{ $comments->count() }} {{ $isEn ? 'Comments' : 'ප්‍රශ්න' }}
                </span>
            </div>

            @if (session('comment_success'))
                <div
                    class="mt-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 p-3 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ session('comment_success') }}
                </div>
            @endif

            @error('comment')
                <div
                    class="mt-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 p-3 text-sm text-rose-800 dark:text-rose-200">
                    {{ $message }}
                </div>
            @enderror

            <div class="mt-6">
                @auth
                    <form method="POST" action="{{ route('comments.store', $listing) }}" class="space-y-3">
                        @csrf
                        <textarea name="comment" rows="3" class="input-field"
                            placeholder="{{ $isEn ? 'Ask a question (no phone numbers)...' : 'ඔබේ ප්‍රශ්නය මෙහි සටහන් කරන්න (දුරකථන අංක ඇතුළත් නොකරන්න)...' }}"
                            required></textarea>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">🛡️ ContentGuard: Obfuscated phone numbers
                                and bid leaks are blocked.</p>
                            <button type="submit" class="btn-primary !text-xs !py-2 !px-5">
                                {{ $isEn ? 'Post Question' : 'ප්‍රශ්නය යොමු කරන්න' }}
                            </button>
                        </div>
                    </form>
                @else
                    <div
                        class="rounded-2xl bg-gray-50 dark:bg-darkbg-900 border border-gray-200 dark:border-gray-700 p-5 text-center">
                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            {{ $isEn ? 'Please sign in to ask questions or reply.' : 'ප්‍රශ්න ඇසීමට හෝ පිළිතුරු ලබා දීමට කරුණාකර ලොග් වන්න.' }}
                        </p>
                        <a href="{{ route('login') }}"
                            class="btn-primary mt-3 inline-flex !text-xs !py-2 !px-5">{{ __('common.nav.login') }}</a>
                    </div>
                @endauth
            </div>

            <div class="mt-8 space-y-3">
                @forelse($comments as $comment)
                    <div
                        class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-darkbg-900/70 p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span
                                    class="font-display text-sm font-bold text-gray-900 dark:text-white">{{ $comment->user?->name ?? 'User' }}</span>
                                @if ($comment->user_id === $listing->farmer_id)
                                    <span
                                        class="rounded-full bg-emerald-100 dark:bg-emerald-900/60 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-300">Seller</span>
                                @else
                                    <span
                                        class="rounded-full bg-gray-200 dark:bg-gray-700 px-2.5 py-0.5 text-[10px] font-semibold text-gray-700 dark:text-gray-300">Buyer</span>
                                @endif
                                @if ($comment->is_pending_moderation)
                                    <span
                                        class="rounded-full bg-amber-100 dark:bg-amber-900/60 border border-amber-300 dark:border-amber-700 px-2.5 py-0.5 text-[10px] font-bold text-amber-800 dark:text-amber-300">
                                        ⚠️ Under Moderation
                                    </span>
                                @endif
                            </div>
                            <span
                                class="text-[11px] text-gray-500 dark:text-gray-400">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-2 text-sm text-gray-700 dark:text-gray-200 leading-relaxed">{{ $comment->comment }}
                        </p>
                    </div>
                @empty
                    <p class="text-center py-6 text-xs text-gray-500 dark:text-gray-400">
                        {{ $isEn ? 'No questions yet. Be the first to ask!' : 'තවමත් ප්‍රශ්න කිසිවක් නොමැත. පළමු ප්‍රශ්නය ඔබ අසන්න.' }}
                    </p>
                @endforelse
            </div>
        </section>

        @if ($showSoldBanner && $alternatives->isNotEmpty())
            <section class="mt-10">
                <h2 class="font-display text-xl font-bold text-gray-900 dark:text-white">
                    {{ $isEn ? 'Other Open Listings' : 'වෙනත් විවෘත දැන්වීම්' }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($alternatives as $alt)
                        <a href="{{ route('listings.show', $alt) }}"
                            class="rounded-2xl bg-white dark:bg-darkbg-800 p-4 shadow-md border border-gray-200 dark:border-gray-700 transition hover:-translate-y-0.5">
                            <p class="font-display font-bold text-gray-900 dark:text-white">
                                {{ $alt->localizedListingTitle() }}</p>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                {{ $alt->isVehicle() ? $alt->district : $alt->district . ' · ' . number_format((float) $alt->available_quantity_kg, 0) . ' kg' }}
                            </p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
