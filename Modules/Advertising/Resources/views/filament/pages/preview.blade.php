<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex items-center justify-between rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Test Mode</h2>
                <p class="text-xs text-gray-500">When active, admins can preview sample ads in storefront slots (`?ad_preview=1`).</p>
            </div>
            <button type="button" wire:click="toggleTestMode"
                    class="rounded-xl px-4 py-2 text-xs font-bold {{ $testMode ? 'bg-emerald-600 text-white' : 'bg-gray-200 dark:bg-gray-800 text-gray-800 dark:text-gray-200' }}">
                {{ $testMode ? 'Test Mode: ON' : 'Test Mode: OFF' }}
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($this->getSlots() as $slot)
                <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <strong class="text-sm">{{ $slot->label_en }} ({{ $slot->key }})</strong>
                        <span class="text-xs px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">{{ $slot->format }}</span>
                    </div>
                    <div class="text-xs text-gray-500 mb-3">
                        Size: {{ $slot->width }}x{{ $slot->height }} &middot; Device: {{ $slot->device }} &middot; Day Rs. {{ number_format((float) $slot->price_day_rs, 0) }}
                    </div>
                    <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-4 text-center text-xs text-gray-500">
                        Sample Preview Slot (`{{ $slot->width }}x{{ $slot->height }}`) &middot; Badge: Ad / දැන්වීම / விளம்பரம்
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
