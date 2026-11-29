<?php

namespace App\Services\Payments;

use App\Models\PointPack;
use App\Models\PointPurchase;
use App\Models\User;

interface PaymentGateway
{
    /**
     * Initiate a point purchase.
     *
     * @param  array<string, mixed>  $extraData
     */
    public function initiatePurchase(User $user, PointPack $pack, string $idempotencyKey, array $extraData = []): PointPurchase;

    /**
     * Process an incoming server-to-server webhook notification.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, purchase_id: ?string, message: string}
     */
    public function handleWebhook(array $payload, ?string $signature = null): array;
}
