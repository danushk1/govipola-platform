@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', __('legal.privacy_title'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="glass-card space-y-6">
        <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                {{ __('legal.privacy_title') }}
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ $isEn ? 'Compliant with Sri Lanka Personal Data Protection Act No. 9 of 2022 · Version 1.0' : 'ශ්‍රී ලංකා පෞද්ගලික දත්ත ආරක්ෂණ පනත (2022 අංක 09) ට අනුකූලයි · Version 1.0' }}
            </p>
        </div>

        <div class="prose dark:prose-invert max-w-none text-sm leading-relaxed space-y-4 text-gray-700 dark:text-gray-300">
            @if($isEn)
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. Sri Lanka Data Protection Commitment</h2>
                <p>
                    {{ __('legal.pdpa_compliance') }} Govipola strictly adheres to the principles of the Personal Data Protection Act No. 9 of 2022, including Data Minimisation, Purpose Limitation, and strong encryption controls.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. Data We Collect & How We Protect It</h2>
                <ul class="list-disc pl-5 space-y-2">
                    <li>
                        <strong>National Identity Card (NIC):</strong> Stored strictly encrypted at rest using AES-256-GCM, with a keyed cryptographic HMAC blind index for duplicate prevention.
                    </li>
                    <li>
                        <strong>Mobile Phone Number:</strong> Verified via OTP. Phone numbers are only shared between the farmer and the accepted buyer once a price offer is officially accepted.
                    </li>
                    <li>
                        <strong>Semi-Blind Offer Leaderboard:</strong> Public users and competing buyers never see your exact offer price or full identity (masked format only, with competitor prices shown as Rs. *** 🔒).
                    </li>
                </ul>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. Your Rights</h2>
                <p>
                    Under Sri Lanka PDPA, you have the right to access, correct, export, or request deletion of your personal data.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Immutable Audit Logging</h2>
                <p>
                    For fraud prevention and dispute resolution, offer acceptances, rejections, and moderation actions are stored in append-only audit logs.
                </p>
            @else
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. ශ්‍රී ලංකා පුද්ගලික දත්ත ආරක්ෂණ ප්‍රතිපත්තිය</h2>
                <p>
                    {{ __('legal.pdpa_compliance') }} ගොවිපොළ වේදිකාව ශ්‍රී ලංකා පෞද්ගලික දත්ත ආරක්ෂණ පනතේ (Personal Data Protection Act, No. 9 of 2022) මූලධර්ම දැඩිව පිළිපදින අතර, දත්ත අවම කිරීම (Data Minimisation), අරමුණ සීමා කිරීම (Purpose Limitation) සහ දැඩි ආරක්ෂණ ක්‍රමවේද අනුගමනය කරයි.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. අප රැස්කරන දත්ත සහ ඒවා ආරක්ෂා කරන ආකාරය</h2>
                <ul class="list-disc pl-5 space-y-2">
                    <li>
                        <strong>ජාතික හැඳුනුම්පත් අංකය (NIC):</strong> ඔබගේ හැඳුනුම්පත් අංකය දත්ත සමුදාය තුළ ගබඩා කරනු ලබන්නේ AES-256-GCM මඟින් සංකේතනය (Encrypted at rest) කිරීමෙන් අනතුරුව පමණි. ද්විත්ව ලියාපදිංචිවීම් වැළැක්වීම සඳහා ක්‍රිප්ටෝග්‍රැෆික් හැෂ් (HMAC Blind Index) එකක් පමණක් සෙවුම් සඳහා යොදාගැනේ.
                    </li>
                    <li>
                        <strong>දුරකථන අංකය:</strong> OTP (One-Time Password) හරහා තහවුරු කරනු ලබන අතර, මිල යෝජනාවක් අනුමත කළ විට පමණක් ගොවියා සහ අනුමත ගැනුම්කරු අතර එකිනෙකාගේ අංක හුවමාරු වේ.
                    </li>
                    <li>
                        <strong>අර්ධ-රහස්‍ය මිල යෝජනා පුවරුව (Semi-blind Leaderboard):</strong> වෙනත් ගැනුම්කරුවන්ට හෝ මහජනතාවට ඔබගේ මිල යෝජනාව හෝ සම්පූර්ණ අනන්‍යතාවය කිසිවිටෙකත් ප්‍රදර්ශනය නොකෙරේ (නම සහ දුරකථනය සඟවා Nimal T. - 077****452 ලෙස සහ මිල රු. *** 🔒 ලෙස පමණක් පෙන්වනු ලැබේ).
                    </li>
                </ul>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. පරිශීලක දත්ත අයිතිවාසිකම් (User Rights)</h2>
                <p>
                    පනත යටතේ ඔබට ඔබගේ දත්ත පරිශීලනය කිරීමේ, සංශෝධනය කිරීමේ, වේදිකාවෙන් ඉවත් කරගැනීමේ (Right to be Forgotten) සහ දත්ත අපනයනය කිරීමේ අයිතිය හිමිවේ.
                </p>

                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. විගණන ලඝු-සටහන් (Audit Logging)</h2>
                <p>
                    ආරක්ෂාව සහ වංචා වැළැක්වීම සඳහා සියලුම මිල යෝජනා භාරගැනීම්, ප්‍රතික්ෂේප කිරීම් සහ පරිපාලන තීරණ සංශෝධනය කළ නොහැකි විගණන සටහන් (Immutable Audit Logs) ලෙස සුරක්ෂිතව පවත්වාගනු ලැබේ.
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
