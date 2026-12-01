<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingMatchingAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Listing $listing
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'saved_alert_match',
            'title' => 'නව අස්වැන්නක් ලැයිස්තුගත කර ඇත (' . $this->listing->crop_name . ')',
            'message' => sprintf(
                'ඔබගේ විමසුමට ගැලපෙන නව %s අස්වැන්නක් %s දිස්ත්‍රික්කයෙන් ලැයිස්තුගත කරන ලදී. ප්‍රමාණය: %s kg (ශ්‍රේණිය: %s). දැන්ම ඔබේ මිල යොමු කරන්න!',
                $this->listing->crop_name,
                $this->listing->district,
                number_format($this->listing->total_quantity_kg),
                $this->listing->quality_grade
            ),
            'listing_id' => $this->listing->id,
            'crop_name' => $this->listing->crop_name,
            'district' => $this->listing->district,
            'action_url' => route('listings.show', $this->listing->id),
            'created_at' => now()->toIso8601String(),
        ];
    }
}
