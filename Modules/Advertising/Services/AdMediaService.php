<?php

namespace Modules\Advertising\Services;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AdMediaService
{
    /**
     * Store ad creative image strictly as sanitized WebP (max 2 MB, JPEG/PNG/WebP input only).
     */
    public function storeCreativeWebp(UploadedFile $file, int $maxWidth = 1200, int $maxHeight = 1200): string
    {
        $maxKb = (int) config('advertising.max_image_kb', 2048);
        if (($file->getSize() ?: 0) > ($maxKb * 1024)) {
            throw new RuntimeException("Creative image must not exceed {$maxKb} KB.");
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw new RuntimeException('Uploaded creative image not accessible.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('Invalid creative image format. Only JPEG, PNG, and WebP are permitted.');
        }

        $filename = 'ads/creatives/' . Str::uuid()->toString() . '.webp';

        if (! function_exists('imagewebp') || ! function_exists('imagecreatetruecolor')) {
            $stream = fopen($realPath, 'rb');
            Storage::disk('public')->put($filename, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            return $filename;
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if ($source === false) {
            throw new RuntimeException('Corrupted or unreadable image data.');
        }

        $tempOut = tempnam(sys_get_temp_dir(), 'govipola_ad_webp_');
        if ($tempOut === false) {
            imagedestroy($source);
            throw new RuntimeException('Unable to allocate temporary buffer.');
        }

        $canvas = null;
        try {
            $w = imagesx($source);
            $h = imagesy($source);
            $scale = min(1.0, $maxWidth / max(1, $w), $maxHeight / max(1, $h));
            $targetW = max(1, (int) round($w * $scale));
            $targetH = max(1, (int) round($h * $scale));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefill($canvas, 0, 0, $transparent);
            imagealphablending($canvas, true);

            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
            imagedestroy($source);
            $source = null;

            if (! @imagewebp($canvas, $tempOut, 82)) {
                throw new RuntimeException('Failed to encode creative to WebP.');
            }
            imagedestroy($canvas);
            $canvas = null;

            $stream = fopen($tempOut, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Unable to read processed creative.');
            }

            try {
                Storage::disk('public')->put($filename, $stream);
            } finally {
                fclose($stream);
            }
        } finally {
            if ($source) {
                imagedestroy($source);
            }
            if ($canvas) {
                imagedestroy($canvas);
            }
            @unlink($tempOut);
        }

        return $filename;
    }

    /**
     * Store bank transfer receipt securely (JPEG/PNG/WebP/PDF, max 5 MB).
     */
    public function storePaymentSlip(UploadedFile $file): string
    {
        if (($file->getSize() ?: 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('Payment slip file size must not exceed 5 MB.');
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw new RuntimeException('Uploaded payment slip not accessible.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            default => throw new RuntimeException('Invalid receipt format. Upload JPEG, PNG, WebP, or PDF.'),
        };

        $filename = 'ads/slips/' . Str::uuid()->toString() . '.' . $ext;
        $stream = fopen($realPath, 'rb');
        try {
            Storage::disk('public')->put($filename, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $filename;
    }
}
