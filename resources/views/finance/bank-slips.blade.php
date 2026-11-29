@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isSi = $locale === 'si';
    $currency = \App\Support\LocaleHelper::currency($locale);
@endphp

@section('title', $isSi ? 'බැංකු තැන්පතු අනුමැතිය' : 'Finance Approval Queue')

@section('content')
<x-sidebar-shell role="auto">
<div class="space-y-8"
     x-data="{
         rejectModal: false,
         selectedPurchaseId: null,
         rejectionReason: '',
         openReject(id) {
             this.selectedPurchaseId = id;
             this.rejectionReason = '';
             this.rejectModal = true;
         }
     }">

    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
                {{ $isSi ? 'බැංකු තැන්පතු පත්‍රිකා අනුමැතිය' : 'Finance Approval Queue' }}
            </h1>
            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-1">
                {{ $isSi
                    ? 'ගැනුම්කරුවන් සහ ගොවීන් විසින් ඉදිරිපත් කරන ලද බැංකු තැන්පතු පරීක්ෂා කර ලකුණු අනුමත කිරීම'
                    : 'Review bank deposit slips submitted by buyers and farmers before crediting points.' }}
            </p>
        </div>
        <a href="{{ route('points.index') }}" class="btn-secondary !text-xs !py-2">
            ← {{ $isSi ? 'ආපසු ලකුණු පුවරුවට' : 'Back to Points' }}
        </a>
    </div>

    <!-- Pending Queue Table -->
    <div class="space-y-4">
        <h2 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-amber-500 animate-pulse"></span>
            {{ $isSi ? 'අනුමැතිය අපේක්ෂිත පත්‍රිකා' : 'Pending Deposit Slips' }} ({{ $pendingSlips->total() }})
        </h2>

        <div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-darkbg-800 shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="border-b border-gray-200 dark:border-gray-700 bg-gray-50/80 dark:bg-darkbg-900 text-gray-600 dark:text-gray-400 font-semibold">
                        <tr>
                            <th class="px-4 py-3">{{ $isSi ? 'දිනය' : 'Date' }}</th>
                            <th class="px-4 py-3">{{ $isSi ? 'පරිශීලකයා' : 'User' }}</th>
                            <th class="px-4 py-3">{{ $isSi ? 'පැකේජය' : 'Pack' }}</th>
                            <th class="px-4 py-3">{{ $isSi ? 'වටිනාකම' : 'Amount' }}</th>
                            <th class="px-4 py-3">{{ $isSi ? 'ලකුණු' : 'Points' }}</th>
                            <th class="px-4 py-3">{{ $isSi ? 'තැන්පතු පත්‍රිකාව' : 'Slip' }}</th>
                            <th class="px-4 py-3 text-right">{{ $isSi ? 'ක්‍රියාමාර්ග' : 'Actions' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($pendingSlips as $slip)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-darkbg-900/40 transition">
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $slip->created_at->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $slip->user->name }}</div>
                                    <div class="text-[11px] text-gray-500">{{ $slip->user->phone }} ({{ $slip->user->role }})</div>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-700 dark:text-gray-300">
                                    {{ $slip->pack?->name ?? 'Standard Pack' }}
                                </td>
                                <td class="px-4 py-3 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                    {{ $currency }} {{ number_format($slip->amount_rs, 2) }}
                                </td>
                                <td class="px-4 py-3 font-black text-primary-700 dark:text-gold-400 whitespace-nowrap">
                                    {{ $slip->points }} {{ __('points.label') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($slip->slip_path)
                                        <a href="{{ asset('storage/' . $slip->slip_path) }}" target="_blank" class="inline-flex items-center gap-1 text-primary-700 dark:text-gold-400 font-bold hover:underline">
                                            <span>{{ $isSi ? 'පත්‍රිකාව බලන්න' : 'View Slip' }}</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    @else
                                        <span class="text-gray-400">{{ $isSi ? 'ගොනුවක් නැත' : 'No file' }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <!-- Approve Form -->
                                    <form method="POST" action="{{ route('finance.bank-slips.approve', $slip->id) }}" class="inline-block"
                                          @submit="if (!confirm('{{ $isSi ? 'මෙම බැංකු තැන්පතුව අනුමත කර ලකුණු බැර කිරීමට විශ්වාසද?' : 'Approve this bank deposit slip and credit points?' }}')) $event.preventDefault()">
                                        @csrf
                                        <button type="submit" class="btn-primary !text-xs !py-1.5 !px-3 cursor-pointer">
                                            ✓ {{ $isSi ? 'අනුමත කරන්න' : 'Approve' }}
                                        </button>
                                    </form>

                                    <!-- Reject Button -->
                                    <button type="button" @click="openReject('{{ $slip->id }}')"
                                            class="btn-danger !text-xs !py-1.5 !px-3 inline-block cursor-pointer">
                                        ✕ {{ $isSi ? 'ප්‍රතික්ෂේප කරන්න' : 'Reject' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    {{ $isSi ? 'අනුමැතිය අපේක්ෂිත බැංකු තැන්පතු පත්‍රිකා කිසිවක් නොමැත.' : 'No pending bank deposit slips.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($pendingSlips->hasPages())
                <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                    {{ $pendingSlips->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Rejection Modal -->
    <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div class="glass-card max-w-md w-full p-6 space-y-4" @click.away="rejectModal = false">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                {{ $isSi ? 'බැංකු තැන්පතුව ප්‍රතික්ෂේප කිරීම' : 'Reject Bank Deposit Slip' }}
            </h3>
            <p class="text-xs text-gray-600 dark:text-gray-400">
                {{ $isSi
                    ? 'ප්‍රතික්ෂේප කිරීමට හේතුව ඇතුළත් කිරීම අනිවාර්ය වන අතර එය විගණන ලඝු සටහන් (Audit Log) තුළ ලේඛනගත වේ.'
                    : 'A rejection reason is required and will be recorded in the audit log.' }}
            </p>

            <form :action="'{{ url('/finance/bank-slips') }}/' + selectedPurchaseId + '/reject'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="modal_reason" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1">
                        {{ $isSi ? 'හේතුව' : 'Reason' }} *
                    </label>
                    <textarea id="modal_reason" name="reason" rows="3" required x-model="rejectionReason"
                              placeholder="{{ $isSi ? 'අස්පැහැදිලි පත්‍රිකාවකි / ගිණුමට මුදල් ලැබී නොමැත / වැරදි මුදල් ප්‍රමාණයකි' : 'Unclear slip / Payment not received / Incorrect amount' }}"
                              class="input-field text-xs"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="rejectModal = false" class="btn-secondary !text-xs !py-2">
                        {{ $isSi ? 'අවලංගු කරන්න' : 'Cancel' }}
                    </button>
                    <button type="submit" class="btn-danger !text-xs !py-2">
                        {{ $isSi ? 'ප්‍රතික්ෂේප කිරීම තහවුරු කරන්න' : 'Confirm Rejection' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-sidebar-shell>
@endsection
