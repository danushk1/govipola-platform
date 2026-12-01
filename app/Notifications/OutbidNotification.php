<?php

namespace App\Notifications;

use App\Models\Bid;
use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OutbidNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Listing $listing,
        public Bid $bid,
        public int $newRank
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
            'type' => 'outbid',
            'title' => 'ඔබගේ මිල යෝජනාව #1 ස්ථානයෙන් පහළට ගොස් ඇත!',
            'message' => "{$this->listing->crop_name} සඳහා වූ ඔබේ මිල යෝජනාව #{$this->newRank} ස්ථානයට පත්ව ඇත. ඔබේ මිල වැඩි කර #1 ස්ථානය ලබාගන්න.",
            'listing_id' => $this->listing->id,
            'listing_title' => $this->listing->crop_name,
            'new_rank' => $this->newRank,
            'url' => route('listings.show', $this->listing),
        ];
    }
}
