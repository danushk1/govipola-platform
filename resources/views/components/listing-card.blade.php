@props([
    'listing',
])

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $cropTitle = $listing->localizedCropName();
    $imgUrl = $listing->displayImageUrl();
    $farmer = $listing->farmer;
    $farmerShopSlug = $farmer?->getAttributes()['shop_slug'] ?? null;
    $isVerifiedFarmer = (bool) ($farmer?->getAttributes()['is_verified'] ?? false);
    $harvestDateDisplay = $listing->harvest_date?->format('M d') ?? $listing->created_at?->format('M d');
    $isOpenForBids = $listing->status === 'open' && (! $listing->ends_at || $listing->ends_at->isFuture());
    $districtText = __('common.districts.' . $listing->district) !== 'common.districts.' . $listing->district
        ? __('common.districts.' . $listing->district)
        : $listing->district;
@endphp

<article class="group flex flex-col overflow-hidden rounded-2xl border {{ $listing->isFeatured() ? 'border-gold-500/80 ring-1 ring-gold-500/30' : 'border-gray-200/90 dark:border-gray-800' }} bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-primary-600/60 hover:shadow-md dark:bg-darkbg-800">
    {{-- Thumbnail Photo Container --}}
    <a href="{{ route('listings.show', $listing) }}" class="relative block aspect-[16/10] w-full overflow-hidden bg-emerald-50 dark:bg-darkbg-950">
        <img src="{{ $imgUrl }}"
             alt="{{ $cropTitle }}"
             loading="lazy"
             class="h-full w-full {{ str_ends_with($imgUrl, '.svg') ? 'object-contain p-3 sm:p-5' : 'object-cover transition-transform duration-300 group-hover:scale-105' }}">

        {{-- Top Left Status Pills --}}
        <div class="absolute left-2 top-2 flex flex-wrap gap-1">
            @if ($listing->isFeatured())
                <span class="rounded-full bg-gold-600 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-white shadow">FEATURED</span>
            @elseif ($listing->isBoosted())
                <span class="rounded-full bg-amber-600 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-white shadow">BOOSTED</span>
            @elseif ($listing->isUrgent())
                <span class="rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-white shadow">URGENT</span>
            @endif
        </div>

        {{-- Top Right Bidding Open / Ended Badge --}}
        <span class="absolute right-2 top-2 rounded-full px-2.5 py-0.5 text-[10px] font-extrabold shadow {{ $isOpenForBids ? 'bg-primary-700 text-white' : 'bg-gray-700 text-white' }}">
            {{ $isOpenForBids ? __('home.bidding_open') : __('home.bidding_ended') }}
        </span>
    </a>

    {{-- Card Body --}}
    <div class="flex flex-1 flex-col p-2.5 sm:p-3.5">
        <div class="flex items-start justify-between gap-1.5 sm:gap-2">
            <a href="{{ route('listings.show', $listing) }}" class="min-w-0 flex-1">
                <h3 class="text-xs sm:text-base font-extrabold text-[#1F2937] dark:text-white group-hover:text-primary-700 dark:group-hover:text-gold-400 transition line-clamp-1">
                    {{ $cropTitle }}
                </h3>
            </a>
            <span class="hidden sm:inline-block shrink-0 rounded-full bg-cream-200 dark:bg-darkbg-900 px-2 py-0.5 text-[10px] font-bold text-gray-700 dark:text-gray-300">
                {{ (int) $listing->bids_count }} {{ __('home.bids_count') }}
            </span>
        </div>

        <p class="mt-1 inline-flex items-center gap-1 text-[11px] sm:text-xs font-medium text-[#4B5563] dark:text-gray-400 truncate">
            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 shrink-0 text-primary-700 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
            </svg>
            <span class="truncate">{{ $districtText }} &middot; {{ number_format((float) $listing->available_quantity_kg, 0) }} kg</span>
        </p>

        <p class="hidden sm:inline-flex mt-0.5 items-center gap-1 text-[11px] font-medium text-[#4B5563] dark:text-gray-400 truncate">
            <svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
            </svg>
            <span>{{ __('home.harvest_date') }}: {{ $harvestDateDisplay }}</span>
        </p>

        {{-- Semi-blind Masked Price Indicator --}}
        <div class="mt-2 sm:mt-2.5 pt-1.5 sm:pt-2 border-t border-gray-100 dark:border-gray-700/80 flex items-center justify-between text-[11px] sm:text-xs">
            <span class="hidden sm:inline text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ __('home.masked_price') }}</span>
            <span class="sm:hidden text-[10px] font-bold text-gray-500 dark:text-gray-400">{{ (int) $listing->bids_count }} {{ __('home.bids_count') }}</span>
            <span class="font-extrabold tracking-widest text-primary-700 dark:text-emerald-400">&bull;&bull;&bull;&bull; {{ __('home.price_unit_kg') }}</span>
        </div>

        {{-- Green Primary Action CTA --}}
        <div class="mt-2 sm:mt-2.5">
            <a href="{{ route('listings.show', $listing) }}"
               class="btn-primary w-full !py-1.5 sm:!py-2 !min-h-[38px] sm:!min-h-[44px] !rounded-xl text-[11px] sm:text-xs font-bold">
                <span class="truncate">{{ __('home.view_harvest') }}</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        @if ($farmer && ! empty($farmerShopSlug))
            <div class="hidden sm:block mt-2 text-center text-[11px] font-semibold">
                <a href="{{ route('shop.show', $farmerShopSlug) }}" class="inline-flex items-center justify-center gap-1 text-primary-700 dark:text-emerald-400 hover:underline truncate max-w-full">
                    <span class="truncate">{{ $isVerifiedFarmer ? ($isEn ? 'Verified · ' . $farmer->name : $farmer->name) : $farmer->name }}</span>
                </a>
            </div>
        @endif
    </div>
</article>
