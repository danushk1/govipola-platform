<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Crop;
use App\Models\User;
use Database\Seeders\SriLankaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SriLankaCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_all_dambulla_produce_vehicles_and_other_options_idempotently(): void
    {
        $this->seed(SriLankaCatalogSeeder::class);
        $firstCropsCount = Crop::count();
        $firstVehicleCatsCount = Category::where('vertical', 'vehicles')->whereNotNull('parent_slug')->count();

        // Idempotency check
        $this->seed(SriLankaCatalogSeeder::class);
        $this->assertSame($firstCropsCount, Crop::count());
        $this->assertSame($firstVehicleCatsCount, Category::where('vertical', 'vehicles')->whereNotNull('parent_slug')->count());

        $this->assertGreaterThanOrEqual(98, $firstCropsCount);
        $this->assertGreaterThanOrEqual(13, $firstVehicleCatsCount);

        // Spot-check Dambulla sheet items + Other options
        $this->assertDatabaseHas('crops', ['slug' => 'cabbage', 'name_si' => 'ගෝවා']);
        $this->assertDatabaseHas('crops', ['slug' => 'thumbakarawila', 'name_si' => 'තුඹකරවිල']);
        $this->assertDatabaseHas('crops', ['slug' => 'lotus-roots', 'name_si' => 'නෙළුම් අල']);
        $this->assertDatabaseHas('crops', ['slug' => 'gotukola', 'name_si' => 'ගොටුකොළ']);
        $this->assertDatabaseHas('crops', ['slug' => 'finger-millet', 'name_si' => 'කුරක්කන්']);
        $this->assertDatabaseHas('crops', ['slug' => 'banana-kolikuttu', 'name_si' => 'කෝලිකුට්ටු']);
        $this->assertDatabaseHas('crops', ['slug' => 'other-produce', 'name_en' => 'Other Produce / Crop']);

        $this->assertDatabaseHas('categories', ['slug' => 'other-crops', 'vertical' => 'produce']);
        $this->assertDatabaseHas('categories', ['slug' => 'other-vehicles', 'vertical' => 'vehicles', 'name_si' => 'වෙනත් වාහන']);
        $this->assertDatabaseHas('categories', ['slug' => 'two-wheel-tractors', 'vertical' => 'vehicles']);
        $this->assertDatabaseHas('categories', ['slug' => 'harvesters', 'vertical' => 'vehicles']);
    }

    public function test_farmer_can_select_and_submit_other_vehicle_category(): void
    {
        $this->seed(SriLankaCatalogSeeder::class);

        $farmer = User::create([
            'name' => 'Catalog Test Farmer',
            'phone' => '+94776667788',
            'district' => 'Matale',
            'city' => 'Dambulla',
            'password' => Hash::make('Password123!'),
        ]);
        $farmer->role = User::ROLE_FARMER;
        $farmer->save();

        $createPage = $this->actingAs($farmer)->get(route('listings.create', ['vertical' => 'vehicles']));
        $createPage->assertOk();
        $createPage->assertSee('Other Vehicles');
        $createPage->assertSee('Other Produce / Crop');

        $storeRes = $this->actingAs($farmer)->post(route('listings.store'), [
            'vertical' => 'vehicles',
            'category_slug' => 'other-vehicles',
            'title' => 'Custom Farm Water Bowser',
            'asking_price_rs' => 1450000,
            'district' => 'Matale',
            'city' => 'Dambulla',
            'vehicle_specs' => [
                'year' => 2020,
                'condition' => 'Registered used',
            ],
        ]);

        $storeRes->assertRedirect();
        $this->assertDatabaseHas('listings', [
            'farmer_id' => $farmer->id,
            'vertical' => 'vehicles',
            'category_slug' => 'other-vehicles',
            'title' => 'Custom Farm Water Bowser',
        ]);
    }
}
