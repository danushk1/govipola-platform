<?php

namespace App\Services;

use App\Models\Crop;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ListingService
{
    public function __construct(
        protected PointsService $pointsService,
        protected SettingsService $settings
    ) {}

    public function createListing(User $farmer, array $data, ?array $images = null, string $ip = '127.0.0.1', ?string $ua = 'CLI'): Listing
    {
        return $this->create($farmer, $data, $images, $ip, $ua);
    }

    /**
     * Create a new crop listing with atomic slot checks and multi-image WebP re-encoding.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>|null  $images
     */
    public function create(User $farmer, array $data, ?array $images, string $ip, ?string $ua): Listing
    {
        $createdListing = DB::transaction(function () use ($farmer, $data, $images, $ip, $ua) {
            // Lock farmer user record
            $lockedFarmer = User::where('id', $farmer->id)->lockForUpdate()->firstOrFail();

            if (! $lockedFarmer->isFarmer()) {
                throw new RuntimeException('Only registered farmers can create harvest listings.');
            }

            if ($lockedFarmer->is_banned) {
                throw new RuntimeException(__('auth.account_banned'));
            }

            /* -------------------------------------------------------------------------- */
            /*                 Section 3.2: Slot Check & Slot Consumption                 */
            /* -------------------------------------------------------------------------- */
            $freeSlots = $this->settings->getFreeSlots();
            $openCount = Listing::where('farmer_id', $lockedFarmer->id)
                ->where('status', 'open')
                ->count();

            $usedPaidSlot = false;

            if ($openCount >= $freeSlots) {
                // Beyond free quota: check extra_listing_slots first
                if ((int) $lockedFarmer->extra_listing_slots >= 1) {
                    $lockedFarmer->extra_listing_slots = (int) $lockedFarmer->extra_listing_slots - 1;
                    $lockedFarmer->save();
                    $usedPaidSlot = true;
                } else {
                    // Check points balance
                    $extraSlotCost = $this->settings->getExtraSlotCostPoints();
                    if ((int) $lockedFarmer->points_balance >= $extraSlotCost) {
                        $this->pointsService->consumeExtraSlot(
                            $lockedFarmer,
                            'listing_slot_' . Str::random(12),
                            $ip,
                            $ua
                        );
                        $usedPaidSlot = true;
                    } else {
                        throw new RuntimeException(
                            "You already hold {$openCount} active listings. An extra slot costs {$extraSlotCost} Points. Please buy Points to continue."
                        );
                    }
                }
            }

            $vertical = ($data['vertical'] ?? 'produce') === 'vehicles' ? 'vehicles' : 'produce';

            if ($vertical === 'vehicles') {
                $catMap = [
                    'tractors' => 'Tractors',
                    'lorries' => 'Lorries',
                    'pickups' => 'Pickups',
                    'three-wheelers' => 'Three-wheelers',
                ];
                $catSlug = (string) ($data['category_slug'] ?? 'tractors');
                $cropId = null;
                $cropName = $catMap[$catSlug] ?? ucfirst($catSlug);
                $sellingMode = 'full_only';
                $totalQty = 1.0;
                $minOrder = 1.0;
                $askingPrice = (float) ($data['asking_price_rs'] ?? 0);
                $basePrice = $askingPrice > 0 ? min(99999999.00, $askingPrice) : null;
                $rawSpecs = is_array($data['vehicle_specs'] ?? null) ? $data['vehicle_specs'] : [];
                $specs = array_filter($rawSpecs, fn ($v) => $v !== null && trim((string) $v) !== '');

                $listing = Listing::create([
                    'farmer_id' => $lockedFarmer->id,
                    'vertical' => 'vehicles',
                    'category_slug' => $catSlug,
                    'crop_id' => null,
                    'crop_name' => $cropName,
                    'title' => trim((string) $data['title']),
                    'district' => $data['district'],
                    'city' => $data['city'],
                    'selling_mode' => $sellingMode,
                    'total_quantity_kg' => $totalQty,
                    'available_quantity_kg' => $totalQty,
                    'min_order_kg' => $minOrder,
                    'quality_grade' => 'A',
                    'base_price_per_kg' => $basePrice,
                    'asking_price_rs' => $askingPrice,
                    'is_negotiable' => ! empty($data['is_negotiable']),
                    'vehicle_specs' => $specs ?: null,
                    'description' => $data['description'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                    'status' => 'open',
                    'rank_at' => now(),
                    'bump_count' => 0,
                    'used_paid_slot' => $usedPaidSlot,
                    'bids_count' => 0,
                ]);
            } else {
                /* -------------------------------------------------------------------------- */
                /*                               Crop Mapping                                 */
                /* -------------------------------------------------------------------------- */
                $cropId = null;
                $cropName = trim($data['crop_name']);
                $crop = Crop::where('name_en', $cropName)
                    ->orWhere('name_si', $cropName)
                    ->first();

                if ($crop) {
                    $cropId = $crop->id;
                    $cropName = $crop->name_si; // Standardised name in default locale
                }

                $totalQty = (float) $data['total_quantity_kg'];
                $sellingMode = $data['selling_mode'];
                $minOrder = $sellingMode === 'full_only'
                    ? $totalQty
                    : (float) ($data['min_order_kg'] ?? 1);

                $listing = Listing::create([
                    'farmer_id' => $lockedFarmer->id,
                    'vertical' => 'produce',
                    'category_slug' => $data['category_slug'] ?? null,
                    'crop_id' => $cropId,
                    'crop_name' => $cropName,
                    'district' => $data['district'],
                    'city' => $data['city'],
                    'selling_mode' => $sellingMode,
                    'total_quantity_kg' => $totalQty,
                    'available_quantity_kg' => $totalQty,
                    'min_order_kg' => $minOrder,
                    'quality_grade' => $data['quality_grade'] ?? 'A',
                    'harvest_date' => $data['harvest_date'] ?? null,
                    'description' => $data['description'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                    'status' => 'open',
                    'rank_at' => now(),
                    'bump_count' => 0,
                    'used_paid_slot' => $usedPaidSlot,
                    'bids_count' => 0,
                ]);
            }

            /* -------------------------------------------------------------------------- */
            /*           Section 4.5: Multi-Image Uploads (WebP Re-encoded)               */
            /* -------------------------------------------------------------------------- */
            if (! empty($images)) {
                $sort = 0;
                foreach (array_slice($images, 0, 5) as $image) {
                    if ($image instanceof UploadedFile) {
                        $path = $this->storeSecureWebpImage($image);
                        ListingImage::create([
                            'listing_id' => $listing->id,
                            'path' => $path,
                            'sort' => $sort++,
                        ]);
                    }
                }
            }

            AuditLogger::log(
                action: 'listing.created',
                subject: $listing,
                oldValues: null,
                newValues: [
                    'listing_id' => $listing->id,
                    'farmer_id' => $lockedFarmer->id,
                    'used_paid_slot' => $usedPaidSlot,
                    'selling_mode' => $sellingMode,
                    'total_kg' => $totalQty,
                ],
                actor: $lockedFarmer
            );

            return $listing->fresh(['images', 'farmer']);
        }, 3);

        // Phase 7: Notify buyers who saved matching crop/district alerts
        ListingRankingService::bumpCacheVersion();
        try {
            app(\App\Services\SavedAlertService::class)->notifySubscribers($createdListing);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Saved alert notification error: " . $e->getMessage());
        }

        return $createdListing;
    }

    /**
     * Verify MIME type using finfo, downscale oversized photos cleanly, re-encode to WebP,
     * strip EXIF metadata, and stream to storage without exhausting memory on mobile camera shots.
     */
    protected function storeSecureWebpImage(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw new RuntimeException('Uploaded image file not accessible.');
        }

        // 1. Verify MIME type via finfo (do not trust client-supplied headers)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($realPath);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($detectedMime, $allowedMimes, true)) {
            throw new RuntimeException('Security violation: Invalid image format. Only JPEG, PNG, and WebP are permitted.');
        }

        $filename = 'listings/' . Str::uuid()->toString() . '.webp';

        if (! function_exists('imagewebp') || ! function_exists('imagecreatetruecolor')) {
            $stream = fopen($realPath, 'rb');
            Storage::disk('public')->put($filename, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            return $filename;
        }

        // Raise memory ceiling safely while decoding high-megapixel phone camera images
        $previousLimit = ini_get('memory_limit');
        if ($this->parseMemoryBytes((string) $previousLimit) < 268435456 && $previousLimit !== '-1') {
            @ini_set('memory_limit', '256M');
        }

        $source = $this->createGdImageFromPath($realPath, $detectedMime);
        if ($source === false) {
            throw new RuntimeException('Corrupted or invalid image data.');
        }

        $tempOut = tempnam(sys_get_temp_dir(), 'govipola_webp_');
        if ($tempOut === false) {
            imagedestroy($source);
            throw new RuntimeException('Unable to allocate temporary image buffer.');
        }

        $canvas = null;
        try {
            $width = imagesx($source);
            $height = imagesy($source);
            $maxDim = 1600;

            if ($width > $maxDim || $height > $maxDim) {
                $scale = min($maxDim / $width, $maxDim / $height);
                $targetWidth = max(1, (int) round($width * $scale));
                $targetHeight = max(1, (int) round($height * $scale));
            } else {
                $targetWidth = $width;
                $targetHeight = $height;
            }

            // Convert palette/CMYK/oversized sources to truecolor canvas and release source immediately
            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefill($canvas, 0, 0, $transparent);
            imagealphablending($canvas, true);

            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            imagedestroy($source);
            $source = null;

            if (! @imagewebp($canvas, $tempOut, 82)) {
                throw new RuntimeException('Unable to encode image to WebP.');
            }
            imagedestroy($canvas);
            $canvas = null;

            $stream = fopen($tempOut, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Unable to read processed image.');
            }
            try {
                Storage::disk('public')->put($filename, $stream);
            } finally {
                fclose($stream);
            }
        } finally {
            if ($source !== null) {
                imagedestroy($source);
            }
            if ($canvas !== null) {
                imagedestroy($canvas);
            }
            @unlink($tempOut);
        }

        return $filename;
    }

    /**
     * Load GD image directly from file path (avoids duplicating full file binary in PHP memory).
     */
    protected function createGdImageFromPath(string $path, string $mime): \GdImage|false
    {
        return match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    /**
     * Parse php.ini memory_limit shorthand (e.g. 128M, 1G) into bytes.
     */
    protected function parseMemoryBytes(string $limit): int
    {
        $trimmed = trim($limit);
        if ($trimmed === '' || $trimmed === '-1') {
            return PHP_INT_MAX;
        }
        $unit = strtolower(substr($trimmed, -1));
        $bytes = (int) $trimmed;
        return match ($unit) {
            'g' => $bytes * 1024 * 1024 * 1024,
            'm' => $bytes * 1024 * 1024,
            'k' => $bytes * 1024,
            default => $bytes,
        };
    }

    /**
     * Re-encode binary image to clean WebP format.
     */
    protected function reencodeToWebp(string $binary, string $mime): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return $binary;
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            throw new RuntimeException('Corrupted or invalid image data.');
        }

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($image, null, 82);
        } else {
            imagejpeg($image, null, 82);
        }
        imagedestroy($image);
        $encoded = ob_get_clean();

        return ($encoded !== false) ? $encoded : $binary;
    }
}
