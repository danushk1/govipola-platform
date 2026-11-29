<?php

namespace Modules\Advertising\Services;

use Modules\Advertising\Models\AdInvoice;

class AdInvoicePdfService
{
    public function __construct(
        protected AdSettingsService $settings
    ) {}

    /**
     * Generate a clean, standalone RFC-valid PDF 1.4 binary for an AdInvoice (no third-party dependency required).
     */
    public function renderPdfBytes(AdInvoice $invoice): string
    {
        $invoice->loadMissing(['advertiser', 'campaign']);

        $issuerName = $this->settings->string('invoice_issuer_name', 'Govipola Agri Tech (Pvt) Ltd');
        $issuerAddress = $this->settings->string('invoice_issuer_address', 'Dambulla, Sri Lanka');
        $taxId = $this->settings->string('invoice_tax_id', '');

        $lines = [
            $issuerName . ($taxId ? " (VAT/Tax ID: {$taxId})" : ''),
            $issuerAddress,
            str_repeat('-', 72),
            'ADVERTISING INVOICE / RECEIPT',
            'Invoice No : ' . $invoice->invoice_number,
            'Status     : ' . strtoupper($invoice->status),
            'Issued At  : ' . ($invoice->issued_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i')),
            'Paid At    : ' . ($invoice->paid_at?->format('Y-m-d H:i') ?? 'Pending'),
            str_repeat('-', 72),
            'Bill To    : ' . ($invoice->advertiser?->business_name ?? 'Advertiser'),
            'Contact    : ' . ($invoice->advertiser?->contact_name ?? '') . ' (' . ($invoice->advertiser?->contact_phone ?? '') . ')',
            'Campaign   : ' . $invoice->campaign_id,
            str_repeat('-', 72),
            'ITEMS:',
        ];

        foreach ((array) $invoice->line_items as $item) {
            $label = substr((string) ($item['label'] ?? $item['slot_key'] ?? 'Ad Slot'), 0, 38);
            $days = (int) ($item['days'] ?? 1);
            $amt = number_format((float) ($item['line_total_rs'] ?? 0), 2);
            $lines[] = sprintf('  %-38s %3dd   %s %10s', $label, $days, $invoice->currency, $amt);
        }

        $lines[] = str_repeat('-', 72);
        $lines[] = sprintf('Subtotal : %s %s', $invoice->currency, number_format((float) $invoice->subtotal_rs, 2));
        $lines[] = sprintf('Discount : -%s %s', $invoice->currency, number_format((float) $invoice->discount_rs, 2));
        $lines[] = sprintf('VAT (%.2f%%): %s %s', (float) $invoice->vat_rate_pct, $invoice->currency, number_format((float) $invoice->vat_rs, 2));
        $lines[] = sprintf('TOTAL    : %s %s', $invoice->currency, number_format((float) $invoice->total_rs, 2));
        $lines[] = str_repeat('-', 72);
        $lines[] = 'Thank you for advertising on Govipola.';

        $stream = "BT\n/F1 10 Tf\n48 770 Td\n14 TL\n";
        foreach ($lines as $i => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->asciiSafe($line));
            if ($i === 0) {
                $stream .= "({$escaped}) Tj\n";
            } else {
                $stream .= "T* ({$escaped}) Tj\n";
            }
        }
        $stream .= "ET\n";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    protected function asciiSafe(string $text): string
    {
        return (string) preg_replace('/[^\x20-\x7E]/', ' ', $text);
    }
}
