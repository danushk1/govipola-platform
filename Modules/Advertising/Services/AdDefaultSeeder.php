<?php

namespace Modules\Advertising\Services;

use Modules\Advertising\Models\AdPolicy;
use Modules\Advertising\Models\AdPriceRule;
use Modules\Advertising\Models\AdSlot;

class AdDefaultSeeder
{
    public function seedDefaults(): void
    {
        AdPolicy::firstOrCreate(
            ['slug' => 'default'],
            [
                'version' => 'v1.0',
                'title_si' => 'ගොවිපොළ ප්‍රචාරණ ප්‍රතිපත්තිය',
                'title_en' => 'Govipola Advertising Policy & Terms',
                'title_ta' => 'கோவிபொல விளம்பரக் கொள்கை',
                'terms_body_si' => 'සියලුම දැන්වීම් ශ්‍රී ලංකාවේ කෘෂිකාර්මික හා නීතිමය රෙගුලාසිවලට අනුකූල විය යුතුය. ව්‍යාජ තොරතුරු හෝ තහනම් නිෂ්පාදන පළකිරීම තහනම් වේ.',
                'terms_body_en' => 'All advertisements must comply with Sri Lankan agricultural regulations and consumer laws. Misleading claims, unverified pesticides, and prohibited categories are strictly disallowed.',
                'terms_body_ta' => 'அனைத்து விளம்பரங்களும் இலங்கை விவசாய விதிமுறைகளுக்கு உட்பட்டிருக்க வேண்டும்.',
                'prohibited_categories' => ['gambling', 'alcohol', 'tobacco', 'adult', 'crypto_scam', 'weapons'],
                'category_required_fields' => [
                    'fertiliser' => ['label' => 'Pesticide / Agro-Input Registration No.', 'required' => true],
                    'seed' => ['label' => 'DOA Seed Certification / Batch No.', 'required' => false],
                ],
                'domain_blocklist' => ['bit.ly', 'tinyurl.com', 't.me'],
                'max_active_ads_per_advertiser' => 5,
                'default_frequency_cap_per_session' => 3,
                'ad_label_si' => 'දැන්වීම',
                'ad_label_en' => 'Ad',
                'ad_label_ta' => 'விளம்பரம்',
                'is_active' => true,
            ]
        );

        $slots = [
            [
                'key' => 'home_top_banner',
                'label_si' => 'මුල් පිටුව ඉහළ බැනරය',
                'label_en' => 'Homepage Top Banner',
                'label_ta' => 'முகப்பு மேல் பதாகை',
                'format' => 'top_banner',
                'width' => 970,
                'height' => 140,
                'max_concurrent_ads' => 5,
                'price_day_rs' => 1000,
                'price_week_rs' => 6000,
                'price_month_rs' => 20000,
                'page_types' => ['home_feed'],
                'device' => 'both',
            ],
            [
                'key' => 'home_native_feed',
                'label_si' => 'අස්වනු ලැයිස්තුව අතර දැන්වීම',
                'label_en' => 'Marketplace In-Feed Native Ad',
                'label_ta' => 'சந்தை ஊட்ட விளம்பரம்',
                'format' => 'native_feed_card',
                'width' => 400,
                'height' => 300,
                'max_concurrent_ads' => 5,
                'price_day_rs' => 800,
                'price_week_rs' => 4800,
                'price_month_rs' => 16000,
                'page_types' => ['home_feed'],
                'device' => 'both',
                'feed_interval_n' => 6,
            ],
            [
                'key' => 'listing_sidebar_card',
                'label_si' => 'දැන්වීම් පැති කාඩ්පත',
                'label_en' => 'Listing Sidebar Card',
                'label_ta' => 'பக்கவாட்டு விளம்பர அட்டை',
                'format' => 'side_card',
                'width' => 320,
                'height' => 260,
                'max_concurrent_ads' => 4,
                'price_day_rs' => 600,
                'price_week_rs' => 3500,
                'price_month_rs' => 12000,
                'page_types' => ['listing_sidebar', 'home_feed'],
                'device' => 'both',
            ],
            [
                'key' => 'crop_top_banner',
                'label_si' => 'භෝග පිටුව බැනරය',
                'label_en' => 'Crop Page Banner',
                'label_ta' => 'பயிர் பக்க பதாகை',
                'format' => 'top_banner',
                'width' => 970,
                'height' => 140,
                'max_concurrent_ads' => 4,
                'price_day_rs' => 700,
                'price_week_rs' => 4200,
                'price_month_rs' => 14000,
                'page_types' => ['crop_page'],
                'device' => 'both',
            ],
            [
                'key' => 'shop_top_banner',
                'label_si' => 'ගොවි සාප්පු බැනරය',
                'label_en' => 'Farmer Shop Page Banner',
                'label_ta' => 'விவசாயி கடை பதாகை',
                'format' => 'top_banner',
                'width' => 970,
                'height' => 140,
                'max_concurrent_ads' => 3,
                'price_day_rs' => 500,
                'price_week_rs' => 3000,
                'price_month_rs' => 10000,
                'page_types' => ['shop_page'],
                'device' => 'both',
            ],
            [
                'key' => 'sticky_bottom_bar',
                'label_si' => 'පහළ ස්ථාවර තීරුව',
                'label_en' => 'Sticky Bottom Banner',
                'label_ta' => 'கீழ் நிலையான பதாகை',
                'format' => 'sticky_bottom_bar',
                'width' => 728,
                'height' => 72,
                'max_concurrent_ads' => 3,
                'price_day_rs' => 900,
                'price_week_rs' => 5400,
                'price_month_rs' => 18000,
                'page_types' => ['home_feed', 'crop_page'],
                'device' => 'both',
            ],
            [
                'key' => 'corner_popup',
                'label_si' => 'කොනේ දිස්වන කුඩා දැන්වීම',
                'label_en' => 'Corner Popup Card',
                'label_ta' => 'மூலை பாப்அப் விளம்பரம்',
                'format' => 'corner_popup',
                'width' => 300,
                'height' => 180,
                'max_concurrent_ads' => 2,
                'price_day_rs' => 1200,
                'price_week_rs' => 7000,
                'price_month_rs' => 24000,
                'page_types' => ['home_feed', 'crop_page'],
                'device' => 'both',
            ],
            [
                'key' => 'digest_sponsor_line',
                'label_si' => 'අනුග්‍රාහක පේළිය',
                'label_en' => 'Digest Sponsor Line',
                'label_ta' => 'விளம்பரதாரர் வரி',
                'format' => 'sponsor_line',
                'width' => 600,
                'height' => 48,
                'max_concurrent_ads' => 3,
                'price_day_rs' => 400,
                'price_week_rs' => 2400,
                'price_month_rs' => 8000,
                'page_types' => ['digest_sponsor', 'home_feed'],
                'device' => 'both',
            ],
        ];

        foreach ($slots as $slot) {
            AdSlot::firstOrCreate(['key' => $slot['key']], $slot);
        }

        AdPriceRule::firstOrCreate(
            ['name' => 'Weekly Bundle Discount (7+ Days)'],
            [
                'rule_type' => 'duration_discount',
                'min_days' => 7,
                'discount_pct' => 10.00,
                'multiplier' => 1.000,
                'is_active' => true,
            ]
        );

        AdPriceRule::firstOrCreate(
            ['name' => 'Monthly Bundle Discount (30+ Days)'],
            [
                'rule_type' => 'duration_discount',
                'min_days' => 30,
                'discount_pct' => 20.00,
                'multiplier' => 1.000,
                'is_active' => true,
            ]
        );
    }
}
