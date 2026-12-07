<?php

namespace Database\Seeders;

use App\Models\BannedIdentifier;
use App\Models\Bid;
use App\Models\Crop;
use App\Models\District;
use App\Models\Listing;
use App\Models\MarketPrice;
use App\Models\PlatformSetting;
use App\Models\PointPack;
use App\Models\PointTransaction;
use App\Models\Rating;
use App\Models\SavedAlert;
use App\Models\User;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Platform Settings (Section 3.4 & 3.9)
        foreach (SettingsService::DEFAULTS as $key => $val) {
            PlatformSetting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $val, 'description' => 'System default setting']
            );
        }

        // 2. Seed All 25 Sri Lankan Administrative Districts
        $districts = [
            ['en' => 'Matale', 'si' => 'මාතලේ', 'ta' => 'மாத்தளை', 'province' => 'Central'],
            ['en' => 'Kandy', 'si' => 'මහනුවර', 'ta' => 'கண்டி', 'province' => 'Central'],
            ['en' => 'Nuwara Eliya', 'si' => 'නුවරඑළිය', 'ta' => 'நுவரெலியா', 'province' => 'Central'],
            ['en' => 'Kurunegala', 'si' => 'කුරුණෑගල', 'ta' => 'குருநாகல்', 'province' => 'North Western'],
            ['en' => 'Anuradhapura', 'si' => 'අනුරාධපුරය', 'ta' => 'அனுராதபுரம்', 'province' => 'North Central'],
            ['en' => 'Polonnaruwa', 'si' => 'පොළොන්නරුව', 'ta' => 'பொலன்னறுவை', 'province' => 'North Central'],
            ['en' => 'Badulla', 'si' => 'බදුල්ල', 'ta' => 'பதுளை', 'province' => 'Uva'],
            ['en' => 'Monaragala', 'si' => 'මොණරාගල', 'ta' => 'மொணராகலை', 'province' => 'Uva'],
            ['en' => 'Ratnapura', 'si' => 'රත්නපුර', 'ta' => 'இரத்தினபுரி', 'province' => 'Sabaragamuwa'],
            ['en' => 'Kegalle', 'si' => 'කෑගල්ල', 'ta' => 'கேகாலை', 'province' => 'Sabaragamuwa'],
            ['en' => 'Colombo', 'si' => 'කොළඹ', 'ta' => 'கொழும்பு', 'province' => 'Western'],
            ['en' => 'Gampaha', 'si' => 'ගම්පහ', 'ta' => 'கம்பஹா', 'province' => 'Western'],
            ['en' => 'Kalutara', 'si' => 'කළුතර', 'ta' => 'களுத்துறை', 'province' => 'Western'],
            ['en' => 'Galle', 'si' => 'ගාල්ල', 'ta' => 'காலி', 'province' => 'Southern'],
            ['en' => 'Matara', 'si' => 'මාතර', 'ta' => 'மாத்தறை', 'province' => 'Southern'],
            ['en' => 'Hambantota', 'si' => 'හම්බන්තොට', 'ta' => 'அம்பாந்தோட்டை', 'province' => 'Southern'],
            ['en' => 'Jaffna', 'si' => 'යාපනය', 'ta' => 'யாழ்ப்பாணம்', 'province' => 'Northern'],
            ['en' => 'Kilinochchi', 'si' => 'කිලිනොච්චිය', 'ta' => 'கிளிநொச்சி', 'province' => 'Northern'],
            ['en' => 'Mannar', 'si' => 'මන්නාරම', 'ta' => 'மன்னார்', 'province' => 'Northern'],
            ['en' => 'Vavuniya', 'si' => 'වවුනියාව', 'ta' => 'வவுனியா', 'province' => 'Northern'],
            ['en' => 'Mullaitivu', 'si' => 'මුලතිව්', 'ta' => 'முல்லைத்தீவு', 'province' => 'Northern'],
            ['en' => 'Batticaloa', 'si' => 'මඩකලපුව', 'ta' => 'மட்டக்களப்பு', 'province' => 'Eastern'],
            ['en' => 'Ampara', 'si' => 'අම්පාර', 'ta' => 'அம்பாறை', 'province' => 'Eastern'],
            ['en' => 'Trincomalee', 'si' => 'ත්‍රිකුණාමලය', 'ta' => 'திருகோணமலை', 'province' => 'Eastern'],
            ['en' => 'Puttalam', 'si' => 'පුත්තලම', 'ta' => 'புத்தளம்', 'province' => 'North Western'],
        ];

        foreach ($districts as $d) {
            District::updateOrCreate(
                ['name_en' => $d['en']],
                [
                    'name_si' => $d['si'],
                    'name_ta' => $d['ta'],
                    'province' => $d['province'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Seed Core Sri Lankan Crops
        $crops = [
            ['en' => 'Tomato', 'si' => 'තක්කාලි', 'ta' => 'தக்காளி', 'cat' => 'vegetables'],
            ['en' => 'Carrot', 'si' => 'කැරට්', 'ta' => 'கேரட்', 'cat' => 'vegetables'],
            ['en' => 'Beans', 'si' => 'බෝංචි', 'ta' => 'பீன்ஸ்', 'cat' => 'vegetables'],
            ['en' => 'Cabbage', 'si' => 'ගෝවා', 'ta' => 'முட்டைக்கோஸ்', 'cat' => 'vegetables'],
            ['en' => 'Leeks', 'si' => 'ලීක්ස්', 'ta' => 'லீக்ஸ்', 'cat' => 'vegetables'],
            ['en' => 'Potato', 'si' => 'අල', 'ta' => 'உருளைக்கிழங்கு', 'cat' => 'vegetables'],
            ['en' => 'Big Onion', 'si' => 'ලොකු ළූණු', 'ta' => 'பெரிய வெங்காயம்', 'cat' => 'vegetables'],
            ['en' => 'Green Chilli', 'si' => 'අමු මිරිස්', 'ta' => 'பச்சை மிளகாய்', 'cat' => 'vegetables'],
            ['en' => 'Pumpkin', 'si' => 'වට්ටක්කා', 'ta' => 'பூசணிக்காய்', 'cat' => 'vegetables'],
            ['en' => 'Brinjal', 'si' => 'වම්බටු', 'ta' => 'கத்தரிக்காய்', 'cat' => 'vegetables'],
        ];

        foreach ($crops as $c) {
            Crop::updateOrCreate(
                ['name_en' => $c['en']],
                [
                    'name_si' => $c['si'],
                    'name_ta' => $c['ta'],
                    'category' => $c['cat'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Seed Standard Point Packs (Section 3.4)
        $packs = [
            ['name' => 'Starter Pack', 'points' => 15, 'price_rs' => 150.00, 'sort' => 1],
            ['name' => 'Standard Pack', 'points' => 50, 'price_rs' => 450.00, 'sort' => 2],
            ['name' => 'Pro Trader Pack', 'points' => 120, 'price_rs' => 1000.00, 'sort' => 3],
            ['name' => 'Commercial Bulk Pack', 'points' => 300, 'price_rs' => 2400.00, 'sort' => 4],
        ];

        foreach ($packs as $p) {
            PointPack::updateOrCreate(['name' => $p['name']], [
                'points' => $p['points'],
                'price_rs' => $p['price_rs'],
                'is_active' => true,
                'sort' => $p['sort'],
            ]);
        }

        // 5. Seed Administrative Accounts
        $adminPassword = Hash::make(env('ADMIN_DEFAULT_PASSWORD', 'AdminSecure@2026!'));

        // Super Admin
        $superAdmin = User::updateOrCreate(
            ['phone' => '+94700000001'],
            [
                'name' => 'Super Administrator',
                'email' => 'superadmin@govipola.lk',
                'district' => 'Colombo',
                'city' => 'Colombo',
                'phone_verified_at' => now(),
                'consent_version' => 'v1.0',
                'consent_at' => now(),
                'consent_ip' => '127.0.0.1',
                'password' => $adminPassword,
            ]
        );
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        // Moderator
        $moderator = User::updateOrCreate(
            ['phone' => '+94700000002'],
            [
                'name' => 'Lead Moderator',
                'email' => 'moderator@govipola.lk',
                'district' => 'Matale',
                'city' => 'Dambulla',
                'phone_verified_at' => now(),
                'consent_version' => 'v1.0',
                'consent_at' => now(),
                'consent_ip' => '127.0.0.1',
                'password' => $adminPassword,
            ]
        );
        $moderator->role = User::ROLE_MODERATOR;
        $moderator->save();

        // Finance
        $finance = User::updateOrCreate(
            ['phone' => '+94700000003'],
            [
                'name' => 'Finance Officer',
                'email' => 'finance@govipola.lk',
                'district' => 'Colombo',
                'city' => 'Colombo',
                'phone_verified_at' => now(),
                'consent_version' => 'v1.0',
                'consent_at' => now(),
                'consent_ip' => '127.0.0.1',
                'password' => $adminPassword,
            ]
        );
        $finance->role = User::ROLE_FINANCE;
        $finance->save();

        // 6. Seed 12 Farmers across Dambulla, Matale and Nuwara Eliya (Section 9)
        $farmersSeedData = [
            ['name' => 'Sunil Bandara', 'phone' => '+94771110001', 'nic' => '851234567V', 'district' => 'Matale', 'city' => 'Dambulla', 'shop' => 'Sunil Dambulla Farm', 'slug' => 'sunil-dambulla-farm', 'pts' => 50, 'slots' => 2, 'ver' => true],
            ['name' => 'Kamala Perera', 'phone' => '+94771110002', 'nic' => '199012345678', 'district' => 'Nuwara Eliya', 'city' => 'Nuwara Eliya', 'shop' => 'Kamala Highland Crops', 'slug' => 'kamala-highland-crops', 'pts' => 40, 'slots' => 1, 'ver' => true],
            ['name' => 'Ranjith Silva', 'phone' => '+94771110003', 'nic' => '781234567V', 'district' => 'Matale', 'city' => 'Matale', 'shop' => 'Ranjith Spices', 'slug' => 'ranjith-spices', 'pts' => 30, 'slots' => 1, 'ver' => true],
            ['name' => 'Gamini Jayawardena', 'phone' => '+94771110004', 'nic' => '821234567V', 'district' => 'Matale', 'city' => 'Dambulla', 'shop' => 'Gamini Onion Farm', 'slug' => 'gamini-onion-farm', 'pts' => 20, 'slots' => 0, 'ver' => true],
            ['name' => 'Anura Kumara Wickramasinghe', 'phone' => '+94771110005', 'nic' => '198812345678', 'district' => 'Nuwara Eliya', 'city' => 'Kandapola', 'shop' => 'Highland Leeks & Carrot', 'slug' => 'highland-leeks-carrot', 'pts' => 60, 'slots' => 2, 'ver' => true],
            ['name' => 'Priyantha Senanayake', 'phone' => '+94771110006', 'nic' => '841234567V', 'district' => 'Matale', 'city' => 'Galewela', 'shop' => 'Galewela Green Harvest', 'slug' => 'galewela-green-harvest', 'pts' => 25, 'slots' => 0, 'ver' => false],
            ['name' => 'Chaminda Ekanayake', 'phone' => '+94771110007', 'nic' => '199212345678', 'district' => 'Nuwara Eliya', 'city' => 'Ragala', 'shop' => 'Ragala Fresh Potato', 'slug' => 'ragala-fresh-potato', 'pts' => 35, 'slots' => 1, 'ver' => true],
            ['name' => 'Sarath Gunaratne', 'phone' => '+94771110008', 'nic' => '761234567V', 'district' => 'Matale', 'city' => 'Dambulla', 'shop' => 'Dambulla Agro Center', 'slug' => 'dambulla-agro-center', 'pts' => 45, 'slots' => 1, 'ver' => true],
            ['name' => 'Dayananda Jayakody', 'phone' => '+94771110009', 'nic' => '801234567V', 'district' => 'Nuwara Eliya', 'city' => 'Hanguranketha', 'shop' => 'Jayakody Organic Crops', 'slug' => 'jayakody-organic-crops', 'pts' => 30, 'slots' => 0, 'ver' => false],
            ['name' => 'Nihal Jayasundara', 'phone' => '+94771110010', 'nic' => '198712345678', 'district' => 'Matale', 'city' => 'Naula', 'shop' => 'Naula Chilli House', 'slug' => 'naula-chilli-house', 'pts' => 50, 'slots' => 2, 'ver' => true],
            ['name' => 'Rohana Dharmadasa', 'phone' => '+94771110011', 'nic' => '831234567V', 'district' => 'Nuwara Eliya', 'city' => 'Walapane', 'shop' => 'Walapane Mountain Produce', 'slug' => 'walapane-mountain-produce', 'pts' => 20, 'slots' => 0, 'ver' => true],
            ['name' => 'Manjula Dissanaike', 'phone' => '+94771110012', 'nic' => '199412345678', 'district' => 'Matale', 'city' => 'Dambulla', 'shop' => 'Manjula Vegetable Mart', 'slug' => 'manjula-vegetable-mart', 'pts' => 40, 'slots' => 1, 'ver' => true],
        ];

        $seededFarmers = [];
        foreach ($farmersSeedData as $f) {
            $farmer = User::updateOrCreate(
                ['phone' => $f['phone']],
                [
                    'name' => $f['name'],
                    'nic_encrypted' => $f['nic'],
                    'nic_hash' => User::generateNicHash($f['nic']),
                    'district' => $f['district'],
                    'city' => $f['city'],
                    'shop_name' => $f['shop'],
                    'shop_slug' => $f['slug'],
                    'phone_verified_at' => now(),
                    'consent_version' => 'v1.0',
                    'consent_at' => now(),
                    'consent_ip' => '127.0.0.1',
                    'password' => Hash::make('Farmer@12345'),
                ]
            );
            $farmer->role = User::ROLE_FARMER;
            $farmer->is_verified = $f['ver'];
            $farmer->extra_listing_slots = $f['slots'];
            $farmer->points_balance = $f['pts'];
            $farmer->save();

            if (! PointTransaction::where('user_id', $farmer->id)->where('type', PointTransaction::TYPE_ADMIN_ADJUST)->exists()) {
                PointTransaction::create([
                    'user_id' => $farmer->id,
                    'reference_id' => $farmer->id,
                    'type' => PointTransaction::TYPE_ADMIN_ADJUST,
                    'points_delta' => $f['pts'],
                    'balance_before' => 0,
                    'balance_after' => $f['pts'],
                    'reference_type' => 'seeder',
                    'reason' => 'Seeded farmer demo points for promotional boosts & slots',
                    'ip' => '127.0.0.1',
                    'user_agent' => 'Seeder',
                    'created_at' => now(),
                ]);
            }

            $seededFarmers[] = $farmer;
        }

        // 7. Seed 8 Buyers (Section 9)
        $buyersSeedData = [
            ['name' => 'Nimal Fernando', 'phone' => '+94772220001', 'nic' => '901112223V', 'district' => 'Colombo', 'city' => 'Pettah Wholesale', 'pts' => 30],
            ['name' => 'Tharindu Jayasuriya', 'phone' => '+94772220002', 'nic' => '199511223344', 'district' => 'Gampaha', 'city' => 'Negombo Retail', 'pts' => 25],
            ['name' => 'Samanthi Wickramasinghe', 'phone' => '+94772220003', 'nic' => '875556667V', 'district' => 'Kandy', 'city' => 'Kandy City Market', 'pts' => 20],
            ['name' => 'Ajith Kumara', 'phone' => '+94772220004', 'nic' => '880001112V', 'district' => 'Kurunegala', 'city' => 'Kurunegala Central', 'pts' => 15],
            ['name' => 'Mahinda Rajapaksa Wholesale', 'phone' => '+94772220005', 'nic' => '198511223399', 'district' => 'Colombo', 'city' => 'Meegoda Centre', 'pts' => 50],
            ['name' => 'Chathura Pathirana', 'phone' => '+94772220006', 'nic' => '921112224V', 'district' => 'Kalutara', 'city' => 'Panadura Supermarket', 'pts' => 20],
            ['name' => 'Ruwan Gunasekara', 'phone' => '+94772220007', 'nic' => '199311223355', 'district' => 'Galle', 'city' => 'Galle Fort Grocers', 'pts' => 25],
            ['name' => 'Dinesh Weerakkody', 'phone' => '+94772220008', 'nic' => '891112225V', 'district' => 'Gampaha', 'city' => 'Kiribathgoda Fresh', 'pts' => 35],
        ];

        $seededBuyers = [];
        foreach ($buyersSeedData as $b) {
            $buyer = User::updateOrCreate(
                ['phone' => $b['phone']],
                [
                    'name' => $b['name'],
                    'nic_encrypted' => $b['nic'],
                    'nic_hash' => User::generateNicHash($b['nic']),
                    'district' => $b['district'],
                    'city' => $b['city'],
                    'phone_verified_at' => now(),
                    'consent_version' => 'v1.0',
                    'consent_at' => now(),
                    'consent_ip' => '127.0.0.1',
                    'password' => Hash::make('Buyer@12345'),
                ]
            );
            $buyer->role = User::ROLE_BUYER;
            $buyer->points_balance = $b['pts'];
            $buyer->save();

            if (! PointTransaction::where('user_id', $buyer->id)->where('type', PointTransaction::TYPE_FREE_TRIAL)->exists()) {
                PointTransaction::create([
                    'user_id' => $buyer->id,
                    'reference_id' => $buyer->id,
                    'type' => PointTransaction::TYPE_FREE_TRIAL,
                    'points_delta' => $b['pts'],
                    'balance_before' => 0,
                    'balance_after' => $b['pts'],
                    'reference_type' => 'seeder',
                    'reason' => 'Welcome trial points for bidding activity',
                    'ip' => '127.0.0.1',
                    'user_agent' => 'Seeder',
                    'created_at' => now(),
                ]);
            }

            $seededBuyers[] = $buyer;
        }

        // 8. Seed 25 Realistic Listings with mixed modes, boosts, featured, and urgent (Section 9)
        $cropsList = ['Tomato', 'Carrot', 'Beans', 'Cabbage', 'Leeks', 'Potato', 'Big Onion', 'Green Chilli'];
        $cropsSi = [
            'Tomato' => 'තක්කාලි',
            'Carrot' => 'කැරට්',
            'Beans' => 'බෝංචි',
            'Cabbage' => 'ගෝවා',
            'Leeks' => 'ලීක්ස්',
            'Potato' => 'අල',
            'Big Onion' => 'ලොකු ළූණු',
            'Green Chilli' => 'අමු මිරිස්',
        ];

        $listingsConfig = [
            ['crop' => 'Big Onion', 'qty' => 3000, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 24, 'feat' => true, 'urg' => false],
            ['crop' => 'Tomato', 'qty' => 1500, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 6, 'feat' => true, 'urg' => false],
            ['crop' => 'Carrot', 'qty' => 2000, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 48, 'feat' => false, 'urg' => true],
            ['crop' => 'Potato', 'qty' => 2500, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 0, 'feat' => true, 'urg' => false],
            ['crop' => 'Beans', 'qty' => 800, 'mode' => 'partial_allowed', 'grade' => 'B', 'boost' => 6, 'feat' => false, 'urg' => true],
            ['crop' => 'Cabbage', 'qty' => 1800, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Leeks', 'qty' => 1200, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 24, 'feat' => true, 'urg' => false],
            ['crop' => 'Green Chilli', 'qty' => 500, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => true],
            ['crop' => 'Tomato', 'qty' => 2200, 'mode' => 'full_only', 'grade' => 'B', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Carrot', 'qty' => 1600, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 6, 'feat' => false, 'urg' => false],
            ['crop' => 'Potato', 'qty' => 3500, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 24, 'feat' => true, 'urg' => false],
            ['crop' => 'Big Onion', 'qty' => 4000, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Beans', 'qty' => 950, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 0, 'feat' => true, 'urg' => false],
            ['crop' => 'Cabbage', 'qty' => 2400, 'mode' => 'partial_allowed', 'grade' => 'B', 'boost' => 6, 'feat' => false, 'urg' => false],
            ['crop' => 'Leeks', 'qty' => 1400, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => true],
            ['crop' => 'Green Chilli', 'qty' => 700, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 24, 'feat' => true, 'urg' => false],
            ['crop' => 'Tomato', 'qty' => 1800, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Carrot', 'qty' => 2100, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 0, 'feat' => true, 'urg' => false],
            ['crop' => 'Potato', 'qty' => 1900, 'mode' => 'partial_allowed', 'grade' => 'B', 'boost' => 6, 'feat' => false, 'urg' => false],
            ['crop' => 'Big Onion', 'qty' => 2800, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 48, 'feat' => true, 'urg' => true],
            ['crop' => 'Beans', 'qty' => 600, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Cabbage', 'qty' => 1500, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Leeks', 'qty' => 1100, 'mode' => 'partial_allowed', 'grade' => 'B', 'boost' => 0, 'feat' => false, 'urg' => false],
            ['crop' => 'Green Chilli', 'qty' => 450, 'mode' => 'full_only', 'grade' => 'A', 'boost' => 6, 'feat' => false, 'urg' => true],
            ['crop' => 'Tomato', 'qty' => 3000, 'mode' => 'partial_allowed', 'grade' => 'A', 'boost' => 24, 'feat' => true, 'urg' => false],
        ];

        $seededListings = [];
        foreach ($listingsConfig as $i => $cfg) {
            $farmer = $seededFarmers[$i % count($seededFarmers)];
            $cropNameSi = $cropsSi[$cfg['crop']];

            $boostUntil = $cfg['boost'] > 0 ? Carbon::now()->addHours($cfg['boost']) : null;
            $featuredUntil = $cfg['feat'] ? Carbon::now()->addDays(7) : null;
            $urgentUntil = $cfg['urg'] ? Carbon::now()->addHours(48) : null;
            $endsAt = Carbon::now()->addDays(3 + ($i % 4));

            $minOrder = $cfg['mode'] === 'full_only' ? $cfg['qty'] : min(500, (int) ($cfg['qty'] / 3));

            $listing = Listing::create([
                'farmer_id' => $farmer->id,
                'crop_name' => $cropNameSi,
                'district' => $farmer->district,
                'city' => $farmer->city,
                'selling_mode' => $cfg['mode'],
                'total_quantity_kg' => $cfg['qty'],
                'available_quantity_kg' => $cfg['qty'],
                'min_order_kg' => $minOrder,
                'quality_grade' => $cfg['grade'],
                'description' => "නැවුම් උසස් තත්ත්වයේ {$cropNameSi} අස්වැන්න. දඹුල්ල සහ කොළඹ වෙළඳපල ප්‍රවාහනය සඳහා කදිමයි.",
                'ends_at' => $endsAt,
                'boost_ends_at' => $boostUntil,
                'featured_until' => $featuredUntil,
                'urgent_until' => $urgentUntil,
                'is_featured' => $cfg['feat'],
                'status' => 'open',
                'bids_count' => 0,
            ]);

            $cropPhotoMap = [
                'Tomato' => 'images/crops/tomato.webp',
                'Carrot' => 'images/crops/carrot.webp',
                'Beans' => 'images/crops/harvest-default.webp',
                'Cabbage' => 'images/crops/cabbage.webp',
                'Leeks' => 'images/crops/cabbage.webp',
                'Potato' => 'images/crops/harvest-default.webp',
                'Big Onion' => 'images/crops/onion.webp',
                'Green Chilli' => 'images/crops/chilli.webp',
            ];

            \App\Models\ListingImage::create([
                'listing_id' => $listing->id,
                'path' => $cropPhotoMap[$cfg['crop']] ?? 'images/crops/harvest-default.webp',
                'sort' => 0,
            ]);

            $seededListings[] = $listing;
        }

        // 9. Seed Semi-Blind Bids on Selected Listings (Section 9)
        $bidCounter = 1;
        foreach (array_slice($seededListings, 0, 15) as $idx => $listing) {
            $numBids = 2 + ($idx % 4);
            $basePrice = 120 + (($idx % 10) * 15);

            for ($k = 0; $k < $numBids; $k++) {
                $buyer = $seededBuyers[$k % count($seededBuyers)];
                $bidPrice = $basePrice + ($k * 5);
                $bidQty = $listing->isFullOnly() ? $listing->total_quantity_kg : min($listing->total_quantity_kg, 500 + ($k * 200));

                $bid = Bid::create([
                    'listing_id' => $listing->id,
                    'buyer_id' => $buyer->id,
                    'bid_amount_per_kg' => $bidPrice,
                    'requested_quantity_kg' => $bidQty,
                    'status' => Bid::STATUS_ACTIVE,
                    'idempotency_key' => 'seed_bid_' . $bidCounter++,
                ]);

                $listing->increment('bids_count');
            }
        }

        // 10. Seed Completed Listing with Won Bid & Reviews (Section 9 & 13)
        $completedListing = Listing::create([
            'farmer_id' => $seededFarmers[0]->id,
            'crop_name' => 'කැරට්',
            'district' => 'Nuwara Eliya',
            'city' => 'Nuwara Eliya',
            'selling_mode' => 'full_only',
            'total_quantity_kg' => 1500,
            'available_quantity_kg' => 0,
            'min_order_kg' => 1500,
            'quality_grade' => 'A',
            'status' => 'completed',
            'bids_count' => 3,
        ]);

        $wonBid = Bid::create([
            'listing_id' => $completedListing->id,
            'buyer_id' => $seededBuyers[0]->id,
            'bid_amount_per_kg' => 260.00,
            'requested_quantity_kg' => 1500,
            'status' => Bid::STATUS_WON,
            'idempotency_key' => 'seed_won_bid_101',
        ]);

        Rating::updateOrCreate(
            ['bid_id' => $wonBid->id],
            [
                'rater_id' => $seededBuyers[0]->id,
                'ratee_id' => $seededFarmers[0]->id,
                'score' => 5,
                'comment' => 'ඉතාම නැවුම් උසස් ප්‍රමිතියේ නුවරඑළිය කැරට් අස්වැන්නක්. නියමිත වේලාවට ප්‍රවාහනය කළා. විශ්වාසනීය ගොවි මහතෙක්!',
                'is_approved' => true,
            ]
        );

        // 11. Seed Saved Alerts for Buyers
        SavedAlert::firstOrCreate([
            'user_id' => $seededBuyers[0]->id,
            'crop_name' => 'ලොකු ළූණු',
            'district' => 'Matale',
        ]);
        SavedAlert::firstOrCreate([
            'user_id' => $seededBuyers[1]->id,
            'crop_name' => 'කැරට්',
            'district' => null, // All Sri Lanka
        ]);

        // 12. Seed Benchmark Market Prices for Major Economic Centers (Section 9 & 3.13)
        $marketPricesSeed = [
            ['crop' => 'තක්කාලි', 'location' => 'Dambulla', 'min' => 140.00, 'max' => 165.00],
            ['crop' => 'කැරට්', 'location' => 'Dambulla', 'min' => 240.00, 'max' => 275.00],
            ['crop' => 'ලොකු ළූණු', 'location' => 'Dambulla', 'min' => 380.00, 'max' => 415.00],
            ['crop' => 'බෝංචි', 'location' => 'Meegoda', 'min' => 220.00, 'max' => 250.00],
            ['crop' => 'ගෝවා', 'location' => 'Meegoda', 'min' => 110.00, 'max' => 135.00],
            ['crop' => 'අල', 'location' => 'Pettah', 'min' => 290.00, 'max' => 320.00],
            ['crop' => 'ලීක්ස්', 'location' => 'Keppetipola', 'min' => 180.00, 'max' => 210.00],
            ['crop' => 'අමු මිරිස්', 'location' => 'Dambulla', 'min' => 450.00, 'max' => 520.00],
        ];

        foreach ($marketPricesSeed as $mp) {
            MarketPrice::updateOrCreate(
                [
                    'crop_name' => $mp['crop'],
                    'market_location' => $mp['location'],
                    'price_date' => now()->toDateString(),
                ],
                [
                    'wholesale_price_min' => $mp['min'],
                    'wholesale_price_max' => $mp['max'],
                ]
            );
        }

        // 13. Seed Example Banned Identifiers (Section 9)
        BannedIdentifier::addBan('phone', '+94779999999', 'Multiple fake bid reports confirmed by moderator');
        BannedIdentifier::addBan('ip', '192.0.2.1', 'Automated bot crawler banned');

        // 14. Seed Multi-Category Brand Settings & Categories
        $this->call(BrandAndCategorySeeder::class);

        // 15. Seed Full Sri Lanka Produce (Dambulla DEC) & Vehicle Catalog + Other options
        $this->call(SriLankaCatalogSeeder::class);

        // 16. Seed Sample Farm & Commercial Vehicles with real photography
        $this->call(VehicleSeeder::class);
    }
}
