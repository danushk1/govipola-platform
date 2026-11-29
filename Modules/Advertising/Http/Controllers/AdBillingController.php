<?php

namespace Modules\Advertising\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Services\AdInvoicePdfService;
use Modules\Advertising\Services\AdPaymentService;
use Modules\Advertising\Services\AdSettingsService;

class AdBillingController extends Controller
{
    public function __construct(
        protected AdPaymentService $paymentService,
        protected AdInvoicePdfService $pdfService,
        protected AdSettingsService $settings
    ) {}

    public function showInvoice(Request $request, AdInvoice $invoice): View
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('view', $invoice);

        $invoice->load(['campaign.creatives', 'payments', 'advertiser']);

        return view('ad::portal.invoice', [
            'advertiser' => $advertiser,
            'invoice' => $invoice,
            'allowedMethods' => $this->paymentService->allowedMethodsFor($advertiser),
            'bankDetails' => [
                'account_details' => $this->settings->string('bank_account_details', "Bank of Ceylon (Dambulla Branch)\nAccount: 008912345678"),
                'reference_prefix' => $this->settings->string('bank_reference_prefix', 'AD-'),
            ],
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function downloadPdf(Request $request, AdInvoice $invoice): Response
    {
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('view', $invoice);

        $pdfBytes = $this->pdfService->renderPdfBytes($invoice);
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $invoice->invoice_number) . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    public function uploadBankSlip(Request $request, AdInvoice $invoice): RedirectResponse
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('pay', $invoice);

        $validated = $request->validate([
            'slip' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:5120'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:80'],
        ]);

        try {
            $this->paymentService->submitBankSlip(
                invoice: $invoice,
                advertiser: $advertiser,
                slipFile: $request->file('slip'),
                idempotencyKey: $validated['idempotency_key'],
                ip: $request->ip() ?? '127.0.0.1',
                ua: $request->userAgent()
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['slip' => $e->getMessage()]);
        }

        return redirect()->route('ads.invoices.show', $invoice)->with('success', __('ads::ads.slip_uploaded'));
    }

    public function initiatePayHere(Request $request, AdInvoice $invoice): View|JsonResponse|RedirectResponse
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('pay', $invoice);

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:8', 'max:80'],
        ]);

        try {
            $checkout = $this->paymentService->initiatePayHere(
                invoice: $invoice,
                advertiser: $advertiser,
                idempotencyKey: $validated['idempotency_key'],
                ip: $request->ip() ?? '127.0.0.1',
                ua: $request->userAgent()
            );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'checkout_url' => $checkout['checkout_url'],
                'params' => $checkout['params'],
            ]);
        }

        return view('ad::portal.payhere-redirect', [
            'checkoutUrl' => $checkout['checkout_url'],
            'params' => $checkout['params'],
        ]);
    }

    public function payhereReturn(Request $request): RedirectResponse
    {
        $this->applyLocale($request);

        return redirect()->route('ads.dashboard')
            ->with('success', 'Thank you! We are confirming your PayHere payment notification.');
    }

    public function payhereWebhook(Request $request): Response
    {
        $result = $this->paymentService->handlePayHereWebhook(
            payload: $request->all(),
            ip: $request->ip() ?? '127.0.0.1',
            ua: $request->userAgent()
        );

        $statusCode = match ($result['status']) {
            'paid', 'already_paid', 'failed' => 200,
            'not_found' => 404,
            default => 400,
        };

        return response($result['message'], $statusCode);
    }

    protected function advertiser(Request $request): AdAdvertiser
    {
        /** @var AdAdvertiser $advertiser */
        $advertiser = $request->attributes->get('current_advertiser') ?? auth('advertiser')->user();

        return $advertiser;
    }

    protected function applyLocale(Request $request): void
    {
        $locale = $request->session()->get('ads_locale') ?: $request->session()->get('locale', app()->getLocale());
        if (in_array($locale, ['en', 'si', 'ta'], true)) {
            app()->setLocale($locale);
        }
    }
}
