<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class ListingSoldToHigherBidNotification extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Listing>  $alternatives
     */
    public function __construct(
        public Listing $listing,
        public Collection $alternatives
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
            'type' => 'listing_sold_higher',
            'title' => 'අස්වැන්න ඉහළ වටිනාකමකට අලෙවි විය',
            'message' => 'ස්තූතියි! මෙම අස්වැන්න ඔබ ලංසු තැබූ මිලට වඩා වැඩි වටිනාකමකට අලෙවි විය. ඔබට අවශ්‍ය තවත් අස්වනු පහතින් පරීක්ෂා කර ඔබේ වටිනාකම ලබා දෙන්න.',
            'listing_id' => $this->listing->id,
            'listing_title' => $this->listing->crop_name,
            // Intentionally omit winning price and winner identity for semi-blind confidentiality
            'alternatives' => $this->alternatives->map(fn (Listing $l) => [
                'id' => $l->id,
                'crop_name' => $l->crop_name,
                'district' => $l->district,
                'available_quantity_kg' => (float) $l->available_quantity_kg,
                'url' => route('listings.show', $l),
            ])->values()->all(),
        ];
    }
}
