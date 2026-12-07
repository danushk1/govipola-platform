@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $isTa = $locale === 'ta';
    $cropTitle = $isEn ? ($crop->name_en ?: $crop->name_si) : ($isTa ? ($crop->name_ta ?: $crop->name_en) : ($crop->name_si ?: $crop->name_en));
@endphp

@section('title', ($crop->seo_title ?: $cropTitle . ($isEn ? ' Wholesale Harvests' : ' තොග මිල සහ අස්වනු')) . ' — Govipola')
@section('meta_description', $crop->seo_description ?: ($isEn ? "Buy fresh bulk {$crop->name_en} harvests directly from Sri Lankan farmers via direct price offers on Govipola." : "ශ්‍රී ලංකාවේ නැවුම් {$crop->name_si} ({$crop->name_en}) තොග අස්වනු ගොවිපොළෙන්ම මිලදී ගන්න."))
@section('canonical_url', route('crop.show', $crop->slug))

@section('content')
<x-produce-price-strip :prices="$marketPrices ?? collect()" />
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- JSON-LD SEO Structured Data (Strictly NO bid or private price data) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "ItemList",
        "name": "{{ $crop->name_en }} Harvests - Govipola",
        "description": "Available bulk agricultural lots for {{ $crop->name_en }} in Sri Lanka.",
        "itemListElement": [
            @foreach($listings as $index => $item)
            {
                "@type": "ListItem",
                "position": {{ $index + 1 }},
                "url": "{{ route('listings.show', $item) }}",
                "name": "{{ $item->localizedCropName('en') }} - {{ $item->district }} ({{ number_format((float)$item->available_quantity_kg, 0) }} kg)"
            }@if(!$loop->last),@endif
            @endforeach
        ]
    }
    </script>

    <!-- Header Section -->
    <div class="rounded-3xl bg-gradient-to-br from-primary-900 to-primary-800 text-white p-8 sm:p-10 shadow-xl mb-10 relative overflow-hidden">
        <div class="relative z-10 max-w-3xl">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-harvest-500/20 px-3.5 py-1 text-xs font-bold text-gold-300 border border-gold-500/30 mb-3">
                🌱 {{ $isEn ? 'Crop Category' : 'කෘෂිකාර්මික භෝගය' }} · {{ $crop->category }}
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold font-display">
                {{ $cropTitle }} <span class="text-gold-400 font-normal">({{ $crop->name_en }} · {{ $crop->name_si }})</span>
            </h1>
            <p class="mt-3 text-sm sm:text-base text-gray-200 leading-relaxed">
                {{ $isEn
                    ? "High-quality bulk {$crop->name_en} harvests directly from trusted Sri Lankan farmers. Submit price offers transparently and deal directly with zero middlemen."
                    : "ශ්‍රී ලංකාවේ ප්‍රමුඛතම ගොවිපලවල් වලින් සෘජුවම ලබාගන්නා උසස් තත්ත්වයේ {$crop->name_si} තොග අස්වනු. අතරමැදියන් නොමැතිව ගොවි මහත්වරුන් සමඟ සෘජුවම ගනුදෙනු කරන්න." }}
            </p>
        </div>
    </div>

    <!-- Active Harvests Grid -->
    <x-ad-slot slot-key="crop_top_banner" page-type="crop_page" :crop="$crop->name_en" />
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl sm:text-2xl font-bold font-display text-gray-900 dark:text-white">
            {{ $isEn ? "Open {$cropTitle} Harvests ({$listings->total()})" : "දැනට විකිණීමට ඇති {$cropTitle} අස්වනු ({$listings->total()})" }}
        </h2>
        <a href="{{ route('marketplace.index', ['crop' => $crop->name_en]) }}" class="text-xs font-bold text-primary-700 dark:text-gold-400 hover:underline">
            {{ $isEn ? 'All Results →' : 'සියලුම ප්‍රතිඵල →' }}
        </a>
    </div>

    @if($listings->isEmpty())
        <div class="rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 p-12 text-center bg-white/40 dark:bg-darkbg-900/40">
            <p class="text-gray-500 dark:text-gray-400 text-sm">
                {{ $isEn
                    ? "No open {$crop->name_en} harvests right now. Create a crop alert to get instant notifications when new harvests are listed."
                    : "මෙම අවස්ථාවේ විවෘත {$crop->name_si} අස්වනු නොමැත. නව අස්වැන්නක් පළවූ වහාම දැනුම්දීම් ලබාගැනීමට Alert එකක් සක්‍රිය කරන්න." }}
            </p>
            <div class="mt-4">
                <a href="{{ route('alerts.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary-700 px-4 py-2 text-xs font-bold text-white hover:bg-primary-800">
                    🔔 {{ $isEn ? 'Set Crop Alert' : 'Alert එකක් සකසන්න' }}
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach($listings as $listing)
                <x-listing-card :listing="$listing" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $listings->links() }}
        </div>
    @endif
</div>
@endsection
