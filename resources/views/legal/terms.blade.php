@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', __('legal.terms_title'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="glass-card space-y-6">
        <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                {{ __('legal.terms_title') }}
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ $isEn ? 'Last updated: November 2026 (Version 1.0)' : 'අවසන් වරට යාවත්කාලීන කළේ: 2026 නොවැම්බර් (Version 1.0)' }}
            </p>
        </div>

        <div class="prose dark:prose-invert max-w-none text-sm leading-relaxed space-y-4 text-gray-700 dark:text-gray-300">
            @if($isEn)
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. Introduction & Platform Role</h2>
                <p>
                    Govipola Marketplace is a technology platform connecting Sri Lankan farmers and wholesale/retail buyers through fair, transparent semi-blind harvest price offers.
                </p>

                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 font-semibold">
                    ⚠️ Important Notice (Settlement Outside Platform):<br>
                    {{ __('legal.settlement_notice') }} Harvest delivery, logistics, and final crop payment occur directly between the farmer and the winning buyer. Govipola never holds or escrows crop sale proceeds.
                </div>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. Points System</h2>
                <p>
                    {{ __('legal.points_nature') }} Points are prepaid digital service units used strictly for platform actions (submitting price offers, extra listing slots, and promotional boosts).
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. Farmer & Buyer Responsibilities</h2>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Farmers must accurately state harvest quantities, quality grades (Grade A/B/C), and descriptions.</li>
                    <li>Buyers must honor accepted offers and complete genuine purchases. Submitting fake offers is strictly prohibited.</li>
                    <li>Farmers may report non-performing or fraudulent buyers; confirmed violations result in permanent account bans.</li>
                </ul>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Governing Law</h2>
                <p>
                    These Terms of Service are governed by the laws of the Democratic Socialist Republic of Sri Lanka.
                </p>
            @else
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. හඳුන්වාදීම සහ වේදිකාවේ කාර්යභාරය</h2>
                <p>
                    ගොවිපොළ (Govipola Marketplace) යනු ශ්‍රී ලාංකික ගොවි ජනතාව සහ තොග/සිල්ලර ගැනුම්කරුවන් අතර සාධාරණ, විනිවිදභාවයෙන් යුතු අස්වනු මිල යෝජනා ඉදිරිපත් කිරීමේ පහසුකම් සපයන තාක්ෂණික වේදිකාවකි (Platform Provider).
                </p>

                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 font-semibold">
                    ⚠️ වැදගත් දැනුම්දීම (Settlement Outside Platform):<br>
                    {{ __('legal.settlement_notice') }} අස්වනු භාරදීම, ප්‍රවාහනය සහ අස්වැන්නේ නියමිත මිල ගෙවීම ගොවි මහතා සහ අනුමත ගැනුම්කරු අතර සෘජුවම සිදුවේ. වේදිකාව කිසිදු අස්වනු මුදල් ගනුදෙනුවක් භාර නොගන්නා අතර, ඒ පිළිබඳ අතරමැදියෙකු ලෙස ක්‍රියා නොකරයි.
                </div>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. ලකුණු ක්‍රමය (Points System)</h2>
                <p>
                    {{ __('legal.points_nature') }} ලකුණු යනු ගොවිපොළ වේදිකාව තුළ සේවා (මිල යෝජනා ඉදිරිපත් කිරීම, අමතර දැන්වීම් පළකිරීම, ප්‍රවර්ධනයන්) ලබාගැනීමට පමණක් අදාළ වන තාක්ෂණික සේවා ඒකක වේ.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. ගොවීන්ගේ සහ ගැනුම්කරුවන්ගේ වගකීම්</h2>
                <ul class="list-disc pl-5 space-y-1">
                    <li>ගොවි මහතුන් විසින් පළකරන අස්වැන්නේ ප්‍රමාණය, ගුණාත්මක තත්ත්වය (Grade A/B/C) සහ විස්තර නිවැරදි විය යුතුය.</li>
                    <li>මිල යෝජනා ඉදිරිපත් කරන ගැනුම්කරුවන් තමන් ඉදිරිපත් කරන මිලට සැබෑ වටිනාකම ගෙවීමට බැඳී සිටින අතර ව්‍යාජ මිල යෝජනා (fake offers) ඉදිරිපත් කිරීම සපුරා තහනම්ය.</li>
                    <li>ව්‍යාජ තොරතුරු සපයන හෝ මිල යෝජනාව අනුමත වූ පසු අස්වැන්න මිලදී නොගන්නා ගැනුම්කරුවන් සම්බන්ධයෙන් ගොවීන්ට වාර්තා (Report Buyer) කළ හැකි අතර, එවැනි ගැනුම්කරුවන් ස්ථිරවම වේදිකාවෙන් අත්හිටුවනු ලැබේ (Ban).</li>
                </ul>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. නීතිමය අධිකරණ බලය</h2>
                <p>
                    මෙම සේවා කොන්දේසි ශ්‍රී ලංකා ප්‍රජාතාන්ත්‍රික සමාජවාදී ජනරජයේ නීතියට යටත් වන අතර ඊට අදාළ ඕනෑම නෛතික කටයුත්තක් ශ්‍රී ලංකා අධිකරණ බල ප්‍රදේශය තුළ විසඳිය යුතුය.
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
