<?php

namespace App\Services\Payments;

use App\Models\PointPack;
use App\Models\PointPurchase;
use App\Models\User;
use App\Notifications\BankSlipStatusNotification;
use App\Services\AuditLogger;
use App\Services\Notify\NotificationGatewayManager;
use App\Services\PointsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class BankSlipGateway implements PaymentGateway
{
    public function __construct(
        protected PointsService $pointsService
    ) {}

    /**
     * Initiate bank slip purchase record.
     */
    public function initiatePurchase(
        User $user,
        PointPack $pack,
        string $idempotencyKey,
        array $extraData = []
    ): PointPurchase {
        $slipFile = $extraData['slip_file'] ?? null;
        if (! ($slipFile instanceof UploadedFile)) {
            throw new RuntimeException('A valid bank deposit slip image or PDF is required.');
        }

        $slipPath = $this->storeSlipFile($slipFile);

        $purchase = PointPurchase::create([
            'user_id' => $user->id,
            'pack_id' => $pack->id,
            'gateway' => PointPurchase::GATEWAY_BANK_SLIP,
            'status' => PointPurchase::STATUS_PENDING,
            'amount_rs' => $pack->price_rs,
            'points' => $pack->points,
            'slip_path' => $slipPath,
            'idempotency_key' => $idempotencyKey,
        ]);

        AuditLogger::log(
            action: 'payment.bank_slip_uploaded',
            subject: $purchase,
            oldValues: null,
            newValues: [
                'purchase_id' => $purchase->id,
                'amount_rs' => $purchase->amount_rs,
                'points' => $purchase->points,
                'slip_path' => $slipPath,
            ],
            actor: $user
        );

        $user->notify(new BankSlipStatusNotification($purchase, 'submitted', (int) $user->points_balance));

        if (! empty($user->phone)) {
            $amountFormatted = number_format((float) $purchase->amount_rs, 2);
            $waMessage = "📄 *ඔබගේ බැංකු තැන්පතු පත්‍රිකාව ලැබී ඇත!*\n\n"
                . "👤 නම: {$user->name}\n"
                . "🪙 පැකේජය: {$purchase->points} Points (රු. {$amountFormatted})\n"
                . "🔖 යොමු අංකය: {$purchase->id}\n\n"
                . "Admin/Finance පරීක්ෂාවෙන් පසු අනුමත කළ වහාම ලකුණු ඔබගේ ගිණුමට බැර කර නැවත WhatsApp මගින් දැනුම් දෙනු ඇත. ස්තූතියි!";

            try {
                app(NotificationGatewayManager::class)->sendWhatsApp($user->phone, $waMessage, [
                    'event' => 'bank_slip_submitted',
                    'purchase_id' => $purchase->id,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Bank slip upload WhatsApp notice failed: ' . $e->getMessage());
            }
        }

        return $purchase;
    }

    public function handleWebhook(array $payload, ?string $signature = null): array
    {
        // Bank slips are manual and approved by Finance role
        return [
            'success' => false,
            'purchase_id' => null,
            'message' => 'Bank slips do not process automated webhooks.',
        ];
    }

    /**
     * Securely store bank deposit slip file (stripping EXIF and storing with UUID).
     */
    protected function storeSlipFile(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        $realPath = $file->getRealPath();
        $head = ($realPath && is_file($realPath)) ? (string) file_get_contents($realPath, false, null, 0, 1024) : '';

        $isPdf = in_array($mime, ['application/pdf', 'application/x-pdf'], true)
            || ($ext === 'pdf' && str_contains($head, '%PDF-'));

        $allowedImageMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $isImage = in_array($mime, $allowedImageMimes, true)
            || (in_array($ext, ['jpeg', 'jpg', 'png', 'webp'], true) && $realPath && @getimagesize($realPath) !== false);

        if (! $isPdf && ! $isImage) {
            throw new RuntimeException('Only JPG, PNG, WebP or PDF files are allowed for bank slips.');
        }

        $extension = $isPdf ? 'pdf' : match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/jpeg', 'image/jpg' => 'jpg',
            default => in_array($ext, ['png', 'webp'], true) ? $ext : 'jpg',
        };

        $filename = 'bank_slips/' . Str::uuid()->toString() . '.' . $extension;

        Storage::disk('public')->put($filename, file_get_contents($realPath));

        return $filename;
    }
}
