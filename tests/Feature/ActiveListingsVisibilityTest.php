<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActiveListingsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_only_shows_active_unexpired_unsold_listings_and_admin_sees_ended_sold_tab(): void
    {
        $activeCrop = Crop::firstOrCreate(
            ['slug' => 'visibility-active-tomato'],
            ['name_en' => 'Active Fresh Tomato', 'name_si' => 'තක්කාලි', 'name_ta' => 'தக்காளி', 'is_active' => true]
        );
        $expiredCrop = Crop::firstOrCreate(
            ['slug' => 'visibility-expired-cabbage'],
            ['name_en' => 'Expired Old Cabbage', 'name_si' => 'ගෝවා', 'name_ta' => 'முட்டைக்கோஸ்', 'is_active' => true]
        );
        $soldCrop = Crop::firstOrCreate(
            ['slug' => 'visibility-sold-leeks'],
            ['name_en' => 'Sold Out Leeks', 'name_si' => 'ලීක්ස්', 'name_ta' => 'லீக்ஸ்', 'is_active' => true]
        );

        $farmer = User::create([
            'name' => 'Visibility Farmer',
            'phone' => '+94775551122',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => Hash::make('Password123!'),
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        // 1. Active listing (should appear on homepage)
        $active = Listing::create([
            'farmer_id' => $farmer->id,
            'vertical' => 'produce',
            'crop_id' => $activeCrop->id,
            'crop_name' => 'Active Fresh Tomato',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'min_order_kg' => 500,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->addDays(3),
        ]);

        // 2. Expired listing (status still open, but ends_at in past -> MUST NOT appear on homepage)
        $expired = Listing::create([
            'farmer_id' => $farmer->id,
            'vertical' => 'produce',
            'crop_id' => $expiredCrop->id,
            'crop_name' => 'Expired Old Cabbage',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 400,
            'available_quantity_kg' => 400,
            'min_order_kg' => 400,
            'quality_grade' => 'A',
            'status' => 'open',
            'ends_at' => now()->subHours(2),
        ]);

        // 3. Sold / completed listing (MUST NOT appear on homepage)
        $sold = Listing::create([
            'farmer_id' => $farmer->id,
            'vertical' => 'produce',
            'crop_id' => $soldCrop->id,
            'crop_name' => 'Sold Out Leeks',
            'district' => 'Nuwara Eliya',
            'city' => 'Nuwara Eliya',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 300,
            'available_quantity_kg' => 0,
            'min_order_kg' => 300,
            'quality_grade' => 'A',
            'status' => 'completed',
            'ends_at' => now()->addDays(2),
        ]);

        // Homepage & filtered produce page only show active listing
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Active Fresh Tomato');
        $home->assertDontSee('Expired Old Cabbage');
        $home->assertDontSee('Sold Out Leeks');

        $filtered = $this->get('/?vertical=produce');
        $filtered->assertOk();
        $filtered->assertSee('Active Fresh Tomato');
        $filtered->assertDontSee('Expired Old Cabbage');
        $filtered->assertDontSee('Sold Out Leeks');

        // Scopes match expectations
        $this->assertEquals([$active->id], Listing::activePublic()->pluck('id')->all());
        $endedIds = Listing::endedOrSold()->pluck('id')->all();
        $this->assertContains($expired->id, $endedIds);
        $this->assertContains($sold->id, $endedIds);
        $this->assertNotContains($active->id, $endedIds);

        // Admin panel renders both tabs cleanly
        $admin = User::create([
            'name' => 'Super Admin',
            'phone' => '+94700000099',
            'email' => 'admin-tabs@govipola.lk',
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => Hash::make('Password123!'),
        ]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $adminPage = $this->actingAs($admin)->get('/admin/listings');
        $adminPage->assertOk();
        $adminPage->assertSee('Active (Live)');
        $adminPage->assertSee('Ended &amp; Sold', false);
    }
}
