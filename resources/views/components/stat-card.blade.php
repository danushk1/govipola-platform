@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'green', // 'green' | 'gold' | 'slate'
])

@php
    $valueColors = match ($accent) {
        'gold' => 'text-gold-600 dark:text-gold-400',
        'slate' => 'text-[#1F2937] dark:text-white',
        default => 'text-primary-700 dark:text-emerald-400',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-200/80 bg-white p-4 sm:p-5 shadow-sm dark:border-gray-800 dark:bg-darkbg-800']) }}>
    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#6B7280] dark:text-gray-400">
        {{ $label }}
    </span>
    <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold tracking-tight {{ $valueColors }}">
        {{ $value }}
    </div>
    @if($hint)
        <p class="mt-1 text-xs text-[#6B7280] dark:text-gray-400">{{ $hint }}</p>
    @endif
</div>
