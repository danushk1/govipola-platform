<?php

namespace App\Services;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Generate raw SVG string for a given payload/URL.
     */
    public function generateSvg(string $payload, int $size = 280): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        return $writer->writeString($payload);
    }

    /**
     * Generate base64 data URI for direct <img src="..."> embedding.
     */
    public function generateDataUri(string $payload, int $size = 280): string
    {
        $svg = $this->generateSvg($payload, $size);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
