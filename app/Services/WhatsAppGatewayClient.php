<?php

namespace App\Services;

use App\Models\WaGatewayState;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppGatewayClient
{
    protected string $baseUrl;
    protected string $secret;
    protected ?string $lastError = null;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.wa_gateway.base_url', 'http://127.0.0.1:3000'), '/');
        $this->secret = config('services.wa_gateway.secret', 'govipola-wa-secret-token-32-chars');
    }

    /**
     * Get the live status from the Node.js wa-gateway service, or fallback to database state.
     */
    public function getStatus(): array
    {
        try {
            $response = $this->sendSignedRequest('GET', '/status');
            if ($response->successful()) {
                $data = $response->json() ?? [];
                $data['online'] = true;

                // Sync real connected state to DB for visibility across app
                $state = WaGatewayState::instance();
                if (($data['status'] ?? null) === 'connected' && ! empty($data['connected_phone'])) {
                    $state->status = WaGatewayState::STATUS_CONNECTED;
                    $state->connected_phone = $data['connected_phone'];
                    $state->connected_at = $state->connected_at ?? now();
                    $state->last_heartbeat_at = now();
                    $state->save();
                }

                return $data;
            }
        } catch (\Throwable $e) {
            // Live daemon offline
        }

        $state = WaGatewayState::instance();
        return [
            'online' => false,
            'status' => $state->status,
            'connected_phone' => $state->connected_phone,
            'connected_at' => $state->connected_at?->toIso8601String(),
            'last_heartbeat_at' => $state->last_heartbeat_at?->toIso8601String(),
        ];
    }

    /**
     * Start the real WhatsApp Web session and get the authentic WhatsApp QR Data URL.
     */
    public function startSession(): array
    {
        try {
            $response = $this->sendSignedRequest('POST', '/start', [], 8);
            if ($response->successful() && $response->json()) {
                $data = $response->json();
                $data['online'] = true;
                if (! empty($data['qr'])) {
                    $data['qr'] = $this->formatQrAsImage($data['qr']);
                }
                return $data;
            }
        } catch (\Throwable $e) {
            Log::warning('wa-gateway startSession unreachable: ' . $e->getMessage());
        }

        return [
            'online' => false,
            'status' => 'disconnected',
            'qr' => null,
            'error' => 'Live WhatsApp Node service is not running on ' . $this->baseUrl,
        ];
    }

    /**
     * Disconnect and logout current session.
     */
    public function disconnectSession(): bool
    {
        try {
            $this->sendSignedRequest('POST', '/logout');
        } catch (\Throwable $e) {
            // Safe fallback
        }

        $state = WaGatewayState::instance();
        $state->status = WaGatewayState::STATUS_DISCONNECTED;
        $state->connected_phone = null;
        $state->save();

        return true;
    }

    /**
     * Get the current authentic QR code Data URL from the running wa-gateway daemon.
     * Returns null when daemon is offline or QR is not ready (never fabricates a fake QR).
     */
    public function getQr(): ?string
    {
        try {
            $response = $this->sendSignedRequest('GET', '/qr');
            if ($response->successful()) {
                $qr = $response->json('qr');
                if (! empty($qr)) {
                    return $this->formatQrAsImage($qr);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('wa-gateway getQr unreachable: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Ensure any raw QR string returned by wa-gateway is converted into a compact PNG Data URL.
     */
    protected function formatQrAsImage(string $qr): string
    {
        if (str_starts_with($qr, 'data:image/')) {
            return $qr;
        }

        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'scale' => 6,
            'imageBase64' => true,
        ]);

        return (new QRCode($options))->render($qr);
    }

    /**
     * Get the last human-readable error returned by wa-gateway.
     */
    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Send a transactional WhatsApp message via the gateway.
     */
    public function sendMessage(string $phone, string $message): bool
    {
        $this->lastError = null;

        try {
            $response = $this->sendSignedRequest('POST', '/send', [
                'phone' => $phone,
                'message' => $message,
            ]);

            if ($response->successful() && ($response->json('success') ?? true)) {
                return true;
            }

            $this->lastError = $response->json('error')
                ?: ('WhatsApp gateway returned HTTP ' . $response->status());

            Log::warning('wa-gateway /send returned non-success', [
                'phone' => $phone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (\Throwable $e) {
            $this->lastError = 'WhatsApp gateway service unreachable (' . $this->baseUrl . ').';

            Log::warning('wa-gateway sendMessage unreachable: ' . $e->getMessage(), [
                'phone' => $phone,
            ]);
            return false;
        }
    }

    /**
     * Send signed HMAC request to local wa-gateway service.
     */
    protected function sendSignedRequest(string $method, string $path, array $data = [], int $timeoutSeconds = 6): \Illuminate\Http\Client\Response
    {
        $timestamp = (string) time();
        $body = !empty($data) ? (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, $this->secret);

        return Http::timeout($timeoutSeconds)
            ->withHeaders([
                'X-Gateway-Timestamp' => $timestamp,
                'X-Gateway-Signature' => $signature,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->send($method, $this->baseUrl . $path, [
                'body' => $body,
            ]);
    }

    /**
     * Verify incoming webhook signature from wa-gateway.
     */
    public function verifyWebhookSignature(string $timestamp, string $body, string $receivedSignature): bool
    {
        if (abs(time() - (int)$timestamp) > 60) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $body, $this->secret);
        return hash_equals($expected, $receivedSignature);
    }
}
