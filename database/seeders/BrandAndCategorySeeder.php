<?php

namespace Database\Seeders;

use App\Models\BrandSetting;
use App\Models\Category;
use App\Services\BrandManager;
use Illuminate\Database\Seeder;

class BrandAndCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (BrandManager::DEFAULTS as $key => $locales) {
            foreach ($locales as $locale => $value) {
                BrandSetting::updateOrCreate(
                    ['key' => $key, 'locale' => $locale],
                    ['value' => $value]
                );
            }
        }

        BrandManager::flushCache();

        $categories = [
            [
                'slug' => 'produce',
                'parent_slug' => null,
                'vertical' => 'produce',
                'name_en' => 'Vegetables & Fruits',
                'name_si' => 'එළවළු සහ පළතුරු',
                'name_ta' => 'காய்கறிகள் & பழங்கள்',
                'icon_name' => 'sprout',
                'sort_order' => 1,
            ],
            [
                'slug' => 'vehicles',
                'parent_slug' => null,
                'vertical' => 'vehicles',
                'name_en' => 'Vehicles',
                'name_si' => 'වාහන',
                'name_ta' => 'வாகனங்கள்',
                'icon_name' => 'truck',
                'sort_order' => 2,
            ],
            // Produce subcategories (Category Section: Vegetables, Fruits, Paddy, Other Crops)
            [
                'slug' => 'vegetables',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Vegetables',
                'name_si' => 'එළවළු',
                'name_ta' => 'காய்கறிகள்',
                'icon_name' => 'leaf',
                'sort_order' => 10,
            ],
            [
                'slug' => 'fruits',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Fruits',
                'name_si' => 'පළතුරු',
                'name_ta' => 'பழங்கள்',
                'icon_name' => 'leaf',
                'sort_order' => 11,
            ],
            [
                'slug' => 'paddy',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Paddy',
                'name_si' => 'වී',
                'name_ta' => 'நெல்',
                'icon_name' => 'leaf',
                'sort_order' => 12,
            ],
            [
                'slug' => 'other-crops',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Other Crops',
                'name_si' => 'වෙනත් භෝග',
                'name_ta' => 'பிற பயிர்கள்',
                'icon_name' => 'leaf',
                'sort_order' => 13,
            ],
            // Vehicle subcategories (Category Section & Header: Tractors, Lorries, Pickups, Three-wheelers)
            [
                'slug' => 'tractors',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Tractors',
                'name_si' => 'ට්‍රැක්ටර්',
                'name_ta' => 'டிராக்டர்கள்',
                'icon_name' => 'cog',
                'sort_order' => 20,
            ],
            [
                'slug' => 'lorries',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Lorries',
                'name_si' => 'ලොරි',
                'name_ta' => 'லாரிகள்',
                'icon_name' => 'truck',
                'sort_order' => 21,
            ],
            [
                'slug' => 'pickups',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Pickups',
                'name_si' => 'පිකප් රථ',
                'name_ta' => 'பிக்கப் வாகனங்கள்',
                'icon_name' => 'truck',
                'sort_order' => 22,
            ],
            [
                'slug' => 'three-wheelers',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Three-wheelers',
                'name_si' => 'ත්‍රීවීලර්',
                'name_ta' => 'முச்சக்கர வண்டிகள்',
                'icon_name' => 'truck',
                'sort_order' => 23,
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }
    }
}
