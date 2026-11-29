<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Listing;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FarmerToolsController extends Controller
{
    public function __construct(
        protected QrCodeService $qrService
    ) {}

    /**
     * Section 12.7: Gate QR board printable card.
     */
    public function gateQr(Request $request): View
    {
        $farmer = $request->user();
        if (! $farmer || ! $farmer->isFarmer()) {
            abort(403, 'Unauthorized.');
        }

        $shopUrl = route('shop.show', ['shopSlug' => $farmer->shop_slug ?: $farmer->id]) . '?src=qr';
        $qrSvg = $this->qrService->generateSvg($shopUrl, 260);

        return view('farmer.gate-qr', compact('farmer', 'shopUrl', 'qrSvg'));
    }

    /**
     * Section 12.7: Sales Notebook (ගොවිපොළ ඉතිරි කිරීම් පොත).
     */
    public function salesNotebook(Request $request): View
    {
        $farmer = $request->user();
        if (! $farmer || ! $farmer->isFarmer()) {
            abort(403, 'Unauthorized.');
        }

        $wonBids = Bid::with('listing')
            ->whereHas('listing', fn ($q) => $q->where('farmer_id', $farmer->id))
            ->where('status', Bid::STATUS_WON)
            ->latest()
            ->get();

        $totalKgSold = $wonBids->sum('requested_quantity_kg');
        $totalAgreedValue = $wonBids->sum(fn ($b) => $b->totalValue());

        // Group by crop
        $cropBreakdown = $wonBids->groupBy('listing.crop_name')->map(function ($bids) {
            return [
                'kg' => $bids->sum('requested_quantity_kg'),
                'total_rs' => $bids->sum(fn ($b) => $b->totalValue()),
                'deals' => $bids->count(),
            ];
        });

        return view('farmer.sales-notebook', compact('farmer', 'wonBids', 'totalKgSold', 'totalAgreedValue', 'cropBreakdown'));
    }

    /**
     * Export Sales Notebook to CSV.
     */
    public function exportSalesCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $farmer = $request->user();
        if (! $farmer || ! $farmer->isFarmer()) {
            abort(403, 'Unauthorized.');
        }

        $wonBids = Bid::with('listing')
            ->whereHas('listing', fn ($q) => $q->where('farmer_id', $farmer->id))
            ->where('status', Bid::STATUS_WON)
            ->latest()
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="govipola_sales_' . date('Y_m_d') . '.csv"',
        ];

        $callback = function () use ($wonBids) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($handle, ['Date', 'Crop', 'Quantity (kg)', 'Price per kg (Rs.)', 'Agreed Total (Rs.)', 'Status']);

            foreach ($wonBids as $bid) {
                fputcsv($handle, [
                    $bid->created_at->format('Y-m-d H:i'),
                    $bid->listing?->crop_name ?? 'N/A',
                    $bid->requested_quantity_kg,
                    number_format((float)$bid->bid_amount_per_kg, 2),
                    number_format((float)$bid->totalValue(), 2),
                    'WON / AGREED',
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
