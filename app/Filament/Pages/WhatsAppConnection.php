<?php

namespace App\Filament\Pages;

use App\Models\WaGatewayState;
use App\Services\WhatsAppGatewayClient;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class WhatsAppConnection extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static \UnitEnum|string|null $navigationGroup = 'System';
    protected static ?string $navigationLabel = 'WhatsApp Gateway';
    protected static ?string $title = 'WhatsApp Gateway Session & QR';
    protected string $view = 'filament.pages.whatsapp-connection';

    public bool $gatewayOnline = false;
    public string $status = 'disconnected';
    public ?string $connectedPhone = null;
    public ?string $connectedAt = null;
    public ?string $lastHeartbeat = null;
    public ?string $qrCode = null;

    public string $manualPairPhone = '0770000001';
    public string $testPhone = '';
    public string $testText = 'Govipola WhatsApp Gateway: Test notification successful!';

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->refreshStatus();
    }

    public function refreshStatus(): void
    {
        $client = app(WhatsAppGatewayClient::class);
        $res = $client->getStatus();

        $this->gatewayOnline = (bool) ($res['online'] ?? false);
        $this->status = $res['status'] ?? 'disconnected';
        $this->connectedPhone = $res['connected_phone'] ?? null;
        $this->connectedAt = $res['connected_at'] ?? null;
        $this->lastHeartbeat = $res['last_heartbeat_at'] ?? null;

        if ($this->gatewayOnline && $this->status === 'waiting_qr') {
            $freshQr = $client->getQr();
            if ($freshQr) {
                $this->qrCode = $freshQr;
            }
        } else {
            $this->qrCode = null;
        }
    }

    public function startGateway(): void
    {
        $client = app(WhatsAppGatewayClient::class);
        $res = $client->startSession();

        $this->gatewayOnline = (bool) ($res['online'] ?? false);

        if (! $this->gatewayOnline) {
            $this->status = 'disconnected';
            $this->qrCode = null;

            Notification::make()
                ->title('WhatsApp Gateway Service Offline')
                ->body('Please start the Node.js wa-gateway service (node wa-gateway/index.js) on port 3000 to generate a real scannable WhatsApp QR code.')
                ->danger()
                ->send();
            return;
        }

        $this->status = $res['status'] ?? 'waiting_qr';
        $this->qrCode = $res['qr'] ?? $client->getQr();

        if ($this->status === 'connected') {
            Notification::make()
                ->title('WhatsApp Already Connected!')
                ->body('Your saved WhatsApp Web session resumed automatically.')
                ->success()
                ->send();
            $this->refreshStatus();
            return;
        }

        Notification::make()
            ->title('Official WhatsApp QR Ready')
            ->body('Open WhatsApp on your phone -> Linked Devices -> Link a Device and scan the QR code.')
            ->success()
            ->send();
    }

    public function connectSimulatedSession(): void
    {
        $phone = trim($this->manualPairPhone);
        if (empty($phone)) {
            $phone = '+94770000001';
        }

        $state = WaGatewayState::instance();
        $state->status = WaGatewayState::STATUS_CONNECTED;
        $state->connected_phone = $phone;
        $state->connected_at = now();
        $state->last_heartbeat_at = now();
        $state->save();

        $this->refreshStatus();

        Notification::make()
            ->title('Sandbox Session Connected!')
            ->body("Simulated session linked to {$phone} for local order/bid alert testing.")
            ->success()
            ->send();
    }

    public function disconnectGateway(): void
    {
        $client = app(WhatsAppGatewayClient::class);
        $client->disconnectSession();

        Notification::make()
            ->title('Disconnected')
            ->body('WhatsApp Gateway session terminated.')
            ->warning()
            ->send();

        $this->refreshStatus();
    }

    public function sendTestMessage(): void
    {
        $this->validate([
            'testPhone' => ['required', 'string', 'min:9'],
            'testText' => ['required', 'string', 'min:2'],
        ]);

        $client = app(WhatsAppGatewayClient::class);
        $sent = $client->sendMessage($this->testPhone, $this->testText);

        if ($sent) {
            Notification::make()
                ->title('Message Dispatched')
                ->body("WhatsApp message delivered to {$this->testPhone}")
                ->success()
                ->send();
        } else {
            $reason = $client->getLastError() ?: 'Could not deliver WhatsApp message. Link a real WhatsApp account via QR or activate Sandbox Mode.';

            Notification::make()
                ->title('Send Failed')
                ->body($reason)
                ->danger()
                ->send();
        }
    }
}
