@props([
    'icon' => '🌱',
    'title',
    'description' => null,
    'actionUrl' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-3xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-white/80 dark:bg-darkbg-800/80 p-10 text-center shadow-sm']) }}>
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-cream-200 dark:bg-darkbg-900 text-3xl">
        {{ $icon }}
    </div>
    <h3 class="mt-4 text-base sm:text-lg font-extrabold text-[#1F2937] dark:text-white">
        {{ $title }}
    </h3>
    @if($description)
        <p class="mx-auto mt-1.5 max-w-md text-xs sm:text-sm text-[#6B7280] dark:text-gray-400">
            {{ $description }}
        </p>
    @endif
    @if($actionUrl && $actionLabel)
        <div class="mt-5">
            <a href="{{ $actionUrl }}" class="btn-primary text-xs sm:text-sm">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>
