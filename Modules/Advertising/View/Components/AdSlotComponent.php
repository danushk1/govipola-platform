<?php

namespace Modules\Advertising\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\View\Component;
use Modules\Advertising\Services\AdServer;
use Modules\Advertising\Support\AdFeature;

class AdSlotComponent extends Component
{
    public function __construct(
        public string $slotKey,
        public string $pageType = 'home_feed',
        public ?string $crop = null,
        public ?string $district = null,
        public int $index = 0
    ) {}

    public function render(): View|string
    {
        if (! AdFeature::isEnabled()) {
            return '';
        }

        try {
            $request = request();

            // Never render ads on bidding, accept, report, checkout, OTP, login, or admin routes
            foreach ((array) config('advertising.excluded_route_patterns', []) as $pattern) {
                if ($request->routeIs($pattern) || $request->is(str_replace('.', '/', $pattern))) {
                    return '';
                }
            }

            /** @var AdServer $adServer */
            $adServer = app(AdServer::class);
            $served = $adServer->resolveForSlot(
                slotKey: $this->slotKey,
                pageType: $this->pageType,
                request: $request,
                context: [
                    'crop' => $this->crop,
                    'district' => $this->district,
                    'index' => $this->index,
                ]
            );

            if ($served === null) {
                return '';
            }

            return view('ad::components.slot', [
                'served' => $served,
                'slotKey' => $this->slotKey,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Advertising AdSlotComponent isolated failure', [
                'slot' => $this->slotKey,
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }
}
