<?php

namespace App\Notifications;

use App\Models\PointPurchase;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BankSlipStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public PointPurchase $purchase,
        public string $status,
        public int $newBalance = 0,
        public ?string $reason = null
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
        if ($this->status === 'approved') {
            return [
                'type' => 'bank_slip_approved',
                'title' => 'බැංකු තැන්පතු පත්‍රිකාව අනුමතයි!',
                'message' => "+{$this->purchase->points} Points ඔබගේ ගිණුමට බැර කරන ලදී. නව ශේෂය: {$this->newBalance} Points.",
                'purchase_id' => $this->purchase->id,
                'url' => route('points.index'),
            ];
        }

        if ($this->status === 'rejected') {
            return [
                'type' => 'bank_slip_rejected',
                'title' => 'බැංකු තැන්පතු පත්‍රිකාව ප්‍රතික්ෂේප විය',
                'message' => 'හේතුව: ' . ($this->reason ?? 'පත්‍රිකාව වලංගු නොවේ.'),
                'purchase_id' => $this->purchase->id,
                'url' => route('points.index'),
            ];
        }

        return [
            'type' => 'bank_slip_submitted',
            'title' => 'බැංකු තැන්පතු පත්‍රිකාව ලැබී ඇත',
            'message' => "{$this->purchase->points} Points (රු. " . number_format((float) $this->purchase->amount_rs, 2) . ') පරීක්ෂාවෙන් පසු අනුමත කෙරේ.',
            'purchase_id' => $this->purchase->id,
            'url' => route('points.index'),
        ];
    }
}
