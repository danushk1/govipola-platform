<?php

namespace App\Services\Notify;

use App\Services\WhatsAppGatewayClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppChannel implements NotificationChannelInterface
{
    public function send(string $toPhone, string $message, array $metadata = []): bool
    {
        $driver = (string) config('services.whatsapp.driver', env('WHATSAPP_DRIVER', 'wa_gateway'));
        $apiUrl = config('services.whatsapp.url', env('WHATSAPP_API_URL'));
        $apiToken = config('services.whatsapp.token', env('WHATSAPP_API_TOKEN'));

        if ($driver === 'log') {
            Log::info("[Govipola WhatsApp [log]] To: {$toPhone} | Msg: {$message}");
            return true;
        }

        // Route via local Baileys wa-gateway daemon unless Cloud API URL is explicitly configured
        if ($driver === 'wa_gateway' || empty($apiUrl)) {
            try {
                $sent = app(WhatsAppGatewayClient::class)->sendMessage($toPhone, $message);
                Log::info('[Govipola WhatsApp Gateway Dispatch]', [
                    'to' => $toPhone,
                    'delivered' => $sent,
                ]);
                return $sent;
            } catch (Throwable $e) {
                Log::warning("[Govipola WhatsApp Gateway Exception] To: {$toPhone} | Error: {$e->getMessage()}");
                return false;
            }
        }

        try {
            // Strip leading '+' for standard WhatsApp international recipient formats
            $cleanPhone = ltrim($toPhone, '+');

            $response = Http::withToken($apiToken)
                ->timeout(5)
                ->post($apiUrl, [
                    'messaging_product' => 'whatsapp',
                    'to' => $cleanPhone,
                    'type' => 'text',
                    'text' => [
                        'preview_url' => true,
                        'body' => $message,
                    ],
                ]);

            if ($response->successful()) {
                Log::info("[Govipola WhatsApp Dispatched] To: {$toPhone} | Status: {$response->status()}");
                return true;
            }

            Log::error("[Govipola WhatsApp Failed] To: {$toPhone} | Status: {$response->status()} | Body: {$response->body()}");
            return false;
        } catch (Throwable $e) {
            Log::error("[Govipola WhatsApp Exception] To: {$toPhone} | Error: {$e->getMessage()}");
            return false;
        }
    }
}
