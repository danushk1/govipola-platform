<?php

namespace Modules\Advertising\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Support\AdFeature;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdvertiser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AdFeature::isEnabled()) {
            abort(404);
        }

        $advertiser = Auth::guard('advertiser')->user();

        if (! $advertiser instanceof AdAdvertiser) {
            $webUser = Auth::guard('web')->user();
            if ($webUser instanceof User) {
                $advertiser = AdAdvertiser::where('user_id', $webUser->id)->first();
                if ($advertiser) {
                    Auth::guard('advertiser')->login($advertiser);
                }
            }
        }

        if (! $advertiser instanceof AdAdvertiser) {
            return redirect()->route('ads.auth');
        }

        if (! $advertiser->isActive()) {
            abort(403, __('ads::ads.account_suspended'));
        }

        $request->attributes->set('current_advertiser', $advertiser);

        return $next($request);
    }
}
