@props(['listing'])

@php
    $locale = app()->getLocale();
    $currency = \App\Support\LocaleHelper::currency($locale);
    $title = $listing->localizedListingTitle($locale);
    $imgUrl = $listing->displayImageUrl();
    $seller = $listing->farmer;
    $isVerifiedSeller = (bool) ($seller?->getAttributes()['is_verified'] ?? false);
    $specs = is_array($listing->vehicle_specs) ? $listing->vehicle_specs : [];
    $brandModel = trim((string) (($specs['brand'] ?? '') . ' ' . ($specs['model'] ?? '')));
    $displayTitle = $title !== '' ? $title : $brandModel;
    $year = $specs['year'] ?? null;
    $condition = $specs['condition'] ?? null;
    $drive = $specs['drive'] ?? null;
    $askingPrice = (float) ($listing->asking_price_rs ?? ($listing->base_price_per_kg ?? 0));
    $districtText =
        __('common.districts.' . $listing->district) !== 'common.districts.' . $listing->district
            ? __('common.districts.' . $listing->district)
            : $listing->district;
@endphp

<article
    class="group flex flex-col overflow-hidden rounded-2xl border border-gray-200/90 dark:border-gray-800 bg-white dark:bg-darkbg-800 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-primary-600/60 hover:shadow-md">
    <a href="{{ route('listings.show', $listing) }}"
        class="relative block aspect-[16/10] w-full overflow-hidden bg-cream-200 dark:bg-darkbg-950">
        <img src="{{ $imgUrl }}" alt="{{ $displayTitle }}" loading="lazy"
            class="h-full w-full {{ str_ends_with($imgUrl, '.svg') ? 'object-contain p-4' : 'object-cover transition-transform duration-300 group-hover:scale-105' }}">

        @if ($isVerifiedSeller)
            <span
                class="absolute right-2 top-2 inline-flex items-center gap-1 rounded-full bg-[#174e2a] px-2.5 py-0.5 text-[10px] font-bold text-white shadow">
                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ __('home.verified_listing') }}</span>
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-3.5">
        <div class="flex flex-1 flex-col p-2.5 sm:p-3.5">
            <div class="flex items-start justify-between gap-2">
                <a href="{{ route('listings.show', $listing) }}" class="min-w-0 flex-1">
                    <h3
                        class="text-sm sm:text-base font-extrabold text-[#1F2937] dark:text-white group-hover:text-primary-700 dark:group-hover:text-gold-400 transition line-clamp-1">
                        {{ $displayTitle }}
                    </h3>
                </a>
                <span
                    class="shrink-0 rounded-full bg-cream-200 dark:bg-darkbg-900 px-2 py-0.5 text-[10px] font-bold text-gray-700 dark:text-gray-300">
                    {{ (int) $listing->bids_count }} {{ __('home.bids_count') }}
                </span>
            </div>

            @if ($year || $condition || $drive)
                <p
                    class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-[#4B5563] dark:text-gray-300 truncate">
                    <svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor"
                        stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                    <span class="truncate">{{ collect([$year, $condition, $drive])->filter()->implode(' · ') }}</span>
                </p>
            @endif

            <p
                class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-medium text-[#4B5563] dark:text-gray-400 truncate">
                <svg class="w-3.5 h-3.5 shrink-0 text-primary-700 dark:text-emerald-400" fill="none"
                    stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
                <span class="truncate">{{ $districtText }}@if ($listing->city)
                        &middot; {{ $listing->city }}
                    @endif
                </span>
            </p>

            <div class="mt-auto pt-2.5">
                <div
                    class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/80">
                    <div class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-gold-400 truncate">
                        {{ $askingPrice > 0 ? $currency . ' ' . number_format($askingPrice, 0) : __('home.masked_price') }}
                    </div>
                    @if ($listing->is_negotiable)
                        <span
                            class="shrink-0 rounded-full bg-amber-200/90 px-2 py-0.5 text-[10px] font-extrabold text-amber-950">
                            {{ __('home.negotiable') }}
                        </span>
                    @endif
                </div>

                <a href="{{ route('listings.show', $listing) }}"
                    class="btn-primary mt-2.5 w-full !py-2 !min-h-[44px] !rounded-xl text-xs font-bold">
                    <span>{{ __('home.view_vehicle') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>
</article>
