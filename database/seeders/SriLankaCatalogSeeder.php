<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Crop;
use Illuminate\Database\Seeder;

class SriLankaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCategories();
        $this->seedCrops();
    }

    private function seedCategories(): void
    {
        $categories = [
            // Root verticals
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
            // Produce subcategories (including Other)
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
                'name_en' => 'Paddy & Grains',
                'name_si' => 'වී සහ ධාන්‍ය',
                'name_ta' => 'நெல் & தானியங்கள்',
                'icon_name' => 'leaf',
                'sort_order' => 12,
            ],
            [
                'slug' => 'yams',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Yams & Roots',
                'name_si' => 'අල වර්ග',
                'name_ta' => 'கிழங்கு வகைகள்',
                'icon_name' => 'leaf',
                'sort_order' => 13,
            ],
            [
                'slug' => 'leafy-greens',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Leafy Greens',
                'name_si' => 'පළාවර්ග',
                'name_ta' => 'கீரை வகைகள்',
                'icon_name' => 'leaf',
                'sort_order' => 14,
            ],
            [
                'slug' => 'other-crops',
                'parent_slug' => 'produce',
                'vertical' => 'produce',
                'name_en' => 'Other Crops',
                'name_si' => 'වෙනත් භෝග',
                'name_ta' => 'பிற பயிர்கள்',
                'icon_name' => 'leaf',
                'sort_order' => 19,
            ],
            // Vehicle subcategories (including Other)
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
                'slug' => 'two-wheel-tractors',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Two-Wheel Tractors (Hand Tractors)',
                'name_si' => 'අත් ට්‍රැක්ටර්',
                'name_ta' => 'கை டிராக்டர்கள்',
                'icon_name' => 'cog',
                'sort_order' => 21,
            ],
            [
                'slug' => 'lorries',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Lorries',
                'name_si' => 'ලොරි',
                'name_ta' => 'லாரிகள்',
                'icon_name' => 'truck',
                'sort_order' => 22,
            ],
            [
                'slug' => 'pickups',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Pickups / Crew Cabs',
                'name_si' => 'පිකප් රථ / කැබ්',
                'name_ta' => 'பிக்கப் வாகனங்கள்',
                'icon_name' => 'truck',
                'sort_order' => 23,
            ],
            [
                'slug' => 'three-wheelers',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Three-wheelers',
                'name_si' => 'ත්‍රීවීලර්',
                'name_ta' => 'முச்சக்கர வண்டிகள்',
                'icon_name' => 'truck',
                'sort_order' => 24,
            ],
            [
                'slug' => 'harvesters',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Combine Harvesters',
                'name_si' => 'අස්වනු නෙළන යන්ත්‍ර',
                'name_ta' => 'அறுவடை இயந்திரங்கள்',
                'icon_name' => 'cog',
                'sort_order' => 25,
            ],
            [
                'slug' => 'trailers',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Trailers & Farm Implements',
                'name_si' => 'ට්‍රේලර් සහ කෘෂි උපකරණ',
                'name_ta' => 'டிரெய்லர்கள் & கருவிகள்',
                'icon_name' => 'cog',
                'sort_order' => 26,
            ],
            [
                'slug' => 'vans',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Vans',
                'name_si' => 'වෑන් රථ',
                'name_ta' => 'வேன்கள்',
                'icon_name' => 'truck',
                'sort_order' => 27,
            ],
            [
                'slug' => 'cars',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Cars',
                'name_si' => 'කාර් රථ',
                'name_ta' => 'கார்கள்',
                'icon_name' => 'truck',
                'sort_order' => 28,
            ],
            [
                'slug' => 'motorbikes',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Motorbikes',
                'name_si' => 'යතුරුපැදි',
                'name_ta' => 'மோட்டார் சைக்கிள்கள்',
                'icon_name' => 'truck',
                'sort_order' => 29,
            ],
            [
                'slug' => 'suvs-jeeps',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'SUVs & Jeeps',
                'name_si' => 'ජීප් සහ SUV රථ',
                'name_ta' => 'ஜீப் & SUV',
                'icon_name' => 'truck',
                'sort_order' => 30,
            ],
            [
                'slug' => 'buses',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Buses',
                'name_si' => 'බස් රථ',
                'name_ta' => 'பேருந்துகள்',
                'icon_name' => 'truck',
                'sort_order' => 31,
            ],
            [
                'slug' => 'other-vehicles',
                'parent_slug' => 'vehicles',
                'vertical' => 'vehicles',
                'name_en' => 'Other Vehicles',
                'name_si' => 'වෙනත් වාහන',
                'name_ta' => 'பிற வாகனங்கள்',
                'icon_name' => 'truck',
                'sort_order' => 39,
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }
    }

    private function seedCrops(): void
    {
        $crops = [
            // ================= VEGETABLES (එළවළු වර්ග) =================
            ['slug' => 'cabbage', 'name_en' => 'Cabbage', 'name_si' => 'ගෝවා', 'name_ta' => 'முட்டைக்கோஸ்', 'category' => 'Vegetables'],
            ['slug' => 'cauliflower', 'name_en' => 'Cauliflower', 'name_si' => 'මල්ගෝවා', 'name_ta' => 'காலிஃபிளவர்', 'category' => 'Vegetables'],
            ['slug' => 'red-cabbage', 'name_en' => 'Red Cabbage', 'name_si' => 'රතුගෝවා', 'name_ta' => 'சிவப்பு முட்டைக்கோஸ்', 'category' => 'Vegetables'],
            ['slug' => 'beans', 'name_en' => 'Beans', 'name_si' => 'බෝංචි', 'name_ta' => 'பீன்ஸ்', 'category' => 'Vegetables'],
            ['slug' => 'leeks', 'name_en' => 'Leeks', 'name_si' => 'ලීක්ස්', 'name_ta' => 'லீக்ஸ்', 'category' => 'Vegetables'],
            ['slug' => 'carrot-nuwara-eliya', 'name_en' => 'Carrot - Nuwara Eliya', 'name_si' => 'කැරට් - නුවරඑළිය', 'name_ta' => 'கேரட் - நுவரெலியா', 'category' => 'Vegetables'],
            ['slug' => 'carrot-jaffna', 'name_en' => 'Carrot - Jaffna', 'name_si' => 'කැරට් - යාපනය', 'name_ta' => 'கேரட் - யாழ்ப்பாணம்', 'category' => 'Vegetables'],
            ['slug' => 'beetroot-nuwara-eliya', 'name_en' => 'Beetroot - Nuwara Eliya', 'name_si' => 'කොළබීට් - නුවරඑළිය', 'name_ta' => 'பீட்ரூட் - நுவரெலியா', 'category' => 'Vegetables'],
            ['slug' => 'beetroot-cut-melsiripura', 'name_en' => 'Beetroot Cut - Melsiripura', 'name_si' => 'කට්බීට් - මැල්සිරිපුර', 'name_ta' => 'பீட்ரூட் - மெல்சிரிபுர', 'category' => 'Vegetables'],
            ['slug' => 'beetroot-cut-dambulla', 'name_en' => 'Beetroot Cut - Dambulla', 'name_si' => 'කට්බීට් - දඹුල්ල', 'name_ta' => 'பீட்ரூட் - தம்புள்ளை', 'category' => 'Vegetables'],
            ['slug' => 'beetroot-cut-jaffna', 'name_en' => 'Beetroot Cut - Jaffna', 'name_si' => 'කට්බීට් - යාපනය', 'name_ta' => 'பீட்ரூட் - யாழ்ப்பாணம்', 'category' => 'Vegetables'],
            ['slug' => 'beetroot-cut-puttalam', 'name_en' => 'Beetroot Cut - Puttalam', 'name_si' => 'කට්බීට් - පුත්තලම', 'name_ta' => 'பீட்ரூட் - புத்தளம்', 'category' => 'Vegetables'],
            ['slug' => 'tomato', 'name_en' => 'Tomato', 'name_si' => 'තක්කාලි', 'name_ta' => 'தக்காளி', 'category' => 'Vegetables'],
            ['slug' => 'radish', 'name_en' => 'Radish', 'name_si' => 'රාබු', 'name_ta' => 'முள்ளங்கி', 'category' => 'Vegetables'],
            ['slug' => 'knolkhol', 'name_en' => 'Knolkhol', 'name_si' => 'නෝකෝල්', 'name_ta' => 'நூல்கோல்', 'category' => 'Vegetables'],
            ['slug' => 'cooking-melon', 'name_en' => 'Cooking Melon (Kekiri)', 'name_si' => 'කැකිරි', 'name_ta' => 'வெள்ளரி (கெக்கிரி)', 'category' => 'Vegetables'],
            ['slug' => 'cucumber', 'name_en' => 'Cucumber', 'name_si' => 'පිපිඤ්ඤා', 'name_ta' => 'வெள்ளரிக்காய்', 'category' => 'Vegetables'],
            ['slug' => 'potatoes-nuwara-eliya', 'name_en' => 'Potatoes - Nuwara Eliya', 'name_si' => 'අර්තාපල් - නුවරඑළිය', 'name_ta' => 'உருளைக்கிழங்கு - நுவரெலியா', 'category' => 'Vegetables'],
            ['slug' => 'potatoes-jaffna', 'name_en' => 'Potatoes - Jaffna', 'name_si' => 'අර්තාපල් - යාපනය', 'name_ta' => 'உருளைக்கிழங்கு - யாழ்ப்பாணம்', 'category' => 'Vegetables'],
            ['slug' => 'potatoes-welimada', 'name_en' => 'Potatoes - Welimada', 'name_si' => 'අර්තාපල් - වැලිමඩ', 'name_ta' => 'உருளைக்கிழங்கு - வெலிமடை', 'category' => 'Vegetables'],
            ['slug' => 'potatoes-import', 'name_en' => 'Potatoes - Import', 'name_si' => 'අර්තාපල් - ආනයන', 'name_ta' => 'உருளைக்கிழங்கு - இறக்குமதி', 'category' => 'Vegetables'],
            ['slug' => 'ridge-gourd', 'name_en' => 'Ridge Gourd', 'name_si' => 'වැටකොළු', 'name_ta' => 'பீர்க்கங்காய்', 'category' => 'Vegetables'],
            ['slug' => 'ladys-fingers', 'name_en' => "Lady's Fingers (Okra)", 'name_si' => 'බණ්ඩක්කා', 'name_ta' => 'வெண்டைக்காய்', 'category' => 'Vegetables'],
            ['slug' => 'snake-gourd', 'name_en' => 'Snake Gourd', 'name_si' => 'පතෝල', 'name_ta' => 'புடலங்காய்', 'category' => 'Vegetables'],
            ['slug' => 'bitter-gourd', 'name_en' => 'Bitter Gourd', 'name_si' => 'කරවිල', 'name_ta' => 'பாகற்காய்', 'category' => 'Vegetables'],
            ['slug' => 'thumbakarawila', 'name_en' => 'Thumbakarawila (Spiny Gourd)', 'name_si' => 'තුඹකරවිල', 'name_ta' => 'பழுபாகல்', 'category' => 'Vegetables'],
            ['slug' => 'pumpkin-malaysian', 'name_en' => 'Pumpkin - Malaysian', 'name_si' => 'වට්ටක්කා - මැලේසියන්', 'name_ta' => 'பூசணிக்காய் - மலேசியன்', 'category' => 'Vegetables'],
            ['slug' => 'pumpkin-local', 'name_en' => 'Pumpkin - Local', 'name_si' => 'වට්ටක්කා - ලොකු', 'name_ta' => 'பூசணிக்காய் - உள்ளூர்', 'category' => 'Vegetables'],
            ['slug' => 'butternut-squash', 'name_en' => 'Butternut Squash (Batana)', 'name_si' => 'බටානා', 'name_ta' => 'பட்டர்நட் பூசணி', 'category' => 'Vegetables'],
            ['slug' => 'brinjal', 'name_en' => 'Brinjal', 'name_si' => 'වම්බටු', 'name_ta' => 'கத்தரிக்காய்', 'category' => 'Vegetables'],
            ['slug' => 'thibbatu', 'name_en' => 'Thibbatu (Turkey Berry)', 'name_si' => 'තිබ්බටු', 'name_ta' => 'சுண்டைக்காய்', 'category' => 'Vegetables'],
            ['slug' => 'thai-eggplant', 'name_en' => 'Thai Eggplant (Elabatu)', 'name_si' => 'එළබටු', 'name_ta' => 'கண்டங்கத்திரி', 'category' => 'Vegetables'],
            ['slug' => 'bola-batu', 'name_en' => 'Eggplant (Bola Batu)', 'name_si' => 'බෝලබටු', 'name_ta' => 'உருண்டை கத்தரி', 'category' => 'Vegetables'],
            ['slug' => 'winged-bean', 'name_en' => 'Winged Bean (Dambala)', 'name_si' => 'දඹල', 'name_ta' => 'சிறகு அவரை', 'category' => 'Vegetables'],
            ['slug' => 'yard-long-beans', 'name_en' => 'Yard-Long Beans', 'name_si' => 'මෑකරල්', 'name_ta' => 'பயத்தங்காய்', 'category' => 'Vegetables'],
            ['slug' => 'drumsticks', 'name_en' => 'Drumsticks', 'name_si' => 'මුරුංගා', 'name_ta' => 'முருங்கைக்காய்', 'category' => 'Vegetables'],
            ['slug' => 'ash-plantain', 'name_en' => 'Ash Plantain', 'name_si' => 'අළුකෙසෙල්', 'name_ta' => 'வாழைக்காய்', 'category' => 'Vegetables'],
            ['slug' => 'plantain-flower', 'name_en' => 'Plantain Flower', 'name_si' => 'කෙසෙල්මුව', 'name_ta' => 'வாழைப்பூ', 'category' => 'Vegetables'],
            ['slug' => 'ambarella', 'name_en' => 'Ambarella', 'name_si' => 'ඇඹරැල්ලා', 'name_ta' => 'அம்பரெல்லா', 'category' => 'Vegetables'],
            ['slug' => 'chow-chow', 'name_en' => 'Chow Chow', 'name_si' => 'චව්චව්', 'name_ta' => 'சௌசௌ', 'category' => 'Vegetables'],
            ['slug' => 'lime', 'name_en' => 'Lime', 'name_si' => 'දෙහි', 'name_ta' => 'எலுமிச்சை', 'category' => 'Vegetables'],
            ['slug' => 'capsicum', 'name_en' => 'Capsicum', 'name_si' => 'මාළුමිරිස්', 'name_ta' => 'குடைமிளகாய்', 'category' => 'Vegetables'],
            ['slug' => 'green-chilli', 'name_en' => 'Green Chili', 'name_si' => 'අමුමිරිස්', 'name_ta' => 'பச்சை மிளகாய்', 'category' => 'Vegetables'],
            ['slug' => 'dry-chilies', 'name_en' => 'Dry Chilies', 'name_si' => 'වියළි මිරිස්', 'name_ta' => 'காய்ந்த மிளகாய்', 'category' => 'Vegetables'],
            ['slug' => 'nai-miris', 'name_en' => 'Nai Miris (Scotch Bonnet)', 'name_si' => 'නයිමිරිස්', 'name_ta' => 'நாய் மிளகாய்', 'category' => 'Vegetables'],
            ['slug' => 'ginger', 'name_en' => 'Ginger', 'name_si' => 'ඉඟුරු', 'name_ta' => 'இஞ்சி', 'category' => 'Vegetables'],
            ['slug' => 'turmeric', 'name_en' => 'Turmeric', 'name_si' => 'කහ', 'name_ta' => 'மஞ்சள்', 'category' => 'Vegetables'],
            ['slug' => 'jackfruit-polos', 'name_en' => 'Jackfruit (Polos)', 'name_si' => 'පොළොස්', 'name_ta' => 'இளம்பலா', 'category' => 'Vegetables'],
            ['slug' => 'red-onion-import', 'name_en' => 'Red Onion - Import', 'name_si' => 'රතුළූණු - ආනයන', 'name_ta' => 'சின்ன வெங்காயம் - இறக்குமதி', 'category' => 'Vegetables'],
            ['slug' => 'red-onion-lanka', 'name_en' => 'Red Onion - Lanka', 'name_si' => 'රතුළූණු - ලංකා', 'name_ta' => 'சின்ன வெங்காயம் - உள்ளூர்', 'category' => 'Vegetables'],
            ['slug' => 'big-onion-import', 'name_en' => 'Big Onion - Import', 'name_si' => 'ලොකුළූණු - ආනයන', 'name_ta' => 'பெரிய வெங்காயம் - இறக்குமதி', 'category' => 'Vegetables'],
            ['slug' => 'big-onion-lanka', 'name_en' => 'Big Onion - Lanka', 'name_si' => 'ලොකුළූණු - ලංකා', 'name_ta' => 'பெரிய வெங்காயம் - உள்ளூர்', 'category' => 'Vegetables'],
            ['slug' => 'garlic', 'name_en' => 'Garlic', 'name_si' => 'සුදුළූණු', 'name_ta' => 'பூண்டு', 'category' => 'Vegetables'],

            // ================= YAMS & ROOTS (අල වර්ග) =================
            ['slug' => 'lotus-roots', 'name_en' => 'Lotus Roots', 'name_si' => 'නෙළුම් අල', 'name_ta' => 'தாமரைக் கிழங்கு', 'category' => 'Yams'],
            ['slug' => 'kohila', 'name_en' => 'Kohila', 'name_si' => 'කොහිල අල', 'name_ta' => 'கொஹிலா', 'category' => 'Yams'],
            ['slug' => 'kiriala', 'name_en' => 'Kiriala (Taro)', 'name_si' => 'කිරි අල', 'name_ta' => 'சேப்பங்கிழங்கு', 'category' => 'Yams'],
            ['slug' => 'manioc', 'name_en' => 'Manioc (Cassava)', 'name_si' => 'මඤ්ඤොක්කා', 'name_ta' => 'மரவள்ளிக்கிழங்கு', 'category' => 'Yams'],
            ['slug' => 'sweet-potato', 'name_en' => 'Sweet Potato', 'name_si' => 'බතල', 'name_ta' => 'சர்க்கரைவள்ளிக் கிழங்கு', 'category' => 'Yams'],
            ['slug' => 'innala-baby-potato', 'name_en' => 'Innala (Baby Potato)', 'name_si' => 'ඉන්නල', 'name_ta' => 'இன்னல கிழங்கு', 'category' => 'Yams'],

            // ================= LEAFY GREENS (පළාවර්ග) =================
            ['slug' => 'onion-leaves', 'name_en' => 'Onion Leaves', 'name_si' => 'ළූණුකොළ', 'name_ta' => 'வெங்காயத் தாள்', 'category' => 'Leafy Greens'],
            ['slug' => 'mukunuwenna', 'name_en' => 'Mukunuwenna', 'name_si' => 'මුකුණුවැන්න', 'name_ta' => 'பொன்னாங்கண்ணி', 'category' => 'Leafy Greens'],
            ['slug' => 'lettuce', 'name_en' => 'Lettuce', 'name_si' => 'සලාද', 'name_ta' => 'லெட்யூஸ்', 'category' => 'Leafy Greens'],
            ['slug' => 'gotukola', 'name_en' => 'Gotukola', 'name_si' => 'ගොටුකොළ', 'name_ta' => 'வல்லாரை', 'category' => 'Leafy Greens'],
            ['slug' => 'curry-leaves', 'name_en' => 'Curry Leaves', 'name_si' => 'කරපිංචා', 'name_ta' => 'கறிவேப்பிலை', 'category' => 'Leafy Greens'],
            ['slug' => 'athugowa', 'name_en' => 'Athugowa', 'name_si' => 'අතුගෝවා', 'name_ta' => 'அத்துகோவா', 'category' => 'Leafy Greens'],
            ['slug' => 'spinach', 'name_en' => 'Spinach (Nivithi)', 'name_si' => 'නිවිති', 'name_ta' => 'பசலைக்கீரை', 'category' => 'Leafy Greens'],
            ['slug' => 'water-spinach-kankun', 'name_en' => 'Water Spinach (Kankun)', 'name_si' => 'කංකුන්', 'name_ta' => 'வள்ளிக்கீரை', 'category' => 'Leafy Greens'],

            // ================= GRAINS & PULSES (ධාන්‍ය) =================
            ['slug' => 'corn', 'name_en' => 'Corn (Maize)', 'name_si' => 'බඩ ඉරිඟු ඇට', 'name_ta' => 'மக்காச்சோளம்', 'category' => 'Grains'],
            ['slug' => 'soya-bean', 'name_en' => 'Soya Bean', 'name_si' => 'සෝයා බෝංචි', 'name_ta' => 'சோயா பீன்ஸ்', 'category' => 'Grains'],
            ['slug' => 'tamarind', 'name_en' => 'Tamarind', 'name_si' => 'සියඹලා', 'name_ta' => 'புளி', 'category' => 'Grains'],
            ['slug' => 'sesame', 'name_en' => 'Sesame', 'name_si' => 'තල', 'name_ta' => 'எள்', 'category' => 'Grains'],
            ['slug' => 'green-gram', 'name_en' => 'Green Gram', 'name_si' => 'මුංඇට', 'name_ta' => 'பாசிப்பயறு', 'category' => 'Grains'],
            ['slug' => 'cowpea', 'name_en' => 'Cowpea', 'name_si' => 'කව්පි', 'name_ta' => 'கௌபி', 'category' => 'Grains'],
            ['slug' => 'finger-millet', 'name_en' => 'Finger Millet (Kurakkan)', 'name_si' => 'කුරක්කන්', 'name_ta' => 'கேழ்வரகு', 'category' => 'Grains'],
            ['slug' => 'gram-kadala', 'name_en' => 'Gram (Chickpea)', 'name_si' => 'කඩල', 'name_ta' => 'கொண்டைக்கடலை', 'category' => 'Grains'],
            ['slug' => 'peanuts', 'name_en' => 'Peanuts', 'name_si' => 'රටකජු', 'name_ta' => 'நிலக்கடலை', 'category' => 'Grains'],

            // ================= FRUITS (පළතුරු වර්ග) =================
            ['slug' => 'banana-seeni', 'name_en' => 'Banana - Seeni', 'name_si' => 'සීනි කෙසෙල්', 'name_ta' => 'சீனி வாழைப்பழம்', 'category' => 'Fruits'],
            ['slug' => 'banana-ambul', 'name_en' => 'Banana - Ambul', 'name_si' => 'ඇඹුල් කෙසෙල්', 'name_ta' => 'புளிப்பு வாழைப்பழம்', 'category' => 'Fruits'],
            ['slug' => 'banana-kolikuttu', 'name_en' => 'Banana - Kolikuttu', 'name_si' => 'කෝලිකුට්ටු', 'name_ta' => 'கோலிக்குட்டு', 'category' => 'Fruits'],
            ['slug' => 'banana-ambun', 'name_en' => 'Banana - Ambun', 'name_si' => 'ඇම්බුන් කෙසෙල්', 'name_ta' => 'அம்புன் வாழைப்பழம்', 'category' => 'Fruits'],
            ['slug' => 'banana-rathambala', 'name_en' => 'Banana - Rathambala', 'name_si' => 'රතඹලා කෙසෙල්', 'name_ta' => 'செவ்வாழை', 'category' => 'Fruits'],
            ['slug' => 'guava', 'name_en' => 'Guava', 'name_si' => 'පේර', 'name_ta' => 'கொய்யா', 'category' => 'Fruits'],
            ['slug' => 'papaya', 'name_en' => 'Papaya', 'name_si' => 'පැපොල්', 'name_ta' => 'பப்பாளி', 'category' => 'Fruits'],
            ['slug' => 'watermelon', 'name_en' => 'Watermelon', 'name_si' => 'කොමඩු', 'name_ta' => 'தர்பூசணி', 'category' => 'Fruits'],
            ['slug' => 'pineapple', 'name_en' => 'Pineapple', 'name_si' => 'අන්නාසි', 'name_ta' => 'அன்னாசி', 'category' => 'Fruits'],
            ['slug' => 'mango-mal', 'name_en' => 'Mango - Mal', 'name_si' => 'මාළු අඹ', 'name_ta' => 'மாம்பழம்', 'category' => 'Fruits'],
            ['slug' => 'mango-karthakolomban', 'name_en' => 'Mango - Karthakolomban', 'name_si' => 'කර්ත කොලොම්බන්', 'name_ta' => 'கறுத்தக்கொழும்பான்', 'category' => 'Fruits'],
            ['slug' => 'mango-tjc', 'name_en' => 'Mango - TJC (Alphonso)', 'name_si' => 'අල්පොන්සු - TJC', 'name_ta' => 'TJC மாம்பழம்', 'category' => 'Fruits'],
            ['slug' => 'mango-other', 'name_en' => 'Mango - Other', 'name_si' => 'වෙනත් අඹ', 'name_ta' => 'பிற மாம்பழம்', 'category' => 'Fruits'],
            ['slug' => 'passion-fruit', 'name_en' => 'Passion Fruit', 'name_si' => 'පැෂන්', 'name_ta' => 'கொடித்தோடை', 'category' => 'Fruits'],
            ['slug' => 'avocado', 'name_en' => 'Avocado', 'name_si' => 'අලිපේර', 'name_ta' => 'வெண்ணெய்ப்பழம்', 'category' => 'Fruits'],
            ['slug' => 'soursop', 'name_en' => 'Soursop (Katu Anoda)', 'name_si' => 'කටු අනෝදා', 'name_ta' => 'முள்சீத்தா', 'category' => 'Fruits'],
            ['slug' => 'gooseberry-nelli', 'name_en' => 'Gooseberry (Nelli)', 'name_si' => 'බෙහෙත් නෙල්ලි', 'name_ta' => 'நெல்லிக்காய்', 'category' => 'Fruits'],
            ['slug' => 'woodapple', 'name_en' => 'Woodapple', 'name_si' => 'දිවුල්', 'name_ta' => 'விளாம்பழம்', 'category' => 'Fruits'],
            ['slug' => 'indian-bael-beli', 'name_en' => 'Indian Bael (Beli)', 'name_si' => 'බෙලි', 'name_ta' => 'வில்வம்', 'category' => 'Fruits'],
            ['slug' => 'king-coconut', 'name_en' => 'King Coconut', 'name_si' => 'තැඹිලි', 'name_ta' => 'இளநீர்', 'category' => 'Fruits'],
            ['slug' => 'coconut', 'name_en' => 'Coconut', 'name_si' => 'පොල්', 'name_ta' => 'தேங்காய்', 'category' => 'Fruits'],

            // ================= OTHER PRODUCE (වෙනත්) =================
            ['slug' => 'other-produce', 'name_en' => 'Other Produce / Crop', 'name_si' => 'වෙනත් අස්වනු / එළවළු / පළතුරු', 'name_ta' => 'பிற விளைபொருட்கள்', 'category' => 'Other'],
        ];

        foreach ($crops as $crop) {
            Crop::updateOrCreate(
                ['slug' => $crop['slug']],
                array_merge(['name_ta' => $crop['name_en']], $crop, ['is_active' => true])
            );
        }
    }
}
