<?php

namespace App\Notifications;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BidAcceptedWinnerNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Listing $listing,
        public Bid $bid,
        public User $farmer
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
        return [
            'type' => 'bid_accepted',
            'title' => 'ඔබේ මිල යෝජනාව පිළිගන්නා ලදී!',
            'message' => "ගොවියා {$this->farmer->name} ඔබේ මිල යෝජනාව පිළිගත්තේය. සම්බන්ධ වන්න: {$this->farmer->phone}",
            'listing_id' => $this->listing->id,
            'listing_title' => $this->listing->crop_name,
            'farmer_phone' => $this->farmer->phone,
            'farmer_name' => $this->farmer->name,
            'bid_amount_per_kg' => (float) $this->bid->bid_amount_per_kg,
            'quantity_kg' => (float) $this->bid->requested_quantity_kg,
            'url' => route('listings.show', $this->listing),
        ];
    }
}
