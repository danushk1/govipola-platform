<?php

namespace App\Filament\Pages;

use App\Services\BrandManager;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;

class BrandSettings extends Page
{
    use WithFileUploads;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-swatch';

    protected static \UnitEnum|string|null $navigationGroup = 'Platform Management';

    protected static ?string $navigationLabel = 'Brand & Home Layout';

    protected static ?string $title = 'Brand Identity, Locale Copy & Hero Tiles';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.brand-settings';

    public array $locales = ['en', 'si', 'ta'];

    public string $activeLocale = 'en';

    /** @var array<string, array<string, string>> */
    public array $fields = [];

    public $logoUpload = null;

    public $produceTileUpload = null;

    public $vehiclesTileUpload = null;

    public $ogImageUpload = null;

    public int|string $maxImageKb = 2048;

    public string $socialFacebook = '';

    public string $socialYoutube = '';

    public string $socialWhatsapp = '';

    public string $contactEmail = '';

    public string $contactPhone = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public function mount(BrandManager $brand): void
    {
        $all = $brand->allCached();
        $textKeys = [
            'wordmark',
            'badge',
            'slogan',
            'subline',
            'cta_sell',
            'cta_buy',
            'tile_produce_label',
            'tile_vehicles_label',
            'category_produce_desc',
            'category_vehicles_desc',
            'tile_produce_alt',
            'tile_vehicles_alt',
            'seo_title',
            'seo_description',
        ];

        $this->maxImageKb = $brand->maxImageKb();
        $this->socialFacebook = $brand->get('social_facebook_url', 'all');
        $this->socialYoutube = $brand->get('social_youtube_url', 'all');
        $this->socialWhatsapp = $brand->get('social_whatsapp_url', 'all');
        $this->contactEmail = $brand->get('contact_email', 'all');
        $this->contactPhone = $brand->get('contact_phone', 'all');

        foreach ($textKeys as $key) {
            foreach ($this->locales as $loc) {
                $this->fields[$key][$loc] = $all[$key][$loc] ?? ($all[$key]['all'] ?? '');
            }
        }
    }

    public function setLocaleTab(string $locale): void
    {
        if (in_array($locale, $this->locales, true)) {
            $this->activeLocale = $locale;
        }
    }

    public function save(BrandManager $brand): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $maxKb = max(128, min(10240, (int) $this->maxImageKb));

        $this->validate([
            'fields.wordmark.*' => ['required', 'string', 'max:60'],
            'fields.badge.*' => ['required', 'string', 'max:100'],
            'fields.slogan.*' => ['required', 'string', 'max:140'],
            'fields.subline.*' => ['required', 'string', 'max:320'],
            'fields.cta_sell.*' => ['required', 'string', 'max:60'],
            'fields.cta_buy.*' => ['required', 'string', 'max:60'],
            'maxImageKb' => ['required', 'integer', 'min:128', 'max:10240'],
            'socialFacebook' => ['nullable', 'url', 'max:255'],
            'socialYoutube' => ['nullable', 'url', 'max:255'],
            'socialWhatsapp' => ['nullable', 'url', 'max:255'],
            'contactEmail' => ['nullable', 'email', 'max:120'],
            'contactPhone' => ['nullable', 'string', 'max:40'],
            'logoUpload' => ['nullable', 'image', 'max:' . $maxKb],
            'produceTileUpload' => ['nullable', 'image', 'max:' . $maxKb],
            'vehiclesTileUpload' => ['nullable', 'image', 'max:' . $maxKb],
            'ogImageUpload' => ['nullable', 'image', 'max:' . $maxKb],
        ]);

        $actor = auth()->user();

        $brand->set('max_image_kb', 'all', (string) $maxKb, $actor);
        $brand->set('social_facebook_url', 'all', trim($this->socialFacebook), $actor);
        $brand->set('social_youtube_url', 'all', trim($this->socialYoutube), $actor);
        $brand->set('social_whatsapp_url', 'all', trim($this->socialWhatsapp), $actor);
        $brand->set('contact_email', 'all', trim($this->contactEmail), $actor);
        $brand->set('contact_phone', 'all', trim($this->contactPhone), $actor);

        foreach ($this->fields as $key => $perLocale) {
            foreach ($perLocale as $loc => $val) {
                $brand->set((string) $key, (string) $loc, trim((string) $val), $actor);
            }
        }

        if ($this->logoUpload) {
            $path = $brand->storeWebpAsset($this->logoUpload, 'brand', 480, 160);
            $brand->set('logo_path', 'all', $path, $actor);
            $this->logoUpload = null;
        }

        if ($this->produceTileUpload) {
            $path = $brand->storeWebpAsset($this->produceTileUpload, 'brand', 960, 640);
            $brand->set('tile_produce_image', 'all', $path, $actor);
            $this->produceTileUpload = null;
        }

        if ($this->vehiclesTileUpload) {
            $path = $brand->storeWebpAsset($this->vehiclesTileUpload, 'brand', 960, 640);
            $brand->set('tile_vehicles_image', 'all', $path, $actor);
            $this->vehiclesTileUpload = null;
        }

        if ($this->ogImageUpload) {
            $path = $brand->storeWebpAsset($this->ogImageUpload, 'brand', 1200, 630);
            $brand->set('og_image', 'all', $path, $actor);
            $this->ogImageUpload = null;
        }

        Notification::make()
            ->title('Brand settings saved & cached copy refreshed')
            ->success()
            ->send();
    }
}
