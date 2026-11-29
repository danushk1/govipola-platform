<?php

namespace App\Services\Notify;

class NotificationGatewayManager
{
    public function __construct(
        protected SmsChannel $smsChannel,
        protected WhatsAppChannel $whatsAppChannel
    ) {}

    public function sendSms(string $toPhone, string $message, array $metadata = []): bool
    {
        return $this->smsChannel->send($toPhone, $message, $metadata);
    }

    public function sendWhatsApp(string $toPhone, string $message, array $metadata = []): bool
    {
        return $this->whatsAppChannel->send($toPhone, $message, $metadata);
    }

    /**
     * Dispatch notification across all active channels.
     */
    public function dispatchBroadcast(string $toPhone, string $message, array $metadata = []): void
    {
        $this->smsChannel->send($toPhone, $message, $metadata);
        $this->whatsAppChannel->send($toPhone, $message, $metadata);
    }
}
