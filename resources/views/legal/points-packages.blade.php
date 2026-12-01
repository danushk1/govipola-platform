@extends('layouts.app')

@php
    $isEn = app()->getLocale() === 'en';
    $brandWordmark = app(\App\Services\BrandManager::class)->wordmark(app()->getLocale());
    $packages = [
        [
            'name_si' => 'මූලික පැකේජය',
            'name_en' => 'Starter Package',
            'points' => 100,
            'price' => 'Rs. 150.00',
            'price_si' => 'රු. 150.00',
            'per_point' => 'Rs. 1.50 / Point',
            'popular' => false,
            'desc_si' => 'දෛනික මිල යෝජනා ඉදිරිපත් කිරීම් සහ සේවා කටයුතු සඳහා සුදුසු මූලික පූර්ව-ගෙවුම් ලකුණු පැකේජය.',
            'desc_en' => 'Ideal starter prepaid service credits for regular price offers and inquiries.',
        ],
        [
            'name_si' => 'ජනප්‍රිය පැකේජය',
            'name_en' => 'Standard Package',
            'points' => 150,
            'price' => 'Rs. 200.00',
            'price_si' => 'රු. 200.00',
            'per_point' => 'Rs. 1.33 / Point',
            'popular' => true,
            'desc_si' => 'සක්‍රිය ගැනුම්කරුවන් සහ විකුණුම්කරුවන් සඳහා වැඩි වාසිදායක සේවා ලකුණු පැකේජය.',
            'desc_en' => 'Best-value prepaid service credits for active buyers and sellers.',
        ],
        [
            'name_si' => 'ව්‍යාපාරික පැකේජය',
            'name_en' => 'Pro Package',
            'points' => 250,
            'price' => 'Rs. 300.00',
            'price_si' => 'රු. 300.00',
            'per_point' => 'Rs. 1.20 / Point',
            'popular' => false,
            'desc_si' => 'විශාල තොග මිල යෝජනා සහ දැන්වීම් ප්‍රවර්ධන සඳහා වැඩිම ලකුණු ප්‍රමාණයක් සහිත පැකේජය.',
            'desc_en' => 'Maximum prepaid service credits for frequent buyers and listing promotions.',
        ],
    ];
@endphp

