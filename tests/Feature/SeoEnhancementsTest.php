<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeoEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonical_product_schema_and_active_only_sitemap(): void
    {
        $farmer = User::create([
            'name' => 'SEO Farmer',
            'phone' => '+94778889900',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => Hash::make('Password123!'),
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $activeListing = Listing::create([
            'farmer_id' => $farmer->id,
            'vertical' => 'produce',
            'crop_name' => 'Dambulla Big Onion',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'min_order_kg' => 1000,
            'quality_grade' => 'A',
            'base_price_per_kg' => 320,
            'description' => 'High grade dried Dambulla big onions direct from harvest.',
            'status' => 'open',
            'ends_at' => now()->addDays(5),
        ]);

        $expiredListing = Listing::create([
            'farmer_id' => $farmer->id,
            'vertical' => 'produce',
            'crop_name' => 'Old Expired Tomato',
            'district' => 'Matale',
            'city' => 'Galewela',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->subDay(),
        ]);

        // Homepage has canonical tag
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('<link rel="canonical" href="' . url('/') . '">', false);

        // Listing detail page has canonical, meta description, OG product tags, and Product JSON-LD
        $detailUrl = route('listings.show', $activeListing);
        $detail = $this->get($detailUrl);
        $detail->assertOk();
        $detail->assertSee('<link rel="canonical" href="' . $detailUrl . '">', false);
        $detail->assertSee('<meta property="og:type" content="product">', false);
        $detail->assertSee('"@type":"Product"', false);
        $detail->assertSee('https://schema.org/InStock', false);
        $detail->assertSee('"priceCurrency":"LKR"', false);
        $detail->assertDontSee('+94778889900');

        // Sitemap includes active listing & public info pages, excludes expired listing
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml');
        $sitemap->assertSee(route('listings.show', $activeListing), false);
        $sitemap->assertSee(route('legal.points-packages'), false);
        $sitemap->assertDontSee(route('listings.show', $expiredListing), false);
    }
}
