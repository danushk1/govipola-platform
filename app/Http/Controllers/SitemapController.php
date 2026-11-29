<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Section 12.3: Dynamic XML Sitemap for SEO.
     */
    public function sitemap(): Response
    {
        $crops = Crop::where('is_active', true)->whereNotNull('slug')->get();
        $shops = User::where('role', User::ROLE_FARMER)->whereNotNull('shop_slug')->get();
        $listings = Listing::where('status', 'open')->latest()->take(500)->get();

        $content = view('seo.sitemap', compact('crops', 'shops', 'listings'))->render();

        return response($content, 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Section 12.3: robots.txt
     */
    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');
        $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /farmer/\nDisallow: /points\n\nSitemap: {$sitemapUrl}\n";

        return response($content, 200, [
            'Content-Type' => 'text/plain',
        ]);
    }
}
