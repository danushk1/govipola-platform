<?php

namespace App\Notifications;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOfferReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Listing $listing,
        public User $buyer,
        public Bid $bid,
        public bool $wasUpdated = false
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $isVehicle = $this->listing->isVehicle();
        $itemTitle = $isVehicle ? $this->listing->localizedListingTitle() : $this->listing->crop_name;
        $priceFormatted = number_format((float) $this->bid->bid_amount_per_kg, $isVehicle ? 0 : 2);

        $title = $this->wasUpdated
            ? 'මිල යෝජනාවක් යාවත්කාලීන විය!'
            : 'නව මිල යෝජනාවක් ලැබී ඇත!';

        $message = $isVehicle
            ? "{$this->buyer->name} විසින් {$itemTitle} සඳහා රු. {$priceFormatted} ක මිල යෝජනාවක් යොමු කර ඇත."
            : "{$this->buyer->name} විසින් {$itemTitle} (" . number_format((float) $this->bid->requested_quantity_kg, 0) . " kg) සඳහා රු. {$priceFormatted}/kg ක මිල යෝජනාවක් යොමු කර ඇත.";

        return [
            'type' => 'new_offer_received',
            'title' => $title,
            'message' => $message,
            'listing_id' => $this->listing->id,
            'listing_title' => $itemTitle,
            'bid_id' => $this->bid->id,
            'buyer_name' => $this->buyer->name,
            'url' => route('farmer.dashboard'),
        ];
    }
}