@section('title', ($isEn ? 'Points Packages' : 'ලකුණු පැකේජ') . ' — ' . $brandWordmark)

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 space-y-8">
    <!-- Page Header -->
    <div class="rounded-3xl bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-800 p-6 sm:p-10 shadow-sm text-center space-y-3">
        <span class="inline-flex items-center rounded-full bg-primary-50 dark:bg-primary-950/60 border border-primary-200 dark:border-primary-800 px-3.5 py-1 text-xs font-bold text-primary-800 dark:text-emerald-300">
            {{ $isEn ? 'Prepaid Platform Service Credits (LKR)' : 'පූර්ව-ගෙවුම් සේවා ලකුණු පැකේජ (Prepaid Service Credits)' }}
        </span>
        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-gray-900 dark:text-white">
            {{ $isEn ? 'Points Packages (ලකුණු පැකේජ)' : 'ලකුණු පැකේජ (Points Packages)' }}
        </h1>
        <p class="mx-auto max-w-2xl text-sm sm:text-base text-gray-600 dark:text-gray-300">
            {{ $isEn
                ? 'Choose a transparent prepaid service credit package in Sri Lankan Rupees (LKR) to submit price offers, post inquiries, and promote listings on Govipola.'
                : 'ගොවිපොළ වේදිකාව තුළ මිල යෝජනා ඉදිරිපත් කිරීම, අමතර දැන්වීම් පළ කිරීම සහ ප්‍රවර්ධන සේවා සඳහා පැහැදිලි මිල ගණන් යටතේ පූර්ව-ගෙවුම් ලකුණු පැකේජ තෝරාගන්න.' }}
        </p>
    </div>

    <!-- 3 Prepaid Service Credit Packages -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach ($packages as $pack)
            <div class="relative flex flex-col justify-between rounded-3xl p-6 sm:p-7 shadow-sm transition hover:shadow-md {{ $pack['popular']
                ? 'bg-white dark:bg-darkbg-800 border-2 border-primary-700 dark:border-gold-400 ring-2 ring-primary-700/10 dark:ring-gold-400/15'
                : 'bg-white dark:bg-darkbg-800 border border-gray-200 dark:border-gray-800' }}">
                @if ($pack['popular'])
                    <span class="absolute -top-3 right-6 rounded-full bg-primary-700 dark:bg-gold-500 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide text-white dark:text-primary-950 shadow-sm">
                        {{ $isEn ? 'Popular' : 'ජනප්‍රියම' }}
                    </span>
                @endif

                <div class="space-y-4">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-primary-700 dark:text-emerald-400">
                            {{ $isEn ? $pack['name_en'] : $pack['name_si'] }}
                        </p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-4xl font-black tracking-tight text-gray-900 dark:text-white">{{ $pack['points'] }}</span>
                            <span class="text-sm font-bold text-gray-600 dark:text-gray-300">ලකුණු (Points)</span>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-cream-100 dark:bg-darkbg-900 border border-gray-200/80 dark:border-gray-700 px-4 py-3">
                        <div class="text-2xl font-extrabold text-primary-800 dark:text-gold-400 font-mono">
                            {{ $pack['price'] }}
                        </div>
                        <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ $pack['price_si'] }} · {{ $pack['per_point'] }}
                        </div>
                    </div>

                    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $isEn ? $pack['desc_en'] : $pack['desc_si'] }}
                    </p>

                    <ul class="space-y-2 text-xs text-gray-700 dark:text-gray-300 pt-1">
                        <li class="flex items-center gap-2">
                            <span class="text-primary-700 dark:text-emerald-400 font-bold">✓</span>
                            <span>{{ $isEn ? 'Instant credit after payment confirmation' : 'ගෙවීම තහවුරු වූ වහාම ගිණුමට ලකුණු බැර වේ' }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-primary-700 dark:text-emerald-400 font-bold">✓</span>
                            <span>{{ $isEn ? 'PayHere online payments & Bank Transfer supported' : 'PayHere මාර්ගගත ගෙවීම් සහ බැංකු තැන්පතු සඳහා සහාය දක්වයි' }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-primary-700 dark:text-emerald-400 font-bold">✓</span>
                            <span>{{ $isEn ? '1 Point per price offer on Govipola' : 'මිල යෝජනාවක් ඉදිරිපත් කිරීම සඳහා ලකුණු 1ක් වැයවේ' }}</span>
                        </li>
                    </ul>
                </div>

                <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/80">
                    @auth
                        <a href="{{ route('points.index') }}"
                           class="w-full inline-flex items-center justify-center min-h-[44px] rounded-xl px-4 py-2.5 text-sm font-bold transition {{ $pack['popular']
                               ? 'bg-primary-700 hover:bg-primary-800 text-white shadow-sm'
                               : 'bg-primary-50 hover:bg-primary-100 text-primary-800 border border-primary-200 dark:bg-white/10 dark:hover:bg-white/20 dark:text-white dark:border-white/10' }}">
                            {{ $isEn ? 'Purchase Points' : 'ලකුණු මිලදී ගන්න' }}
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="w-full inline-flex items-center justify-center min-h-[44px] rounded-xl px-4 py-2.5 text-sm font-bold transition {{ $pack['popular']
                               ? 'bg-primary-700 hover:bg-primary-800 text-white shadow-sm'
                               : 'bg-primary-50 hover:bg-primary-100 text-primary-800 border border-primary-200 dark:bg-white/10 dark:hover:bg-white/20 dark:text-white dark:border-white/10' }}">
                            {{ $isEn ? 'Sign in to Purchase' : 'මිලදී ගැනීමට ඇතුල්වන්න' }}
                        </a>
                    @endauth
                </div>
            </div>
        @endforeach
    </div>

    <!-- Required Compliance Notice -->
    <div class="rounded-2xl bg-primary-50 dark:bg-primary-950/40 border border-primary-300 dark:border-primary-800 p-5 sm:p-6 space-y-2.5">
        <h2 class="text-sm sm:text-base font-extrabold text-primary-900 dark:text-primary-100">
            {{ $isEn ? 'Important Notice on Prepaid Service Credits' : 'වැදගත් දැනුම්දීමයි (Important Notice)' }}
        </h2>
        <p class="text-sm font-semibold leading-relaxed text-primary-900 dark:text-emerald-100">
            මෙම ලකුණු (Points) වේදිකාව තුළ මිල යෝජනා ඉදිරිපත් කිරීමේ සහ සේවා ගාස්තු සඳහා පමණක් භාවිතා වේ. මිලදී ගත් ලකුණු නැවත මුදල් බවට පත් කළ නොහැක.
        </p>
        <p class="text-xs leading-relaxed text-primary-800/90 dark:text-emerald-200/90">
            These Points are prepaid digital service credits used strictly for submitting price offers and platform service fees on Govipola. Purchased points are non-refundable, non-transferable, and cannot be converted or withdrawn as cash.
        </p>
        <div class="pt-2 flex flex-wrap items-center gap-4 text-xs font-bold">
            <a href="{{ route('legal.points') }}" class="text-primary-800 dark:text-gold-400 underline hover:opacity-80">
                {{ $isEn ? 'Read Full Points Policy →' : 'ලකුණු ප්‍රතිපත්තිය කියවන්න →' }}
            </a>
            <a href="{{ route('legal.refund') }}" class="text-primary-800 dark:text-gold-400 underline hover:opacity-80">
                {{ $isEn ? 'Read Refund Policy →' : 'මුදල් ආපසු ගෙවීමේ ප්‍රතිපත්තිය →' }}
            </a>
            <a href="{{ route('legal.contact') }}" class="text-primary-800 dark:text-gold-400 underline hover:opacity-80">
                {{ $isEn ? 'Contact Support →' : 'සහාය සේවාව අමතන්න →' }}
            </a>
        </div>
    </div>
</div>
@endsection
