@extends('ad::layouts.portal')

@section('title', __('ads::ads.invoice_title') . ' ' . $invoice->invoice_number)

@section('content')
<div class="ads-grid ads-grid-2">
    <div class="ads-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h1 style="margin:0; font-size:20px;">{{ $invoice->invoice_number }}</h1>
            <span class="ads-badge">{{ $invoice->status }}</span>
        </div>
        <div style="font-size:13px; color:var(--ads-muted); margin-top:4px;">
            Campaign: <strong>{{ $invoice->campaign?->creatives->first()?->title_en ?: ucfirst((string) $invoice->campaign?->category) }}</strong><br>
            Issued: {{ $invoice->issued_at?->format('Y-m-d H:i') }}
        </div>

        <table class="ads-table" style="margin-top:14px;">
            <thead>
            <tr>
                <th>Slot</th>
                <th>Breakdown</th>
                <th>Amount</th>
            </tr>
            </thead>
            <tbody>
            @foreach ((array) $invoice->line_items as $item)
                <tr>
                    <td>{{ $item['slot_label'] ?? $item['slot_key'] ?? 'Slot' }}</td>
                    <td>{{ $item['breakdown'] ?? ($item['days'] ?? 0) . ' days' }}</td>
                    <td>Rs. {{ number_format((float) ($item['net_rs'] ?? 0), 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div style="margin-top:14px; font-size:14px; display:flex; flex-direction:column; gap:5px;">
            <div style="display:flex; justify-content:space-between;"><span>{{ __('ads::ads.subtotal') }}</span><span>Rs. {{ number_format((float) $invoice->subtotal_rs, 2) }}</span></div>
            <div style="display:flex; justify-content:space-between;"><span>{{ __('ads::ads.discount') }}</span><span>- Rs. {{ number_format((float) $invoice->discount_rs, 2) }}</span></div>
            <div style="display:flex; justify-content:space-between;"><span>{{ __('ads::ads.vat') }}</span><span>Rs. {{ number_format((float) $invoice->vat_rs, 2) }}</span></div>
            <div style="display:flex; justify-content:space-between; font-size:17px; border-top:1px solid var(--ads-border); padding-top:6px;">
                <strong>{{ __('ads::ads.total_payable') }}</strong>
                <strong>Rs. {{ number_format((float) $invoice->total_rs, 2) }}</strong>
            </div>
        </div>

        <div style="margin-top:14px; display:flex; gap:8px;">
            <a href="{{ route('ads.invoices.pdf', $invoice) }}" class="ads-btn">{{ __('ads::ads.download_pdf') }}</a>
            <a href="{{ route('ads.dashboard') }}" class="ads-btn">{{ __('ads::ads.dashboard') }}</a>
        </div>
    </div>

    <div>
        @if ($invoice->status !== 'paid' && $invoice->status !== 'refunded')
            @if ($allowedMethods['payhere'])
                <div class="ads-card">
                    <h2 style="margin-top:0; font-size:17px;">{{ __('ads::ads.pay_payhere') }}</h2>
                    <form method="POST" action="{{ route('ads.invoices.payhere', $invoice) }}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}-ph">
                        <button type="submit" class="ads-btn ads-btn-primary" style="width:100%;">
                            {{ __('ads::ads.pay_payhere') }} (Rs. {{ number_format((float) $invoice->total_rs, 2) }})
                        </button>
                    </form>
                </div>
            @endif

            @if ($allowedMethods['bank_transfer'])
                <div class="ads-card">
                    <h2 style="margin-top:0; font-size:17px;">{{ __('ads::ads.upload_bank_slip') }}</h2>
                    <div style="padding:10px; border-radius:8px; background:var(--ads-soft); font-size:13px; margin-bottom:12px; white-space:pre-line;">
                        <strong>{{ __('ads::ads.bank_details') }}:</strong>
{{ $bankDetails['account_details'] }}
                        Reference Prefix: {{ $bankDetails['reference_prefix'] }}
                    </div>
                    <form method="POST" action="{{ route('ads.invoices.bank-slip', $invoice) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}-bank">
                        <div class="ads-field">
                            <label class="ads-label">Slip File (JPG, PNG, WEBP, PDF - Max 5MB)</label>
                            <input type="file" name="slip" class="ads-input" required accept="image/jpeg,image/png,image/webp,application/pdf">
                        </div>
                        <button type="submit" class="ads-btn ads-btn-primary">{{ __('ads::ads.upload_bank_slip') }}</button>
                    </form>
                </div>
            @endif
        @endif

        <div class="ads-card">
            <h3 style="margin-top:0; font-size:15px;">Payment History</h3>
            @forelse ($invoice->payments as $payment)
                <div style="padding:8px 0; border-bottom:1px solid var(--ads-border); font-size:13px; display:flex; justify-content:space-between; gap:8px;">
                    <div>
                        <strong>{{ strtoupper($payment->method) }}</strong> &middot; {{ $payment->reference }}
                        @if ($payment->rejection_reason)
                            <div style="color:var(--ads-danger); font-size:12px;">Reason: {{ $payment->rejection_reason }}</div>
                        @endif
                    </div>
                    <div style="text-align:right;">
                        <span class="ads-badge">{{ $payment->status }}</span>
                        <div>Rs. {{ number_format((float) $payment->amount_rs, 2) }}</div>
                    </div>
                </div>
            @empty
                <p style="margin:0; font-size:13px; color:var(--ads-muted);">No payments submitted yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
