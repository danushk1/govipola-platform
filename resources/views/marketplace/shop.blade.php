@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $farmer->name . ($isEn ? ' - Farm Shop | Govipola' : ' - ඩිජිටල් ගොවිපොළ | Govipola'))

@section('content')
{{-- Shop Header --}}
<section class="relative overflow-hidden bg-field-gradient text-white" x-data="{ qrModal: false, copied: false }">
    <div class="pointer-events-none absolute inset-0 opacity-15" style="background-image:radial-gradient(circle at 10% 20%, #C99A2E 1px, transparent 1px); background-size: 24px 24px;"></div>
    <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 md:py-16 lg:px-8">
        <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div class="flex items-start gap-4 sm:gap-6">
                <div class="flex h-16 w-16 sm:h-20 sm:w-20 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-3xl sm:text-4xl shadow-inner backdrop-blur border border-white/20">
                    👨‍🌾
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-harvest-400/20 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-harvest-300 border border-harvest-400/30">
                            {{ $isEn ? 'Digital Farm Shop' : ($isTa ? 'டிஜிட்டல் பண்ணை கடை' : 'ඩිජිටල් ගොවිපොළ (Farm Shop)') }}
                        </span>
                        @if($farmer->isVerifiedFarmer())
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-xs font-semibold text-emerald-300 border border-emerald-400/30">
                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                {{ $isEn ? 'Verified Farmer' : ($isTa ? 'சரிபார்க்கப்பட்ட விவசாயி' : 'තහවුරු කළ ගොවි මහතා') }}
                            </span>
                        @endif
                    </div>
                    <h1 class="mt-2 font-display text-2xl sm:text-4xl font-extrabold text-white">
                        {{ $farmer->name }}
                    </h1>
                    <p class="mt-1 text-sm text-mist-200">
                        {{ $farmer->city }}, {{ \App\Support\LocaleHelper::district($farmer->district) }} · {{ $isEn ? 'Member since' : 'සාමාජිකත්වය:' }} {{ $farmer->created_at->format('Y M') }}
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs">
                        <div class="flex items-center gap-1 bg-white/10 px-2.5 py-1 rounded-lg">
                            <span class="text-gold-400 text-sm">★</span>
                            <span class="font-bold text-white text-sm">{{ number_format($avgRating, 1) }}</span>
                            <span class="text-mist-300">({{ $ratingsCount }} {{ $isEn ? 'Reviews' : 'සමාලෝචන' }})</span>
                        </div>
                        <span class="text-mist-400">·</span>
                        <div class="text-mist-200">
                            {{ $isEn ? 'Active Harvests:' : 'සක්‍රිය අස්වනු:' }} <strong class="text-white">{{ $openListings->count() }}</strong>
                        </div>
                        <span class="text-mist-400">·</span>
                        <div class="text-mist-200">
                            {{ $isEn ? 'Completed Deals:' : 'සාර්ථක අලෙවි:' }} <strong class="text-white">{{ $completedListings->count() }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Shop Sharing, WhatsApp & Roadside QR Actions --}}
            <div class="rounded-2xl bg-soil-900/80 p-5 backdrop-blur border border-white/15 md:max-w-sm w-full space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-mist-300 flex items-center justify-between">
                    <span>{{ $isEn ? 'Promote Farm Shop (Share & QR)' : 'ගොවිපල ප්‍රවර්ධනය (Share & QR)' }}</span>
                    <span class="text-emerald-400">● Live</span>
                </p>

                <div class="flex items-center justify-between gap-2 rounded-xl bg-soil-950/80 px-3 py-2 text-xs font-mono text-harvest-300 border border-white/10">
                    <span class="truncate">{{ url('/shop/' . $farmer->shop_slug) }}</span>
                    <button type="button" @click="navigator.clipboard?.writeText('{{ url('/shop/' . $farmer->shop_slug) }}'); copied = true; setTimeout(() => copied = false, 2000)" 
                            class="text-mist-300 hover:text-white px-2 py-0.5 rounded bg-white/10 hover:bg-white/20 transition text-[11px] shrink-0 cursor-pointer" title="Copy URL">
                        <span x-show="!copied">{{ $isEn ? 'Copy' : 'පිටපත්' }}</span>
                        <span x-show="copied" x-cloak>✓ {{ $isEn ? 'Copied' : 'පිටපත් විය' }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    @php
                        $waText = ($isEn ? "Govipola Farm Shop: Browse fresh harvests and submit offers to {$farmer->name}: " : "Govipola ගොවිපල සාප්පුව: {$farmer->name} ගේ නැවුම් අස්වනු නැරඹීමට සහ ඔබේ මිල යොමු කිරීමට පිවිසෙන්න: ") . url('/shop/' . $farmer->shop_slug);
                    @endphp
                    <a href="https://api.whatsapp.com/send?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs py-2 px-3 transition shadow-sm">
                        <span>💬</span> WhatsApp
                    </a>

                    <button type="button" @click="qrModal = true"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold text-xs py-2 px-3 transition border border-white/20 shadow-sm cursor-pointer">
                        <span>📱</span> {{ $isEn ? 'QR Code' : 'QR කේතය' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Roadside Display QR Modal --}}
    <div x-show="qrModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
         @keydown.escape.window="qrModal = false">
        <div class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center text-gray-900 shadow-2xl dark:bg-darkbg-800 dark:text-white"
             @click.away="qrModal = false">
            <h3 class="text-lg font-bold">{{ $isEn ? 'Farm Shop Display QR Code' : 'ගොවිපල ප්‍රදර්ශන QR කේතය' }}</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ $isEn ? 'Display at your farm gate or on harvest crates so buyers can scan and submit offers directly.' : 'ගොවිපල අසල හෝ එළවළු පෙට්ටි මත ප්‍රදර්ශනය කර ගැනුම්කරුවන්ට සෘජුවම මිල යෝජනා යොමු කිරීමට ඉඩදෙන්න.' }}
            </p>

            <div class="my-5 flex items-center justify-center p-4 bg-gray-50 dark:bg-white rounded-2xl border border-gray-100 shadow-inner">
                <div class="w-56 h-56 flex items-center justify-center">
                    {!! $qrCodeSvg !!}
                </div>
            </div>

            <div class="font-bold text-sm text-gray-800 dark:text-gray-200">
                {{ $farmer->name }}
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400">
                {{ $farmer->city }}, {{ $farmer->district }}
            </div>

            <div class="mt-5 flex gap-2">
                <button type="button" @click="window.print()" class="btn-primary w-full text-xs py-2.5">
                    🖨️ {{ $isEn ? 'Print' : 'මුද්‍රණය කරන්න (Print)' }}
                </button>
                <button type="button" @click="qrModal = false" class="btn-secondary w-full text-xs py-2.5">
                    {{ $isEn ? 'Close' : 'වසන්න' }}
                </button>
            </div>
        </div>
    </div>
