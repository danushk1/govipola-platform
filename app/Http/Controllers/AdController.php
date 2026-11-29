<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use Illuminate\Http\RedirectResponse;

class AdController extends Controller
{
    /**
     * Section 12.11: Click tracking redirect with open redirect protection.
     */
    public function click(Ad $ad): RedirectResponse
    {
        $ad->recordClick();

        $target = $ad->target_url;

        // Ensure target is valid URL
        if (! filter_var($target, FILTER_VALIDATE_URL)) {
            return redirect()->route('marketplace.index');
        }

        return redirect()->away($target, 302, [
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
