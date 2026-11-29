<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchasePointsRequest;
use App\Http\Requests\UploadBankSlipRequest;
use App\Models\PointPack;
use App\Models\PointPurchase;
use App\Services\Payments\BankSlipGateway;
use App\Services\Payments\PayHereGateway;
use App\Services\PointsService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PointsController extends Controller
{
    public function __construct(
        protected PointsService $pointsService,
        protected SettingsService $settings
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $packs = PointPack::where('is_active', true)
            ->orderBy('sort')
            ->get();

        $pendingPurchases = PointPurchase::where('user_id', $user->id)
            ->where('status', PointPurchase::STATUS_PENDING)
            ->with('pack')
            ->latest()
            ->get();

        $transactions = $user->pointTransactions()
            ->latest('id')
            ->take(30)
            ->get();

        return view('points.index', [
            'user' => $user,
            'packs' => $packs,
            'pendingPurchases' => $pendingPurchases,
            'extraSlotCost' => $this->settings->getExtraSlotCostPoints(),
            'bidCost' => $this->settings->getBidCostPoints(),
            'transactions' => $transactions,
            'idempotencyKey' => Str::random(40),
        ]);
    }

    /**
     * Checkout point pack via PayHere or Bank Slip selection.
     */
    public function checkout(PurchasePointsRequest $request, PayHereGateway $payHere): View|RedirectResponse
    {
        $user = $request->user();
        $pack = PointPack::findOrFail($request->input('pack_id'));
        $gateway = $request->input('gateway');
        $idempotencyKey = $request->input('idempotency_key');

        // Remember originating page (e.g. /listings/{id}, /farmer/listings/create) to return after payment
        $candidateReturn = trim((string) ($request->input('return_to') ?: url()->previous('')));
        $safeReturnTo = $this->sanitizeSameOriginReturnUrl($request, $candidateReturn);
        if ($safeReturnTo !== null) {
            $request->session()->put('points_return_to', $safeReturnTo);
        }

        if ($gateway === PointPurchase::GATEWAY_PAYHERE) {
            $purchase = $payHere->initiatePurchase($user, $pack, $idempotencyKey);
            $params = $payHere->generateCheckoutParams($purchase, $user);

            return view('points.payhere-redirect', [
                'params' => $params,
                'purchase' => $purchase,
                'isSandbox' => $payHere->isSandbox(),
                'checkoutUrl' => $payHere->getCheckoutUrl(),
                'gatewayLabel' => (string) \App\Models\PlatformSetting::get('payment_gateway_name', 'Online Payment Gateway'),
            ]);
        }

        return redirect()
            ->route('points.index')
            ->with('info', 'බැංකු තැන්පතු පත්‍රිකාව (Bank Slip) උඩුගත කිරීම සඳහා පහත පෝරමය භාවිතා කරන්න.');
    }

    /**
     * Upload Bank Deposit Slip for Finance approval.
     */
    public function uploadSlip(UploadBankSlipRequest $request, BankSlipGateway $bankSlipGateway): RedirectResponse
    {
        $user = $request->user();
        $pack = PointPack::findOrFail($request->input('pack_id'));
        $idempotencyKey = $request->input('idempotency_key');
        $file = $request->file('slip_file');

        try {
            $purchase = $bankSlipGateway->initiatePurchase($user, $pack, $idempotencyKey, [
                'slip_file' => $file,
            ]);

            return redirect()
                ->route('points.index')
                ->with('success', 'බැංකු තැන්පතු පත්‍රිකාව සාර්ථකව උඩුගත කරන ලදී. මුදල් අංශයේ (Finance) අනුමැතියෙන් පසු ලකුණු ඔබගේ ගිණුමට එක්වනු ඇත.');
        } catch (\Throwable $e) {
            $redirect = back()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }
    }

    /**
     * PayHere Server-to-Server IPN Webhook (CSRF Exempt).
     * This is the ONLY place points are granted for PayHere orders!
     */
    public function payhereNotify(Request $request, PayHereGateway $payHere): Response
    {
        $result = $payHere->handleWebhook($request->all());

        return response($result['message'], $result['success'] ? 200 : 400);
    }

    /**
     * Browser return from Online Payment Gateway.
     * Automatically verifies via Retrieval API (or local Sandbox localhost return)
     * and credits points immediately without requiring manual admin approval,
     * then returns the user straight back to the page they came from (if stored).
     */
    public function payhereReturn(Request $request, PayHereGateway $payHere): View|RedirectResponse
    {
        $orderId = trim((string) $request->query('order_id', ''));
        $purchase = null;
        $credited = false;
        $alreadyPaid = false;

        if ($orderId !== '') {
            $purchase = PointPurchase::where('id', $orderId)
                ->where('gateway', PointPurchase::GATEWAY_PAYHERE)
                ->first();

            if ($purchase) {
                $verification = $payHere->verifyAndCreditReturn(
                    $purchase,
                    $request->user(),
                    $request->getHost()
                );

                $purchase = $verification['purchase'];
                $credited = $verification['credited'];
                $alreadyPaid = $verification['already_paid'];
            }
        }

        $returnTo = $request->session()->get('points_return_to');
        if (($credited || $alreadyPaid) && $purchase && is_string($returnTo) && $returnTo !== '') {
            $request->session()->forget('points_return_to');
            $successMsg = app()->getLocale() === 'si'
                ? "✅ ගෙවීම සාර්ථකයි! +{$purchase->points} Points ඔබගේ ගිණුමට බැර කරන ලදී. දැන් ඔබට ඉදිරියට යා හැක."
                : "✅ Payment confirmed! +{$purchase->points} Points added to your balance. You can continue now.";

            return redirect()->to($returnTo)->with('success', $successMsg);
        }

        return view('points.payment-return', [
            'purchase' => $purchase,
            'credited' => $credited,
            'alreadyPaid' => $alreadyPaid,
            'returnTo' => $returnTo,
        ]);
    }

    /**
     * Allow redirecting back only to safe same-origin internal URLs (excluding payment/checkout steps).
     */
    protected function sanitizeSameOriginReturnUrl(Request $request, string $candidate): ?string
    {
        if ($candidate === '') {
            return null;
        }

        $parsed = parse_url($candidate);
        if (! is_array($parsed) || empty($parsed['path'])) {
            return null;
        }

        if (! empty($parsed['host']) && strcasecmp($parsed['host'], $request->getHost()) !== 0) {
            return null;
        }

        $path = $parsed['path'];
        if (
            str_starts_with($path, '/points/checkout')
            || str_starts_with($path, '/payments/')
        ) {
            return null;
        }

        $query = ! empty($parsed['query']) ? ('?' . $parsed['query']) : '';

        return $request->getSchemeAndHttpHost() . $path . $query;
    }

    /**
     * Browser return when payment is cancelled by buyer.
     */
    public function payhereCancel(Request $request): RedirectResponse
    {
        return redirect()
            ->route('points.index')
            ->with('warning', 'Payment cancelled by user. No points were credited.');
    }

    /**
     * Farmer purchase extra listing slot with points.
     */
    public function purchaseExtraSlot(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isFarmer(), 403);

        try {
            $this->pointsService->consumeExtraSlot(
                $user,
                'manual_slot_topup_' . Str::random(10),
                $request->ip(),
                $request->userAgent()
            );

            // Increase farmer's extra slots
            $user->extra_listing_slots = (int) $user->extra_listing_slots + 1;
            $user->save();

            return redirect()
                ->route('listings.create')
                ->with('success', 'අමතර දැන්වීම් කෝටාව සාර්ථකව සක්‍රිය කරන ලදී.');
        } catch (\Throwable $e) {
            $redirect = back()->with('error', $e->getMessage());
            if ($this->isInsufficientPointsError($e)) {
                $redirect->with('open_points_packages', true);
            }
            return $redirect;
        }
    }
}
