<?php

namespace App\Services\Notify;

interface NotificationChannelInterface
{
    /**
     * Send notification to the designated phone number.
     *
     * @param string $toPhone E.164 normalized phone (e.g., +94771234567)
     * @param string $message Text content
     * @param array<string, mixed> $metadata Optional metadata (template id, params)
     * @return bool Success status
     */
    public function send(string $toPhone, string $message, array $metadata = []): bool;
}
