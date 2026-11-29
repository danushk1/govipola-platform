<?php

namespace App\Filament\Pages;

use App\Models\PlatformSetting;
use App\Services\AuditLogger;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class PayHereSettings extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-credit-card';
    protected static \UnitEnum|string|null $navigationGroup = 'Points & Finance';
    protected static ?string $navigationLabel = 'Payment Gateway Settings';
    protected static ?string $title = 'Online Payment Gateway & Sandbox Configuration';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.pages.payhere-settings';

    public string $gatewayName = 'Online Payment Gateway';
    public string $checkoutUrl = '';
    public string $merchantId = '1220000';
    public string $merchantSecret = 'test_secret_key_govipola';
    public string $appId = '';
    public string $appSecret = '';
    public bool $isSandbox = true;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->isFinance());
    }

    public function mount(): void
    {
        $this->gatewayName = (string) PlatformSetting::get('payment_gateway_name', 'Online Payment Gateway');
        $this->checkoutUrl = (string) PlatformSetting::get('payment_gateway_checkout_url', '');
        $this->merchantId = (string) PlatformSetting::get(
            'payhere_merchant_id',
            config('services.payhere.merchant_id', '1220000')
        );
        $this->merchantSecret = (string) PlatformSetting::get(
            'payhere_merchant_secret',
            config('services.payhere.merchant_secret', 'test_secret_key_govipola')
        );
        $this->appId = (string) PlatformSetting::get(
            'payhere_app_id',
            config('services.payhere.app_id', '')
        );
        $this->appSecret = (string) PlatformSetting::get(
            'payhere_app_secret',
            config('services.payhere.app_secret', '')
        );
        $sandboxRaw = PlatformSetting::get('payhere_sandbox');
        $this->isSandbox = $sandboxRaw !== null && $sandboxRaw !== ''
            ? filter_var($sandboxRaw, FILTER_VALIDATE_BOOLEAN)
            : (bool) config('services.payhere.sandbox', true);
    }

    public function saveSettings(): void
    {
        $this->validate([
            'gatewayName' => ['required', 'string', 'max:100'],
            'checkoutUrl' => ['nullable', 'url', 'max:255'],
            'merchantId' => ['required', 'string', 'max:100'],
            'merchantSecret' => ['required', 'string', 'max:255'],
            'appId' => ['nullable', 'string', 'max:150'],
            'appSecret' => ['nullable', 'string', 'max:255'],
        ]);

        $actorId = auth()->id();

        PlatformSetting::set('payment_gateway_name', trim($this->gatewayName), $actorId);
        PlatformSetting::set('payment_gateway_checkout_url', trim($this->checkoutUrl), $actorId);
        PlatformSetting::set('payhere_merchant_id', trim($this->merchantId), $actorId);
        PlatformSetting::set('payhere_merchant_secret', trim($this->merchantSecret), $actorId);
        PlatformSetting::set('payhere_app_id', trim($this->appId), $actorId);
        PlatformSetting::set('payhere_app_secret', trim($this->appSecret), $actorId);
        PlatformSetting::set('payhere_sandbox', $this->isSandbox ? '1' : '0', $actorId);

        AuditLogger::log(
            action: 'settings.payment_gateway_updated',
            subject: null,
            oldValues: null,
            newValues: [
                'gateway_name' => trim($this->gatewayName),
                'merchant_id' => trim($this->merchantId),
                'sandbox' => $this->isSandbox,
                'has_app_id' => filled($this->appId),
            ],
            actor: auth()->user()
        );

        Notification::make()
            ->title('Payment Gateway Settings Saved')
            ->body($this->isSandbox
                ? 'Gateway configured in Sandbox Testing Mode.'
                : 'Gateway configured in Live Production Mode.')
            ->success()
            ->send();
    }

    public function applyDefaultSandbox(): void
    {
        $this->gatewayName = 'Online Payment Gateway';
        $this->checkoutUrl = '';
        $this->merchantId = '1220000';
        $this->merchantSecret = 'test_secret_key_govipola';
        $this->isSandbox = true;
        $this->saveSettings();
    }
}
