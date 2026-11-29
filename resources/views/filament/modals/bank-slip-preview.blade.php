@php
    $url = $record->slipPublicUrl();
    $isPdf = $record->isPdfSlip();
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-xl bg-gray-50 dark:bg-gray-800 p-3 text-xs border border-gray-200 dark:border-gray-700">
        <div>
            <span class="text-gray-400 block">User</span>
            <strong class="text-gray-900 dark:text-white">{{ $record->user?->name ?? 'User' }}</strong>
            <span class="block font-mono text-[11px] text-gray-500">{{ $record->user?->phone }}</span>
        </div>
        <div>
            <span class="text-gray-400 block">Amount</span>
            <strong class="text-emerald-600 dark:text-emerald-400">Rs. {{ number_format((float)$record->amount_rs, 2) }}</strong>
        </div>
        <div>
            <span class="text-gray-400 block">Points</span>
            <strong class="text-gray-900 dark:text-white">+{{ $record->points }} pts</strong>
        </div>
        <div>
            <span class="text-gray-400 block">Status</span>
            <strong class="uppercase text-gray-900 dark:text-white">{{ $record->status }}</strong>
        </div>
    </div>

    @if($url)
        <div class="rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-100 dark:bg-gray-950 p-2 text-center">
            @if($isPdf)
                <iframe src="{{ $url }}" class="w-full h-[460px] rounded-xl border-0 bg-white"></iframe>
            @else
                <img src="{{ $url }}" alt="Bank Deposit Slip" class="max-h-[480px] mx-auto rounded-xl object-contain shadow">
            @endif
        </div>
        <div class="flex items-center justify-between text-xs text-gray-500">
            <span>ℹ️ Note: Slip files are automatically deleted 7 days after approval or rejection.</span>
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-600 hover:underline">
                Open Original File in New Tab ↗
            </a>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-8 text-center text-sm text-gray-500">
            No receipt file attached (or automatically purged after 7-day retention window).
        </div>
    @endif
</div>
