@extends('ad::layouts.portal')

@section('title', __('ads::ads.reports') . ' — ' . ($campaign->creatives->first()?->title_en ?: ucfirst($campaign->category)))

@section('content')
<div class="ads-card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h1 style="margin:0; font-size:20px;">{{ $campaign->creatives->first()?->title_en ?: ucfirst($campaign->category) }} — {{ __('ads::ads.reports') }}</h1>
            <div style="font-size:13px; color:var(--ads-muted);">Aggregated daily delivery metrics (privacy-safe)</div>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('ads.campaigns.report.csv', $campaign) }}" class="ads-btn ads-btn-primary">{{ __('ads::ads.export_csv') }}</a>
            <a href="{{ route('ads.dashboard') }}" class="ads-btn">{{ __('ads::ads.dashboard') }}</a>
        </div>
    </div>

    <div class="ads-grid ads-grid-3" style="margin-top:16px;">
        <div style="padding:14px; border-radius:10px; background:var(--ads-soft);">
            <div style="font-size:12px; color:var(--ads-muted);">{{ __('ads::ads.impressions') }}</div>
            <strong style="font-size:24px;">{{ number_format($report['total_impressions']) }}</strong>
        </div>
        <div style="padding:14px; border-radius:10px; background:var(--ads-soft);">
            <div style="font-size:12px; color:var(--ads-muted);">{{ __('ads::ads.clicks') }}</div>
            <strong style="font-size:24px;">{{ number_format($report['total_clicks']) }}</strong>
        </div>
        <div style="padding:14px; border-radius:10px; background:var(--ads-soft);">
            <div style="font-size:12px; color:var(--ads-muted);">{{ __('ads::ads.ctr') }}</div>
            <strong style="font-size:24px;">{{ number_format($report['ctr_pct'], 2) }}%</strong>
        </div>
    </div>

    <table class="ads-table" style="margin-top:16px;">
        <thead>
        <tr>
            <th>Date</th>
            <th>{{ __('ads::ads.impressions') }}</th>
            <th>{{ __('ads::ads.clicks') }}</th>
            <th>{{ __('ads::ads.ctr') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($report['daily'] as $row)
            <tr>
                <td>{{ $row['date'] }}</td>
                <td>{{ number_format($row['impressions']) }}</td>
                <td>{{ number_format($row['clicks']) }}</td>
                <td>{{ number_format($row['ctr_pct'], 2) }}%</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" style="color:var(--ads-muted);">No impression or click activity recorded yet.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
