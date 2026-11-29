<x-filament-panels::page>
    <div style="max-width: 960px;">
        <form wire:submit.prevent="save" class="space-y-6">
            <x-filament::section>
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                    <div>
                        <h2 style="font-size:16px; font-weight:700; margin:0;">Locale Copy &amp; SEO Settings</h2>
                        <p style="font-size:12px; opacity:0.75; margin:4px 0 0;">All changes are cached for 60s and audit logged.</p>
                    </div>
                    <div style="display:flex; gap:6px;">
                        @foreach (['en' => 'English (EN)', 'si' => 'සිංහල (SI)', 'ta' => 'தமிழ் (TA)'] as $loc => $lbl)
                            <x-filament::button
                                type="button"
                                wire:click="setLocaleTab('{{ $loc }}')"
                                :color="$activeLocale === $loc ? 'success' : 'gray'"
                            >
                                {{ $lbl }}
                            </x-filament::button>
                        @endforeach
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px; margin-top:18px;">
                    <div>
                        <label class="block text-xs font-bold mb-1">Wordmark ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.wordmark.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Hero Badge ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.badge.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm" required>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="block text-xs font-bold mb-1">H1 Slogan ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.slogan.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm" required>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="block text-xs font-bold mb-1">Subline ({{ strtoupper($activeLocale) }})</label>
                        <textarea rows="2" wire:model="fields.subline.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm" required></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Primary Sell CTA ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.cta_sell.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Primary Buy CTA ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.cta_buy.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Produce Tile Label ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.tile_produce_label.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Produce Category Description ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.category_produce_desc.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Produce Tile Alt Text ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.tile_produce_alt.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Vehicles Tile Label ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.tile_vehicles_label.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Vehicles Category Description ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.category_vehicles_desc.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Vehicles Tile Alt Text ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.tile_vehicles_alt.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">SEO Title ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.seo_title.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">SEO Meta Description ({{ strtoupper($activeLocale) }})</label>
                        <input type="text" wire:model="fields.seo_description.{{ $activeLocale }}" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <h2 style="font-size:16px; font-weight:700; margin:0 0 12px;">Brand Logo, Vertical Tiles, Image Limit &amp; Footer Social Links</h2>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px;">
                    <div>
                        <label class="block text-xs font-bold mb-1">Max Image Upload Size (KB)</label>
                        <input type="number" min="128" max="10240" wire:model="maxImageKb" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Contact Email</label>
                        <input type="email" wire:model="contactEmail" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Contact Phone</label>
                        <input type="text" wire:model="contactPhone" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Facebook URL</label>
                        <input type="url" wire:model="socialFacebook" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">YouTube URL</label>
                        <input type="url" wire:model="socialYoutube" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">WhatsApp URL</label>
                        <input type="url" wire:model="socialWhatsapp" class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px; margin-top:14px;">
                    <div>
                        <label class="block text-xs font-bold mb-1">Logo Upload (WebP)</label>
                        <input type="file" wire:model="logoUpload" accept="image/*" class="text-xs w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Vegetables &amp; Fruits Tile Photo</label>
                        <input type="file" wire:model="produceTileUpload" accept="image/*" class="text-xs w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Vehicles Tile Photo</label>
                        <input type="file" wire:model="vehiclesTileUpload" accept="image/*" class="text-xs w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Open Graph Share Image</label>
                        <input type="file" wire:model="ogImageUpload" accept="image/*" class="text-xs w-full">
                    </div>
                </div>

                <div style="margin-top:18px; display:flex; justify-content:flex-end;">
                    <x-filament::button type="submit" color="success" style="background-color:#047857; color:#ffffff; font-weight:700;">
                        Save Brand Settings
                    </x-filament::button>
                </div>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
