@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', __('legal.points_title'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="glass-card space-y-6">
        <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                {{ __('legal.points_title') }}
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ $isEn ? 'Prepaid Platform Service Units Policy' : 'ලකුණු භාවිතය සහ ප්‍රතිපත්ති මාලාව (Prepaid Platform Service Units Policy)' }}
            </p>
        </div>

        <div class="prose dark:prose-invert max-w-none text-sm leading-relaxed space-y-4 text-gray-700 dark:text-gray-300">
            <div class="p-4 rounded-xl bg-primary-50 dark:bg-primary-950/40 border border-primary-300 dark:border-primary-800 text-primary-900 dark:text-primary-100">
                <h3 class="font-bold text-base mb-1">{{ $isEn ? 'Legal Character:' : 'නීතිමය ස්වභාවය (Legal Character):' }}</h3>
                <p>
                    {{ __('points.non_refundable_notice') }}
                </p>
            </div>

            @if($isEn)
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. What are Govipola Points?</h2>
                <p>
                    Govipola Points are not currency, cryptocurrency, or bank deposits. They are prepaid software service units used solely for actions inside the Govipola platform.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. Actions Using Points</h2>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Placing or Updating a Bid:</strong> 1 Point per action.</li>
                    <li><strong>Extra Harvest Listing Beyond Free Slots:</strong> 20 Points.</li>
                    <li><strong>Listing Boost (6h / 24h / 48h):</strong> Configured boost fee.</li>
                    <li><strong>Featured or Urgent Badges:</strong> Configured promotional fee.</li>
                </ul>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. Strict No-Refund Policy</h2>
                <p>
                    Purchased points cannot be redeemed for cash or transferred between accounts under any circumstances.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Immutable Ledger & Daily Reconciliation</h2>
                <p>
                    Every point credit or debit is recorded in an immutable append-only ledger verified by automated nightly reconciliation audits.
                </p>
            @else
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. ලකුණු (Points) යනු මොනවාද?</h2>
                <p>
                    ගොවිපොළ වේදිකාවේ "ලකුණු" යනු ඩිජිටල් මුදල්, ක්‍රිප්ටෝ මුදල් හෝ බැංකු තැන්පතුවක් නොවේ. ඒවා ගොවිපොළ වේදිකාව තුළ සපයනු ලබන මෘදුකාංග සේවාවන් ලබාගැනීම සඳහා පමණක් නිර්මාණය කර ඇති පූර්ව-ගෙවුම් සේවා ඒකක වේ (Prepaid Service Units).
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. ලකුණු වැයවන අවස්ථා</h2>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>ලංසුවක් තැබීම / යාවත්කාලීන කිරීම:</strong> ලකුණු 1 බැගින්.</li>
                    <li><strong>නොමිලේ හිමිවන සීමාව ඉක්මවා අමතර අස්වනු දැන්වීමක් පළකිරීම:</strong> ලකුණු 20 ක්.</li>
                    <li><strong>දැන්වීම් ප්‍රමුඛතා ප්‍රවර්ධනය (Listing Boost):</strong> පැය 6, පැය 24, හෝ පැය 48 කාලසීමාව සඳහා නියමිත ලකුණු ගණන.</li>
                    <li><strong>විශේෂාංග දැන්වීමක් (Featured) හෝ හදිසි අලෙවියක් (Urgent) ලෙස ඉස්මතු කිරීම.</strong></li>
                </ul>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. මුදල් ආපසු නොගෙවීමේ ප්‍රතිපත්තිය (Strict No Refunds)</h2>
                <p>
                    මිලදී ගත් ලකුණු කිසිදු හේතුවක් මත නැවත මුදල් බවට පරිවර්තනය කළ නොහැකි අතර, පරිශීලකයින් අතර පැවරිය නොහැක (Non-transferable). ගොවි මහතුන් වෙත ලකුණු මුදල් ලෙස ගෙවීමක් සිදුනොකෙරේ.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. නිරවද්‍යතාව සහ විගණන ප්‍රතිසන්ධානය (Nightly Reconciliation)</h2>
                <p>
                    සෑම ලකුණු එකතු කිරීමක් හෝ අඩු කිරීමක්ම වෙනස් කළ නොහැකි ද්විත්ව සටහන් ලෙජරයක (Point Ledger) සටහන් වන අතර, පද්ධතිය මඟින් දිනපතා ස්වයංක්‍රීය විගණනයක් (Daily Reconciliation Audit) පවත්වා ගනු ලැබේ.
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
