<?php

namespace Tests\Feature;

use App\Filament\Pages\BrandSettings;
use App\Models\Crop;
use App\Models\Listing;
use App\Models\MarketPrice;
use App\Models\User;
use App\Services\BrandManager;
use Database\Seeders\BrandAndCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class HomePageRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BrandAndCategorySeeder::class);
    }

    public function test_hero_header_footer_categories_and_seo_render_with_zero_placeholder_links(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'data-hero-badge="primary"'));
        $response->assertDontSee('From Farm to Market');
        $response->assertDontSee('Name your price.');
        $response->assertDontSee('href="#"', false);

        // H1 & Header slogan + Organization schema present without bid leakage
        $response->assertSee('<h1', false);
        $response->assertSee('Your Market. Your Move.');
        $response->assertSee('Discover opportunities. Make offers with confidence. Trade on your terms.');
        $response->assertSee('Semi-blind price offers · Sri Lanka');
        $response->assertSee('Explore Your Marketplace');
        $response->assertSee('Browse produce');
        $response->assertSee('Browse vehicles');
        $response->assertSee('How Govipola Works');
        $response->assertSee('Discover');
        $response->assertSee('Submit Your Price');
        $response->assertSee('Complete the Deal');

        // Header Categories dropdown items
        $response->assertSee('Paddy and Other Crops');
        $response->assertSee('Tractors');
        $response->assertSee('Lorries');
        $response->assertSee('Pickups');
        $response->assertSee('Three-wheelers');
        $response->assertSee('Browse all categories');

        // Footer links
        $response->assertSee('About Us');
        $response->assertSee('Contact');
        $response->assertSee('Terms &amp; Conditions', false);
        $response->assertSee('Privacy Policy');
        $response->assertSee('Help');

        // SEO metadata
        $response->assertSee('"@type":"Organization"', false);
        $response->assertSee('property="og:title"', false);
        $response->assertSee('property="og:description"', false);

        // Real WebP photos render on hero/category tiles instead of SVG drawings
        $response->assertSee('images/tiles/produce-tile.webp');
        $response->assertSee('images/tiles/vehicles-tile.webp');
        $response->assertDontSee('images/tiles/produce-tile.svg');
        $response->assertDontSee('images/tiles/vehicles-tile.svg');
    }

    public function test_language_switch_updates_slogan_subline_buttons_and_search_placeholder(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertSee('Your Market. Your Move.')
            ->assertSee('Discover opportunities. Make offers with confidence. Trade on your terms.')
            ->assertSee('Start selling')
            ->assertSee('Start buying')
            ->assertSee('Search anything on Govipola...');

        $this->withSession(['locale' => 'si'])
            ->get('/')
            ->assertSee('ඔබේ වෙළඳපොළ. ඔබේ තීරණය.')
            ->assertSee('විකිණීම අරඹන්න')
            ->assertSee('මිලදී ගැනීම අරඹන්න')
            ->assertSee('වෙළඳපොළේ ඕනෑම දෙයක් සොයන්න...');

        $this->withSession(['locale' => 'ta'])
            ->get('/')
            ->assertSee('உங்கள் சந்தை. உங்கள் முடிவு.')
            ->assertSee('விற்பனையைத் தொடங்குக')
            ->assertSee('வாங்குவதைத் தொடங்குக')
            ->assertSee('சந்தையில் எதையும் தேடுங்கள்...');
    }

    public function test_category_cards_and_produce_strip_behaviour_with_real_and_empty_prices(): void
    {
        // Empty price state shows clean informative message instead of fake data
        $emptyPriceHome = $this->get('/');
        $emptyPriceHome->assertStatus(200);
        $emptyPriceHome->assertSee('Daily produce prices are currently unavailable');

        MarketPrice::create([
            'crop_name' => 'Tomato',
            'market_location' => 'Dambulla',
            'wholesale_price_min' => 140.00,
            'wholesale_price_max' => 165.00,
            'price_date' => now()->toDateString(),
        ]);

        $crop = Crop::create([
            'name_en' => 'Carrot',
            'name_si' => 'කැරට්',
            'name_ta' => 'காரட்',
            'slug' => 'carrot',
            'category' => 'vegetables',
            'is_active' => true,
        ]);

        $seller = User::create([
            'name' => 'Silva Machinery',
            'phone' => '+94771234561',
            'district' => 'Kurunegala',
            'city' => 'Dambulla Rd',
            'password' => 'Password123!',
        ]);
        $seller->role = User::ROLE_FARMER;
        $seller->is_verified = true;
        $seller->save();

        Listing::create([
            'farmer_id' => $seller->id,
            'vertical' => 'produce',
            'category_slug' => 'vegetables',
            'crop_id' => $crop->id,
            'crop_name' => 'Carrot',
            'district' => 'Nuwara Eliya',
            'city' => 'Nuwara Eliya',
            'quality_grade' => 'A',
            'selling_mode' => 'partial_allowed',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 50,
            'base_price_per_kg' => 210.00,
            'harvest_date' => now()->addDay(),
            'status' => 'open',
            'ends_at' => now()->addDays(5),
        ]);

        Listing::create([
            'farmer_id' => $seller->id,
            'vertical' => 'vehicles',
            'category_slug' => 'tractors',
            'crop_name' => 'Tractors',
            'title' => 'Massey Ferguson 240 4WD',
            'vehicle_specs' => [
                'brand' => 'Massey Ferguson',
                'model' => '240 4WD',
                'year' => 2019,
                'condition' => 'Reconditioned',
            ],
            'district' => 'Kurunegala',
            'city' => 'Kurunegala',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1,
            'available_quantity_kg' => 1,
            'min_order_kg' => 1,
            'asking_price_rs' => 2850000.00,
            'is_negotiable' => true,
            'status' => 'open',
            'ends_at' => now()->addDays(7),
        ]);

        // Home page shows Daily Produce Prices, Latest Produce AND Latest Vehicles cards
        \Illuminate\Support\Facades\Cache::flush();
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Daily Produce Prices');
        $home->assertSee('Dambulla');
        $home->assertSee('Latest Produce');
        $home->assertSee('Carrot');
        $home->assertSee('Harvest date');
        $home->assertSee('Offers Open');
        $home->assertSee('View Harvest');

        $home->assertSee('Latest Vehicles');
        $home->assertSee('Massey Ferguson 240 4WD');
        $home->assertSee('2019');
        $home->assertSee('Reconditioned');
        $home->assertSee('Verified Listing');
        $home->assertSee('Negotiable');
        $home->assertSee('View Vehicle');

        // Vehicle view hides produce price strip completely
        $vehiclePage = $this->get('/?vertical=vehicles');
        $vehiclePage->assertStatus(200);
        $vehiclePage->assertDontSee('Daily Produce Prices');
        $vehiclePage->assertSee('Massey Ferguson 240 4WD');

        // Sub-chip filters work for both produce & vehicles
        $produceSubChip = $this->get('/?vertical=produce&category_slug=vegetables');
        $produceSubChip->assertStatus(200);
        $produceSubChip->assertSee('Carrot');

        $vehicleSubChip = $this->get('/?vertical=vehicles&category_slug=tractors');
        $vehicleSubChip->assertStatus(200);
        $vehicleSubChip->assertSee('Massey Ferguson 240 4WD');
    }

    public function test_brand_settings_dynamic_wordmark_and_info_pages_and_signup_ctas(): void
    {
        $admin = User::create([
            'name' => 'Brand Admin',
            'phone' => '+94770001122',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $brand = app(BrandManager::class);
        $brand->set('wordmark', 'en', 'LankaMarket', $admin);

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('LankaMarket');
        $home->assertSee('How LankaMarket Works');
        $home->assertSee('Search anything on LankaMarket...');
        $home->assertDontSee('Farmer Sign Up');
        $home->assertDontSee('Featured Farmers');

        // Informational footer routes render 200 OK
        $this->get(route('legal.about'))->assertStatus(200)->assertSee('LankaMarket');
        $this->get(route('legal.contact'))->assertStatus(200)->assertSee('[YOUR_EMAIL]');
        $this->get(route('legal.help'))->assertStatus(200)->assertSee('How LankaMarket Works');

        // Sign-up screen asks account type (Seller / Farmer vs Buyer)
        $regSell = $this->get(route('register', ['intent' => 'selling', 'role' => 'farmer']));
        $regSell->assertStatus(200);
        $regSell->assertSee('Seller / Farmer');
        $regSell->assertSee('Buyer');

        // Non-admin blocked from Filament BrandSettings page
        $buyer = User::create([
            'name' => 'Regular Buyer',
            'phone' => '+94770001123',
            'district' => 'Kandy',
            'city' => 'Kandy',
            'password' => 'Password123!',
        ]);
        $buyer->role = User::ROLE_BUYER;
        $buyer->save();

        $this->actingAs($buyer);
        $this->assertFalse(BrandSettings::canAccess());
        $this->actingAs($admin);
        $this->assertTrue(BrandSettings::canAccess());

        // WebP upload stores clean asset under brand directory
        $png = UploadedFile::fake()->image('tile.png', 400, 300);
        $storedPath = $brand->storeWebpAsset($png, 'brand');
        $this->assertStringStartsWith('brand/', $storedPath);
    }

    public function test_qa_role_switcher_absent_in_production_even_with_debug_enabled(): void
    {
        Config::set('app.env', 'production');
        Config::set('app.debug', true);
        Config::set('app.qa_switcher_enabled', true);

        $res = $this->get('/');
        $res->assertStatus(200);
        $res->assertDontSee('QA Role:');
        $res->assertDontSee('/qa/switch/super_admin');

        $adminLogin = $this->get('/admin/login');
        $adminLogin->assertStatus(200);
        $adminLogin->assertDontSee('Demo Admin Logins');
        $adminLogin->assertDontSee('AdminSecure@2026!');
        $adminLogin->assertDontSee('/qa/switch/super_admin');
    }

    public function test_vehicle_ad_creation_and_live_bids_semi_blind_percentage_flow(): void
    {
        $seller = User::create([
            'name' => 'Kurunegala Motors',
            'phone' => '+94773334455',
            'district' => 'Kurunegala',
            'city' => 'Kurunegala',
            'password' => 'Password123!',
        ]);
        $seller->role = User::ROLE_FARMER;
        $seller->is_verified = true;
        $seller->points_balance = 10;
        $seller->save();

        // Create form opens cleanly with vehicle fields
        $this->actingAs($seller)
            ->get(route('listings.create', ['vertical' => 'vehicles']))
            ->assertStatus(200)
            ->assertSee('Vehicle Category')
            ->assertSee('Asking Price (Rs.)')
            ->assertSee('Vehicle Specifications');

        // Seller submits a Vehicle ad
        $createRes = $this->actingAs($seller)->post(route('listings.store'), [
            'vertical' => 'vehicles',
            'category_slug' => 'tractors',
            'title' => 'Kubota L4508 4WD tractor',
            'asking_price_rs' => 5800000,
            'is_negotiable' => '1',
            'district' => 'Kurunegala',
            'city' => 'Kurunegala',
            'vehicle_specs' => [
                'brand' => 'Kubota',
                'model' => 'L4508',
                'year' => 2019,
                'condition' => 'Registered used',
                'horsepower' => '45 HP',
                'drive' => '4WD',
                'hours_or_mileage' => '1,850',
                'implements' => 'Plough, trailer',
                'documents' => 'CR book, revenue licence',
            ],
        ]);
        $createRes->assertRedirect(route('farmer.dashboard'));

        $vehicle = Listing::where('title', 'Kubota L4508 4WD tractor')->firstOrFail();
        $this->assertSame('vehicles', $vehicle->vertical);
        $this->assertSame('tractors', $vehicle->category_slug);

        $buyerTop = User::create([
            'name' => 'Sunil Kumara',
            'phone' => '+94774445566',
            'district' => 'Kurunegala',
            'city' => 'Kurunegala',
            'password' => 'Password123!',
        ]);
        $buyerTop->role = User::ROLE_BUYER;
        $buyerTop->points_balance = 10;
        $buyerTop->save();

        $buyerSecond = User::create([
            'name' => 'Kamal Perera',
            'phone' => '+94718889900',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => 'Password123!',
        ]);
        $buyerSecond->role = User::ROLE_BUYER;
        $buyerSecond->points_balance = 10;
        $buyerSecond->save();

        // Top bidder places Rs. 5,600,000 (high above 100k produce limit!)
        $this->actingAs($buyerTop)->post(route('bids.store', $vehicle), [
            'bid_amount_per_kg' => 5600000,
            'requested_quantity_kg' => 1,
        ])->assertRedirect();

        // Second bidder places Rs. 5,450,000 (~94% of asking Rs. 5,800,000)
        $this->actingAs($buyerSecond)->post(route('bids.store', $vehicle), [
            'bid_amount_per_kg' => 5450000,
            'requested_quantity_kg' => 1,
        ])->assertRedirect();

        // Buyer #2 sees Live bids, masked #1, their own #2 You + 94% of asking + specs
        $viewRes = $this->actingAs($buyerSecond)->get(route('listings.show', $vehicle));
        $viewRes->assertStatus(200);
        $viewRes->assertSee('Live offers');
        $viewRes->assertSee('Prices of other buyers are hidden.');
        $viewRes->assertSee('94% of asking');
        $viewRes->assertSee('Rs. 5,450,000');
        $viewRes->assertDontSee('5,600,000'); // Top competitor bid stays masked!
        $viewRes->assertSee('45 HP');
        $viewRes->assertSee('Plough, trailer');
        $viewRes->assertSee('CR book, revenue licence');
    }

    public function test_combined_district_vertical_filters_preserve_params_and_all_categories_paginates(): void
    {
        $seller = User::create([
            'name' => 'Multi District Seller',
            'phone' => '+94775556677',
            'district' => 'Anuradhapura',
            'city' => 'Kekirawa',
            'password' => 'Password123!',
        ]);
        $seller->role = User::ROLE_FARMER;
        $seller->save();

        // Seed 2 vehicles in different districts
        Listing::create([
            'farmer_id' => $seller->id,
            'vertical' => 'vehicles',
            'category_slug' => 'tractors',
            'crop_name' => 'Tractors',
            'title' => 'Anuradhapura Tractor Special',
            'district' => 'Anuradhapura',
            'city' => 'Kekirawa',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1,
            'available_quantity_kg' => 1,
            'min_order_kg' => 1,
            'asking_price_rs' => 2850000,
            'status' => 'open',
            'ends_at' => now()->addDays(7),
        ]);

        Listing::create([
            'farmer_id' => $seller->id,
            'vertical' => 'vehicles',
            'category_slug' => 'lorries',
            'crop_name' => 'Lorries',
            'title' => 'Kurunegala Freezer Lorry',
            'district' => 'Kurunegala',
            'city' => 'Kurunegala',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1,
            'available_quantity_kg' => 1,
            'min_order_kg' => 1,
            'asking_price_rs' => 4500000,
            'status' => 'open',
            'ends_at' => now()->addDays(7),
        ]);

        // Seed 13 extra produce listings so homepage All Categories exceeds 12 per page and paginates
        for ($i = 1; $i <= 13; $i++) {
            Listing::create([
                'farmer_id' => $seller->id,
                'vertical' => 'produce',
                'category_slug' => 'vegetables',
                'crop_name' => 'Tomato',
                'district' => 'Matale',
                'city' => 'Dambulla',
                'selling_mode' => 'partial_allowed',
                'total_quantity_kg' => 200 + $i,
                'available_quantity_kg' => 200 + $i,
                'min_order_kg' => 20,
                'status' => 'open',
                'ends_at' => now()->addDays(5),
            ]);
        }

        \Illuminate\Support\Facades\Cache::flush();

        // 1. All categories renders paginated All Listings section on page 1 + page 2 works
        $page1 = $this->get('/');
        $page1->assertStatus(200);
        $page1->assertSee('id="all-listings"', false);
        $page1->assertSee('Showing 1');
        $page1->assertSee('page=2');

        $page2 = $this->get('/?page=2');
        $page2->assertStatus(200);

        // 2. Filtering vertical=vehicles + district=Anuradhapura shows ONLY Anuradhapura vehicle & preserves district in pill links
        $filtered = $this->get('/?vertical=vehicles&district=Anuradhapura');
        $filtered->assertStatus(200);
        $filtered->assertSee('Anuradhapura Tractor Special');
        $filtered->assertDontSee('Kurunegala Freezer Lorry');
        $filtered->assertSee('district=Anuradhapura', false);
    }
}
