@extends('ad::layouts.portal')

@section('title', __('ads::ads.dashboard'))

@section('content')
<div class="ads-grid ads-grid-main">
    <div>
        <div class="ads-card" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <div>
                <h1 style="margin:0; font-size:20px;">{{ $advertiser->business_name }}</h1>
                <div style="font-size:13px; color:var(--ads-muted);">{{ $advertiser->contact_name }} &middot; {{ $advertiser->contact_phone }}</div>
            </div>
            <a href="{{ route('ads.campaigns.create') }}" class="ads-btn ads-btn-primary">+ {{ __('ads::ads.create_campaign') }}</a>
        </div>

        @forelse ($campaigns as $campaign)
            @php
                $rep = $reportsByCampaign[$campaign->id] ?? ['total_impressions' => 0, 'total_clicks' => 0, 'ctr_pct' => 0];
                $latestInvoice = $campaign->invoices->sortByDesc('created_at')->first();
                $creative = $campaign->creatives->first();
            @endphp
            <div class="ads-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px;">
                    <div>
                        <strong style="font-size:16px;">{{ $creative?->title_en ?: ucfirst($campaign->category) }}</strong>
                        <div style="font-size:12px; color:var(--ads-muted);">
                            {{ ucfirst($campaign->category) }} &middot;
                            {{ $campaign->starts_at?->format('Y-m-d') }} &rarr; {{ $campaign->ends_at?->format('Y-m-d') }}
                        </div>
                    </div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <span class="ads-badge">{{ $campaign->status }}</span>
                        <span class="ads-badge">Mod: {{ $campaign->moderation_status }}</span>
                    </div>
                </div>

                @if ($campaign->rejection_reason)
                    <div class="ads-alert-err" style="margin-top:10px; margin-bottom:0;">
                        <strong>Rejected Reason:</strong> {{ $campaign->rejection_reason }}
                        <div style="margin-top:8px;">
                            <a href="{{ route('ads.campaigns.create', ['edit_campaign' => $campaign->id]) }}" class="ads-btn ads-btn-sm">{{ __('ads::ads.resubmit') }}</a>
                        </div>
                    </div>
                @endif

                <div class="ads-grid ads-grid-3" style="margin-top:12px; padding:10px; background:var(--ads-soft); border-radius:10px;">
                    <div>
                        <div style="font-size:11px; color:var(--ads-muted);">{{ __('ads::ads.impressions') }}</div>
                        <strong style="font-size:16px;">{{ number_format($rep['total_impressions']) }}</strong>
                    </div>
                    <div>
                        <div style="font-size:11px; color:var(--ads-muted);">{{ __('ads::ads.clicks') }}</div>
                        <strong style="font-size:16px;">{{ number_format($rep['total_clicks']) }}</strong>
                    </div>
                    <div>
                        <div style="font-size:11px; color:var(--ads-muted);">{{ __('ads::ads.ctr') }}</div>
                        <strong style="font-size:16px;">{{ number_format($rep['ctr_pct'], 2) }}%</strong>
                    </div>
                </div>

                <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; align-items:center;">
                    @if ($latestInvoice)
                        <a href="{{ route('ads.invoices.show', $latestInvoice) }}" class="ads-btn ads-btn-sm">
                            {{ __('ads::ads.invoice_title') }} ({{ $latestInvoice->status }})
                        </a>
                        <a href="{{ route('ads.invoices.pdf', $latestInvoice) }}" class="ads-btn ads-btn-sm">PDF</a>
                    @endif
                    <a href="{{ route('ads.campaigns.report', $campaign) }}" class="ads-btn ads-btn-sm">{{ __('ads::ads.reports') }}</a>

                    @if ($campaign->status === 'active')
                        <form method="POST" action="{{ route('ads.campaigns.pause', $campaign) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="ads-btn ads-btn-sm">{{ __('ads::ads.pause') }}</button>
                        </form>
                    @elseif ($campaign->status === 'paused')
                        <form method="POST" action="{{ route('ads.campaigns.resume', $campaign) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="ads-btn ads-btn-sm">{{ __('ads::ads.resume') }}</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('ads.campaigns.extend', $campaign) }}" style="display:inline-flex; gap:4px; align-items:center; margin:0;">
                        @csrf
                        <input type="number" name="extra_days" min="1" max="90" value="7" style="width:54px; padding:4px 6px; border-radius:6px; border:1px solid var(--ads-border); background:var(--ads-bg); color:var(--ads-text);">
                        <button type="submit" class="ads-btn ads-btn-sm">{{ __('ads::ads.extend') }}</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="ads-card">
                <p style="margin:0; color:var(--ads-muted);">{{ __('ads::ads.no_campaigns') }}</p>
            </div>
        @endforelse
    </div>

    <div>
        <div class="ads-card">
            <h2 style="margin-top:0; font-size:17px;">{{ __('ads::ads.profile_title') }}</h2>
            <form method="POST" action="{{ route('ads.profile.update') }}">
                @csrf
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.company_name') }}</label>
                    <input type="text" name="business_name" class="ads-input" required value="{{ old('business_name', $advertiser->business_name) }}">
                </div>
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.contact_name') }}</label>
                    <input type="text" name="contact_name" class="ads-input" required value="{{ old('contact_name', $advertiser->contact_name) }}">
                </div>
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.contact_email') }}</label>
                    <input type="email" name="contact_email" class="ads-input" value="{{ old('contact_email', $advertiser->contact_email) }}">
                </div>
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.br_number') }}</label>
                    <input type="text" name="br_number" class="ads-input" value="{{ old('br_number', $advertiser->br_number) }}">
                </div>
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.address') }}</label>
                    <input type="text" name="address" class="ads-input" value="{{ old('address', $advertiser->address) }}">
                </div>
                <button type="submit" class="ads-btn ads-btn-primary">{{ __('ads::ads.save_profile') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
