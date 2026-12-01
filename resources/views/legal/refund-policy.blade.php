@extends('layouts.app')

@php
    $isEn = app()->getLocale() === 'en';
    $brandWordmark = app(\App\Services\BrandManager::class)->wordmark(app()->getLocale());
@endphp

@section('title', ($isEn ? 'Refund Policy' : 'මුදල් ආපසු ගෙවීමේ ප්‍රතිපත්තිය') . ' — ' . $brandWordmark)

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="glass-card space-y-6">
        <div class="border-b border-gray-200 dark:border-gray-700 pb-4">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                මුදල් ආපසු ගෙවීමේ ප්‍රතිපත්තිය (Refund Policy)
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Govipola Prepaid Digital Service Credits &amp; Payment Dispute Resolution Policy
            </p>
        </div>

        <div class="prose dark:prose-invert max-w-none text-sm leading-relaxed space-y-5 text-gray-700 dark:text-gray-300">
            <!-- Sinhala Main Policy -->
            <div class="p-4 rounded-xl bg-primary-50 dark:bg-primary-950/40 border border-primary-300 dark:border-primary-800 text-primary-900 dark:text-primary-100">
                <h2 class="font-bold text-base mb-1">1. පූර්ව-ගෙවුම් ඩිජිටල් සේවා ලකුණු (Non-Refundable Service Credits)</h2>
                <p>
                    ගොවිපොළ (Govipola) වේදිකාව තුළ මිලදී ගනු ලබන ලකුණු (Points / Service Credits) යනු පූර්ව-ගෙවුම් ඩිජිටල් සේවා ඒකක වේ.
                    ලකුණු ඔබගේ ගිණුමට බැර කළ පසු, ඒවා <strong>කිසිදු හේතුවක් මත ආපසු මුදල් ලෙස ලබා ගැනීමට (Non-refundable) හෝ මුදල් බවට පරිවර්තනය කර ආපසු ගැනීමට (Non-withdrawable) නොහැකිය</strong>.
                </p>
            </div>

            <div class="space-y-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. තාක්ෂණික දෝෂ සහ දෙවරක් මුදල් අයවීම් (Technical Errors &amp; Duplicate Charges)</h2>
                <p>
                    ගෙවීමක් සිදු කිරීමේදී යම් තාක්ෂණික දෝෂයක් හේතුවෙන් මුදල් අය වී ලකුණු ගිණුමට බැර නොවූ අවස්ථාවකදී හෝ එකම ඇණවුම සඳහා දෙවරක් මුදල් අය වූ (Duplicate Charge) අවස්ථාවකදී:
                </p>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>ගනුදෙනුව සිදු වී <strong>පැය 48ක් ඇතුළත</strong> ඔබගේ ගනුදෙනු යොමු අංකය (Transaction Reference / Order ID) සමඟ අපගේ සහාය සේවාව (Support) වෙත දැනුම් දිය යුතුය.</li>
                    <li>අපගේ මූල්‍ය කණ්ඩායම විසින් ගෙවීම් දත්ත පරීක්ෂා කර තහවුරු කිරීමෙන් පසු, අදාළ මුදල <strong>වැඩ කරන දින 7ක් ඇතුළත</strong> ඔබ මුදල් ගෙවූ මුල් ගෙවීම් ක්‍රමය (Original Payment Method) වෙතම ආපසු ගෙවනු ලැබේ.</li>
                </ul>
            </div>

            <div class="space-y-2">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. අස්වනු සහ වෙළඳපොළ ගනුදෙනු</h2>
                <p>
                    ගොවිපොළ වේදිකාව ගොවීන් සහ ගැනුම්කරුවන් අතර සෘජු අස්වනු මිලදී ගැනීම් සඳහා මුදල් රැස් කිරීම හෝ රඳවා තබා ගැනීම සිදු නොකරයි. එබැවින් අස්වනු හුවමාරු සම්බන්ධ ඕනෑම මුදල් ගෙවීමක් හෝ ආපසු ගෙවීමක් සෘජුවම ගොවියා සහ ගැනුම්කරු අතර සිදු විය යුතුය.
                </p>
            </div>

            <!-- English Summary Section -->
            <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700 space-y-3">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">English Summary — Refund Policy</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>
                        <strong>Prepaid Digital Service Credits (Non-Refundable):</strong>
                        Points / Service Credits purchased on Govipola are prepaid digital service credits used solely for platform features (such as submitting price offers and listing promotions). Once credited to your account, they are strictly non-refundable, non-transferable, and non-withdrawable as cash.
                    </li>
                    <li>
                        <strong>Technical Errors or Duplicate Charges:</strong>
                        If a technical error occurs during payment (e.g., your card/account is charged without points being credited) or if you experience a duplicate charge, please contact Govipola Support within <strong>48 hours</strong> with your transaction reference number. Once verified, approved refunds will be processed back to the <strong>original payment method within 7 working days</strong>.
                    </li>
                    <li>
                        <strong>Direct Harvest Transactions:</strong>
                        Govipola does not collect, hold, or process payments for agricultural harvests or vehicles. All marketplace purchases take place directly between the seller and the buyer.
                    </li>
                </ul>
            </div>

            <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex flex-wrap items-center gap-4 text-xs font-bold">
                <a href="{{ route('legal.contact') }}" class="text-primary-700 dark:text-gold-400 underline hover:opacity-80">
                    {{ $isEn ? 'Contact Support →' : 'සහාය සේවාව සම්බන්ධ කරගන්න →' }}
                </a>
                <a href="{{ route('legal.points-packages') }}" class="text-primary-700 dark:text-gold-400 underline hover:opacity-80">
                    {{ $isEn ? 'View Points Packages →' : 'ලකුණු පැකේජ බලන්න →' }}
                </a>
                <a href="{{ route('legal.points') }}" class="text-primary-700 dark:text-gold-400 underline hover:opacity-80">
                    {{ $isEn ? 'Points Policy →' : 'ලකුණු ප්‍රතිපත්තිය →' }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
