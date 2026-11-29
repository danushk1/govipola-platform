<?php

namespace Modules\Advertising\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdPolicy;
use Modules\Advertising\Services\AdSecurityService;
use Modules\Advertising\Services\AdTrackingService;

class AdServingController extends Controller
{
    public function __construct(
        protected AdTrackingService $trackingService,
        protected AdSecurityService $securityService
    ) {}

    public function impression(Request $request): Response
    {
        $validated = $request->validate([
            'campaign_id' => ['required', 'string', 'max:26'],
            'slot_id' => ['required', 'integer', 'min:1'],
            'creative_id' => ['nullable', 'string', 'max:26'],
            'district' => ['nullable', 'string', 'max:80'],
            'device' => ['nullable', 'in:mobile,desktop'],
        ]);

        $this->trackingService->recordImpression(
            campaignId: $validated['campaign_id'],
            slotId: (int) $validated['slot_id'],
            creativeId: $validated['creative_id'] ?? null,
            request: $request,
            district: $validated['district'] ?? null,
            device: $validated['device'] ?? null
        );

        return response()->noContent();
    }

    public function clickRedirect(Request $request, AdCampaign $campaign): RedirectResponse
    {
        $campaign->loadMissing('creatives');
        $creative = $campaign->creatives->first();

        if (! $creative) {
            return redirect()->to('/');
        }

        $policy = AdPolicy::where('is_active', true)->first();

        try {
            $safeUrl = $this->securityService->validateTargetUrl(
                url: (string) $creative->target_url,
                ctaType: (string) $creative->cta_type,
                policy: $policy
            );
        } catch (\Throwable) {
            return redirect()->to('/');
        }

        $slotId = (int) $request->query('slot', 0);
        if ($slotId > 0) {
            $this->trackingService->recordClick(
                campaignId: $campaign->id,
                slotId: $slotId,
                creativeId: $creative->id,
                request: $request,
                district: $request->query('district'),
                device: $request->query('device')
            );
        }

        // Increment per-session frequency cap cookie (govipola_ad_freq)
        $cookieName = (string) config('advertising.cookie_name', 'govipola_ad_freq');
        $freqMap = json_decode((string) $request->cookie($cookieName, '{}'), true);
        if (! is_array($freqMap)) {
            $freqMap = [];
        }
        $freqKey = 'c_' . $campaign->id;
        $freqMap[$freqKey] = ((int) ($freqMap[$freqKey] ?? 0)) + 1;

        return redirect()
            ->away($safeUrl)
            ->withCookie(cookie($cookieName, json_encode($freqMap), 60 * 12, '/', null, $request->isSecure(), true, false, 'lax'));
    }
}
