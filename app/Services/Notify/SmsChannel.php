<?php

namespace App\Services\Notify;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsChannel implements NotificationChannelInterface
{
    protected string $driver;
    protected ?string $apiUrl;
    protected ?string $apiKey;
    protected ?string $senderId;

    public function __construct()
    {
        $this->driver = config('services.sms.driver', env('SMS_DRIVER', 'log'));
        $this->apiUrl = config('services.sms.url', env('SMS_GATEWAY_URL'));
        $this->apiKey = config('services.sms.api_key', env('SMS_API_KEY'));
        $this->senderId = config('services.sms.sender_id', env('SMS_SENDER_ID', 'Govipola'));
    }

    public function send(string $toPhone, string $message, array $metadata = []): bool
    {
        if ($this->driver === 'log' || empty($this->apiUrl)) {
            Log::info("[Govipola SMS [{$this->driver}]] To: {$toPhone} | Sender: {$this->senderId} | Msg: {$message}");
            return true;
        }

        try {
            $response = Http::timeout(5)->post($this->apiUrl, [
                'api_key' => $this->apiKey,
                'sender_id' => $this->senderId,
                'recipient' => $toPhone,
                'message' => $message,
            ]);

            if ($response->successful()) {
                Log::info("[Govipola SMS Dispatched] To: {$toPhone} | Status: {$response->status()}");
                return true;
            }

            Log::error("[Govipola SMS Failed] To: {$toPhone} | Status: {$response->status()} | Body: {$response->body()}");
            return false;
        } catch (Throwable $e) {
            Log::error("[Govipola SMS Exception] To: {$toPhone} | Error: {$e->getMessage()}");
            return false;
        }
    }
}
