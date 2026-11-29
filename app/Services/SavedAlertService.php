<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\SavedAlert;
use App\Models\User;
use App\Notifications\ListingMatchingAlertNotification;
use App\Services\Notify\NotificationGatewayManager;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SavedAlertService
{
    public function __construct(
        protected AuditLogger $auditLogger,
        protected NotificationGatewayManager $notifyManager
    ) {}

    /**
     * Create or retrieve a saved alert for a crop and optional district.
     */
    public function createAlert(User $user, string $cropName, ?string $district = null, ?string $ip = null): SavedAlert
    {
        $cleanCrop = trim($cropName);
        $cleanDistrict = $district ? trim($district) : null;

        if (empty($cleanCrop)) {
            throw new InvalidArgumentException('Crop name is required for alerts.');
        }

        // Limit user to max 25 saved alerts
        if ($user->savedAlerts()->count() >= 25) {
            throw new InvalidArgumentException('You have reached the maximum limit of 25 saved alerts.');
        }

        return DB::transaction(function () use ($user, $cleanCrop, $cleanDistrict, $ip) {
            $alert = SavedAlert::firstOrCreate([
                'user_id' => $user->id,
                'crop_name' => $cleanCrop,
                'district' => $cleanDistrict,
            ], [
                'created_at' => now(),
            ]);

            AuditLogger::log(
                action: 'alert.created',
                subject: $alert,
                oldValues: null,
                newValues: [
                    'crop_name' => $cleanCrop,
                    'district' => $cleanDistrict,
                ],
                actor: $user
            );

            return $alert;
        });
    }

    /**
     * Delete an existing saved alert.
     */
    public function deleteAlert(User $user, int $alertId, ?string $ip = null): void
    {
        $alert = SavedAlert::where('id', $alertId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $alert->delete();

        AuditLogger::log(
            action: 'alert.deleted',
            subject: $alert,
            actor: $user
        );
    }

    /**
     * Notify all buyers who subscribed to alerts matching the newly listed harvest.
     */
    public function notifySubscribers(Listing $listing): int
    {
        $subscribers = SavedAlert::where('crop_name', $listing->crop_name)
            ->where(function ($q) use ($listing) {
                $q->whereNull('district')
                  ->orWhere('district', $listing->district);
            })
            ->where('user_id', '!=', $listing->farmer_id)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter()
            ->unique('id');

        $notifiedCount = 0;

        foreach ($subscribers as $buyer) {
            // In-app / database notification
            $buyer->notify(new ListingMatchingAlertNotification($listing));
            $notifiedCount++;

            // SMS / WhatsApp alert dispatch
            if ($buyer->phone) {
                $msg = sprintf(
                    "Govipola Alert: New %s harvest listed in %s (%d kg). View lot: %s",
                    $listing->crop_name,
                    $listing->district,
                    $listing->total_quantity_kg,
                    route('listings.show', $listing->id)
                );
                $this->notifyManager->sendSms($buyer->phone, $msg);
            }
        }

        return $notifiedCount;
    }
}