</section>

{{-- Shop Listings Area --}}
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-12">
    <x-ad-slot slot-key="shop_top_banner" page-type="shop_page" :district="$farmer->district ?? null" />
    {{-- Active Open Listings --}}
    <div>
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="font-display text-2xl font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Open Harvests' : 'සක්‍රිය අස්වනු (Open Listings)' }}</h2>
                <p class="text-sm text-soil-600 dark:text-mist-300">{{ $isEn ? 'Fresh harvests currently open for price offers' : 'දැනට මිල යෝජනා යොමු කළ හැකි නැවුම් අස්වනු' }}</p>
            </div>
            <span class="rounded-full bg-harvest-100 dark:bg-harvest-950/60 px-3 py-1 text-xs font-bold text-harvest-800 dark:text-harvest-300">
                {{ $openListings->count() }} {{ $isEn ? 'Active' : 'ක් සක්‍රියයි' }}
            </span>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($openListings as $listing)
                <x-listing-card :listing="$listing" />
            @empty
                <div class="col-span-full rounded-2xl bg-white p-8 text-center text-soil-600 ring-1 ring-soil-900/5 dark:bg-soil-900/90 dark:text-mist-300 dark:ring-white/10">
                    {{ $isEn ? 'This farmer has no open harvests right now.' : 'මෙම ගොවි මහතාට දැනට විවෘත අස්වනු නොමැත.' }}
                </div>
            @endforelse
        </div>
    </div>

    {{-- Completed Harvests Track Record --}}
    @if($completedListings->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-display text-2xl font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Completed Harvests' : 'සාර්ථකව අලෙවි වූ අස්වනු (Completed Harvests)' }}</h2>
                    <p class="text-sm text-soil-600 dark:text-mist-300">{{ $isEn ? 'Track record of past sales (winning prices remain confidential)' : 'පෙර අස්වනු අලෙවියේ සාර්ථක වාර්තාව (ජයග්‍රාහී මිල රහසිගතව තබා ඇත)' }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($completedListings as $past)
                    <div class="rounded-xl bg-white/70 p-4 shadow-sm ring-1 ring-soil-900/5 dark:bg-soil-900/60 dark:ring-white/10">
                        <div class="flex items-center justify-between text-xs text-soil-500 dark:text-mist-400">
                            <span class="rounded bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 font-bold text-emerald-800 dark:text-emerald-300 text-[10px]">
                                ✓ {{ $isEn ? 'Sold' : 'සාර්ථකව අලෙවි විය' }}
                            </span>
                            <span>{{ $past->updated_at->format('Y-m-d') }}</span>
                        </div>
                        <h4 class="mt-2 font-display text-sm font-bold text-soil-900 dark:text-white">{{ $past->localizedCropName($locale) }}</h4>
                        <p class="mt-1 text-xs text-soil-600 dark:text-mist-300">
                            {{ $isEn ? 'Sold Qty:' : 'විකිණූ ප්‍රමාණය:' }} {{ number_format((float)$past->total_quantity_kg, 0) }} kg ({{ $past->city }})
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Customer Reviews & Ratings --}}
    <div>
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="font-display text-2xl font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Buyer Reviews & Ratings' : 'පාරිභෝගික සමාලෝචන (Reviews & Ratings)' }}</h2>
                <p class="text-sm text-soil-600 dark:text-mist-300">{{ $isEn ? 'Verified feedback from buyers who completed deals with this farmer' : 'සාර්ථක මිලදී ගැනීම් සිදු කළ ගැනුම්කරුවන්ගේ සත්‍ය අදහස්' }}</p>
            </div>
            <div class="flex items-center gap-1.5 bg-gold-50 dark:bg-darkbg-800 px-3 py-1.5 rounded-xl border border-gold-200 dark:border-gray-700">
                <span class="text-gold-500 font-extrabold text-base">★ {{ number_format($avgRating, 1) }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">({{ $ratingsCount }} {{ $isEn ? 'Reviews' : 'සමාලෝචන' }})</span>
            </div>
        </div>

        @if(empty($reviews) || $reviews->isEmpty())
            <div class="rounded-2xl bg-white p-8 text-center text-soil-600 ring-1 ring-soil-900/5 dark:bg-soil-900/90 dark:text-mist-300 dark:ring-white/10">
                {{ $isEn ? 'No reviews received for this farmer yet.' : 'මෙම ගොවි මහතාට තවමත් සමාලෝචන ලැබී නොමැත.' }}
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach($reviews as $rev)
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-soil-900/5 dark:bg-soil-900/70 dark:ring-white/10">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1 text-gold-400 text-sm">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= $rev->score ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            <span class="text-xs text-gray-400">
                                {{ $rev->created_at ? $rev->created_at->diffForHumans() : '' }}
                            </span>
                        </div>

                        @if(!empty($rev->comment))
                            <p class="text-sm text-gray-800 dark:text-gray-200 italic mb-3">
                                "{{ $rev->comment }}"
                            </p>
                        @endif

                        <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 dark:text-gray-400">
                            <span class="h-5 w-5 rounded-full bg-primary-100 text-primary-800 flex items-center justify-center font-bold text-[10px]">✓</span>
                            <span>{{ $isEn ? 'Verified Buyer' : 'සත්‍යාපිත ගැනුම්කරු' }} ({{ $rev->rater ? $rev->rater->maskedName() : 'Buyer' }})</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
