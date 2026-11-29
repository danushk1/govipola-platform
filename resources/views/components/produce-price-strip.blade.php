@props([
    'prices',
])

@php
    $locale = app()->getLocale();
    $currency = \App\Support\LocaleHelper::currency($locale);
    $hasPrices = $prices && $prices->isNotEmpty();
    $latestDate = $hasPrices ? (optional($prices->first()->price_date)->format('M d, Y') ?? now()->format('M d, Y')) : null;
@endphp

<section aria-label="{{ __('home.daily_produce_prices') }}" class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-5">
    <div class="rounded-2xl bg-[#eaf4ec] dark:bg-darkbg-800 border border-emerald-200/80 dark:border-gray-700 px-4 py-3 shadow-xs">
        @if ($hasPrices)
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 min-w-0">
                <a href="{{ route('market-prices.index') }}"
                   class="shrink-0 inline-flex items-center gap-2 text-xs font-extrabold text-primary-900 dark:text-emerald-300 hover:underline min-h-[36px]">
                    <svg class="w-4 h-4 text-primary-700 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                    <span>{{ __('home.daily_produce_prices') }}</span>
                </a>

                <div class="w-full min-w-0 flex-1 overflow-x-auto no-scrollbar">
                    <div class="flex items-center divide-x divide-emerald-900/15 dark:divide-gray-700 w-max lg:w-full lg:justify-around">
                        @foreach ($prices->take(5) as $mp)
                            <a href="{{ route('market-prices.index', ['crop' => $mp->crop_name]) }}"
                               class="px-3.5 first:pl-1 py-0.5 hover:bg-white/60 dark:hover:bg-darkbg-900/60 rounded-lg transition whitespace-nowrap">
                                <div class="text-[11px] font-semibold text-gray-700 dark:text-gray-300">{{ $mp->localizedCropName($locale) }}</div>
                                <div class="text-xs font-extrabold text-primary-800 dark:text-gold-400">
                                    {{ $currency }} {{ number_format((float) $mp->wholesale_price_min, 0) }} - {{ number_format((float) $mp->wholesale_price_max, 0) }}{{ __('home.price_unit_kg') }}
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="shrink-0 flex items-center gap-2 text-[11px] text-gray-700 dark:text-gray-300 border-t lg:border-t-0 lg:border-l border-emerald-900/15 dark:border-gray-700 pt-2 lg:pt-0 lg:pl-4 whitespace-nowrap">
                    <svg class="w-4 h-4 text-primary-700 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                    <div>
                        <div class="font-semibold">{{ __('home.price_source') }}: {{ $prices->first()->market_location }}</div>
                        <div class="font-bold text-gray-900 dark:text-white">{{ $latestDate }}</div>
                    </div>
                </div>
            </div>
        @else
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white dark:bg-darkbg-900 text-primary-700 dark:text-emerald-300 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-bold text-[#1F2937] dark:text-white">{{ __('home.no_prices_title') }}</p>
                        <p class="text-[11px] text-[#4B5563] dark:text-gray-400">{{ __('home.no_prices_desc') }}</p>
                    </div>
                </div>
                <a href="{{ route('market-prices.index') }}"
                   class="inline-flex items-center min-h-[36px] text-xs font-bold text-primary-800 dark:text-gold-400 hover:underline shrink-0">
                    {{ __('home.view_all') }} &rarr;
                </a>
            </div>
        @endif
    </div>
</section>
