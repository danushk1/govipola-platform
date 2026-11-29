<?php

namespace Modules\Advertising\Http\Controllers;

use App\Models\Crop;
use App\Models\District;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdPolicy;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Services\AdModerationService;
use Modules\Advertising\Services\AdPricingService;
use Modules\Advertising\Services\AdSettingsService;
use Modules\Advertising\Services\AdTrackingService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdvertiserPortalController extends Controller
{
    public function __construct(
        protected AdSettingsService $settings,
        protected AdPricingService $pricingService,
        protected AdModerationService $moderationService,
        protected AdTrackingService $trackingService
    ) {}

    public function dashboard(Request $request): View
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);

        $campaigns = AdCampaign::where('advertiser_id', $advertiser->id)
            ->with(['creatives', 'slots', 'invoices.payments', 'target'])
            ->latest()
            ->get();

        $reportsByCampaign = [];
        foreach ($campaigns as $campaign) {
            $reportsByCampaign[$campaign->id] = $this->trackingService->getCampaignReport($campaign);
        }

        return view('ad::portal.dashboard', [
            'advertiser' => $advertiser,
            'campaigns' => $campaigns,
            'reportsByCampaign' => $reportsByCampaign,
            'policy' => AdPolicy::where('is_active', true)->first(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);

        $slots = AdSlot::where('is_enabled', true)->orderBy('id')->get();
        $policy = AdPolicy::where('is_active', true)->first();
        $districts = District::where('is_active', true)->orderBy('name_en')->pluck('name_en')->all();
        $crops = Crop::where('is_active', true)->orderBy('name_en')->pluck('name_en')->all();

        $editingCampaign = null;
        if ($request->filled('edit_campaign')) {
            $candidate = AdCampaign::with(['creatives', 'slots', 'target'])->find($request->query('edit_campaign'));
            if ($candidate && Gate::forUser($advertiser)->allows('update', $candidate)) {
                $editingCampaign = $candidate;
            }
        }

        return view('ad::portal.create', [
            'advertiser' => $advertiser,
            'slots' => $slots,
            'policy' => $policy,
            'districts' => $districts,
            'crops' => $crops,
            'categories' => (array) config('advertising.categories', []),
            'targetingFlags' => [
                'district' => $this->settings->bool('target_district_enabled', true),
                'crop' => $this->settings->bool('target_crop_enabled', true),
                'role' => $this->settings->bool('target_role_enabled', true),
                'language' => $this->settings->bool('target_language_enabled', true),
            ],
            'editingCampaign' => $editingCampaign,
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);

        $validated = $request->validate([
            'slot_ids' => ['required', 'array', 'min:1'],
            'slot_ids.*' => ['integer', 'exists:ad_slots,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'districts' => ['nullable', 'array'],
            'crops' => ['nullable', 'array'],
            'user_roles' => ['nullable', 'array'],
            'languages' => ['nullable', 'array'],
        ]);

        $slots = AdSlot::whereIn('id', $validated['slot_ids'])->where('is_enabled', true)->get();
        $quote = $this->pricingService->calculateQuote(
            advertiser: $advertiser,
            slots: $slots,
            startsAt: Carbon::parse($validated['starts_at']),
            endsAt: Carbon::parse($validated['ends_at']),
            targeting: [
                'districts' => $validated['districts'] ?? [],
                'crops' => $validated['crops'] ?? [],
                'user_roles' => $validated['user_roles'] ?? [],
                'languages' => $validated['languages'] ?? [],
            ]
        );

        return response()->json($quote);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);

        $validated = $request->validate([
            'slot_ids' => ['required', 'array', 'min:1'],
            'slot_ids.*' => ['integer', 'exists:ad_slots,id'],
            'category' => ['required', 'string', 'max:60'],
            'category_registration_no' => ['nullable', 'string', 'max:100'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'title_en' => ['required', 'string', 'min:3', 'max:120'],
            'title_si' => ['nullable', 'string', 'max:120'],
            'title_ta' => ['nullable', 'string', 'max:120'],
            'body_en' => ['nullable', 'string', 'max:260'],
            'body_si' => ['nullable', 'string', 'max:260'],
            'body_ta' => ['nullable', 'string', 'max:260'],
            'cta_type' => ['required', 'in:link,call,whatsapp'],
            'cta_label_en' => ['nullable', 'string', 'max:60'],
            'cta_label_si' => ['nullable', 'string', 'max:60'],
            'cta_label_ta' => ['nullable', 'string', 'max:60'],
            'target_url' => ['required', 'string', 'max:500'],
            'image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:' . (int) config('advertising.max_image_kb', 2048)],
            'districts' => ['nullable', 'array'],
            'crops' => ['nullable', 'array'],
            'user_roles' => ['nullable', 'array'],
            'languages' => ['nullable', 'array'],
            'policy_accepted' => ['accepted'],
        ]);

        $slots = AdSlot::whereIn('id', $validated['slot_ids'])->where('is_enabled', true)->get();

        try {
            $result = $this->moderationService->createCampaign(
                advertiser: $advertiser,
                slots: $slots,
                data: $validated,
                imageFile: $request->file('image')
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['campaign' => $e->getMessage()]);
        }

        return redirect()
            ->route('ads.invoices.show', $result['invoice'])
            ->with('success', __('ads::ads.campaign_submitted'));
    }

    public function resubmit(Request $request, AdCampaign $campaign): RedirectResponse
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('update', $campaign);

        $validated = $request->validate([
            'title_en' => ['required', 'string', 'min:3', 'max:120'],
            'title_si' => ['nullable', 'string', 'max:120'],
            'title_ta' => ['nullable', 'string', 'max:120'],
            'body_en' => ['nullable', 'string', 'max:280'],
            'body_si' => ['nullable', 'string', 'max:280'],
            'body_ta' => ['nullable', 'string', 'max:280'],
            'cta_type' => ['required', 'in:link,call,whatsapp'],
            'target_url' => ['required', 'string', 'max:500'],
            'image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:' . (int) config('advertising.max_image_kb', 2048)],
        ]);

        try {
            $this->moderationService->resubmitRejectedCampaign($campaign, $validated, $request->file('image'));
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['campaign' => $e->getMessage()]);
        }

        return redirect()->route('ads.dashboard')->with('success', __('ads::ads.resubmit') . ' successful.');
    }

    public function pause(Request $request, AdCampaign $campaign): RedirectResponse
    {
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('update', $campaign);

        $this->moderationService->pauseCampaign($campaign, $advertiser->user);

        return back()->with('success', 'Campaign paused.');
    }

    public function resume(Request $request, AdCampaign $campaign): RedirectResponse
    {
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('update', $campaign);

        try {
            $this->moderationService->resumeCampaign($campaign, $advertiser->user);
        } catch (\Throwable $e) {
            return back()->withErrors(['campaign' => $e->getMessage()]);
        }

        return back()->with('success', 'Campaign resumed.');
    }

    public function extend(Request $request, AdCampaign $campaign): RedirectResponse
    {
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('update', $campaign);

        $validated = $request->validate([
            'extra_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        $res = $this->moderationService->extendCampaign($campaign, (int) $validated['extra_days']);

        return redirect()->route('ads.invoices.show', $res['invoice'])->with('success', 'Extension invoice created.');
    }

    public function report(Request $request, AdCampaign $campaign): View
    {
        $this->applyLocale($request);
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('view', $campaign);

        return view('ad::portal.report', [
            'advertiser' => $advertiser,
            'campaign' => $campaign->load(['creatives', 'slots']),
            'report' => $this->trackingService->getCampaignReport($campaign),
        ]);
    }

    public function reportCsv(Request $request, AdCampaign $campaign): StreamedResponse
    {
        $advertiser = $this->advertiser($request);
        Gate::forUser($advertiser)->authorize('view', $campaign);

        $report = $this->trackingService->getCampaignReport($campaign);
        $filename = 'govipola-ad-report-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $campaign->id) . '.csv';

        $title = $campaign->creatives()->first()?->title_en ?: ('Campaign #' . $campaign->id);

        return response()->streamDownload(function () use ($report, $title) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Campaign', $title]);
            fputcsv($out, ['Total Impressions', $report['total_impressions']]);
            fputcsv($out, ['Total Clicks', $report['total_clicks']]);
            fputcsv($out, ['CTR %', $report['ctr_pct']]);
            fputcsv($out, []);
            fputcsv($out, ['Date', 'Impressions', 'Clicks', 'CTR %']);

            foreach ($report['daily'] as $row) {
                fputcsv($out, [
                    $row['date'],
                    $row['impressions'],
                    $row['clicks'],
                    $row['ctr_pct'],
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
