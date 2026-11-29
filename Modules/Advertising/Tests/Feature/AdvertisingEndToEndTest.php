<?php

namespace Modules\Advertising\Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Payments\PayHereGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Modules\Advertising\Models\AdAdvertiser;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Models\AdClickDaily;
use Modules\Advertising\Models\AdImpressionDaily;
use Modules\Advertising\Models\AdInvoice;
use Modules\Advertising\Models\AdPayment;
use Modules\Advertising\Models\AdPriceRule;
use Modules\Advertising\Models\AdSlot;
use Modules\Advertising\Providers\AdvertisingServiceProvider;
use Modules\Advertising\Services\AdAccessService;
use Modules\Advertising\Services\AdDefaultSeeder;
use Modules\Advertising\Services\AdInvoicePdfService;
use Modules\Advertising\Services\AdModerationService;
use Modules\Advertising\Services\AdPaymentService;
use Modules\Advertising\Services\AdPricingService;
use Modules\Advertising\Services\AdServer;
use Modules\Advertising\Services\AdSettingsService;
use Modules\Advertising\Services\AdTrackingService;
use Tests\TestCase;

class AdvertisingEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'modules.advertising.enabled' => true,
            'advertising.kill_switch' => false,
        ]);

        // Boot module services, gates, views, translations, and routes dynamically for enabled module tests
        $provider = new AdvertisingServiceProvider($this->app);
        $provider->boot();
        $this->app['router']->getRoutes()->refreshNameLookups();

        app(AdDefaultSeeder::class)->seedDefaults();
    }

    protected function makeFakePng(string $name = 'banner.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 728, 90);
    }

    protected function makeStaffUser(string $role, string $phone): User
    {
        $user = User::create([
            'name' => ucfirst($role) . ' Staff',
            'phone' => $phone,
            'district' => 'Colombo',
            'city' => 'Colombo',
            'password' => 'Password123!',
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_admin_settings_and_slots_and_pricing_quote_with_discounts_and_vat(): void
    {
        $admin = $this->makeStaffUser(User::ROLE_SUPER_ADMIN, '+94779000001');
        $settings = app(AdSettingsService::class);

        $settings->set('vat_enabled', 1, $admin);
        $settings->set('vat_rate_pct', 10, $admin);

        $this->assertTrue($settings->bool('vat_enabled'));
        $this->assertSame(10.0, $settings->float('vat_rate_pct'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'ads.setting_updated', 'actor_id' => $admin->id]);

        $advertiser = AdAdvertiser::create([
            'business_name' => 'Lanka Seeds Pvt Ltd',
            'contact_name' => 'Nimal Perera',
            'contact_phone' => '0771112233',
            'status' => 'active',
        ]);

        $slots = AdSlot::whereIn('key', ['home_top_banner', 'listing_sidebar_card'])->get();
        $pricing = app(AdPricingService::class);

        // 7 days across 2 slots triggers 1-week rate + targeting multiplier + 10% VAT
        $quote = $pricing->calculateQuote(
            advertiser: $advertiser,
            slots: $slots,
            startsAt: now(),
            endsAt: now()->addDays(7),
            targeting: ['districts' => ['Kandy']]
        );

        $this->assertGreaterThan(0, $quote['subtotal_rs']);
        $this->assertGreaterThanOrEqual(0, $quote['discount_rs']);
        $this->assertGreaterThan(0, $quote['vat_rs']);
        $this->assertSame(
            round($quote['subtotal_rs'] - $quote['discount_rs'] + $quote['vat_rs'], 2),
            $quote['total_rs']
        );

        // Advertiser custom flat price override & free trial test
        $advertiser->update(['custom_price_override_rs' => 500.00, 'free_trial_days' => 7]);
        $start = now();
        $end = $start->copy()->addDays(7);
        $overrideQuote = $pricing->calculateQuote(
            advertiser: $advertiser->fresh(),
            slots: $slots->take(1),
            startsAt: $start,
            endsAt: $end
        );
        $this->assertSame(0.0, $overrideQuote['total_rs']);
    }

    public function test_security_rejects_contact_leaks_and_unsafe_urls(): void
    {
        $advertiser = AdAdvertiser::create([
            'business_name' => 'Agro Guard',
            'contact_name' => 'Kasun',
            'contact_phone' => '0772223344',
            'status' => 'active',
        ]);
        $slot = AdSlot::where('key', 'home_top_banner')->firstOrFail();
        $moderation = app(AdModerationService::class);

        // Contact leak in link CTA body must fail via ContentGuard
        try {
            $moderation->createCampaign($advertiser, collect([$slot]), [
                'category' => 'equipment',
                'starts_at' => now(),
                'ends_at' => now()->addDays(3),
                'title_en' => 'Organic Compost Sale',
                'body_en' => 'Call me directly at 0779998877 for secret deals',
                'cta_type' => 'link',
                'target_url' => 'https://example.lk/compost',
                'policy_accepted' => true,
            ], $this->makeFakePng());
            $this->fail('Expected contact detail leak to be rejected.');
        } catch (\InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // javascript: or localhost SSRF URL must fail
        foreach (['javascript:alert(1)', 'https://127.0.0.1/admin', 'http://localhost/test'] as $badUrl) {
            try {
                $moderation->createCampaign($advertiser, collect([$slot]), [
                    'category' => 'seed',
                    'starts_at' => now(),
                    'ends_at' => now()->addDays(3),
                    'title_en' => 'Hybrid Carrot Seeds',
                    'body_en' => 'Certified seeds',
                    'cta_type' => 'link',
                    'target_url' => $badUrl,
                    'policy_accepted' => true,
                ], $this->makeFakePng());
                $this->fail("Expected {$badUrl} to be rejected.");
            } catch (\InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_full_campaign_payment_moderation_ad_serving_tracking_and_reports(): void
    {
        $finance = $this->makeStaffUser(User::ROLE_FINANCE, '+94779000002');
        $moderator = $this->makeStaffUser(User::ROLE_MODERATOR, '+94779000003');

        $advertiser = AdAdvertiser::create([
            'business_name' => 'Ceylon Tractor Co',
            'contact_name' => 'Ruwan Silva',
            'contact_phone' => '0773334455',
            'status' => 'active',
        ]);

        $slot = AdSlot::where('key', 'home_top_banner')->firstOrFail();
        $moderation = app(AdModerationService::class);
        $paymentService = app(AdPaymentService::class);

        // 1. Advertiser creates campaign -> invoice created -> PDF renders valid %PDF-1.4 bytes
        $created = $moderation->createCampaign($advertiser, collect([$slot]), [
            'category' => 'equipment',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(10),
            'title_en' => 'Kubota Mini Tiller Promo',
            'title_si' => 'කුබෝටා අත් ට්‍රැක්ටර් දීමනාව',
            'body_en' => 'Islandwide warranty & service support',
            'cta_type' => 'link',
            'cta_label_en' => 'View Offer',
            'target_url' => 'https://ceylontractor.lk/offers',
            'districts' => ['Kurunegala'],
            'policy_accepted' => true,
        ], $this->makeFakePng());

        /** @var AdCampaign $campaign */
        $campaign = $created['campaign'];
        /** @var AdInvoice $invoice */
        $invoice = $created['invoice'];

        $pdfBytes = app(AdInvoicePdfService::class)->renderPdfBytes($invoice);
        $this->assertStringStartsWith('%PDF-1.4', $pdfBytes);

        // 2. Upload Bank Transfer slip & approve by Finance
        $slip = UploadedFile::fake()->createWithContent('slip.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");
        $payment = $paymentService->submitBankSlip($invoice, $advertiser, $slip, 'idem-slip-1');
        $this->assertSame(AdPayment::STATUS_PAYMENT_REVIEW, $payment->status);

        // Paid campaign still waits for Moderator approval before serving
        $paymentService->approveBankSlip($payment, $finance);
        $this->assertSame(AdInvoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(AdCampaign::STATUS_PENDING_REVIEW, $campaign->fresh()->status);

        // 3. Rejection + resubmission flow
        $moderation->rejectCampaign($campaign->fresh(), $moderator, 'Please clarify warranty terms');
        $this->assertSame(AdCampaign::MOD_REJECTED, $campaign->fresh()->moderation_status);

        $moderation->resubmitRejectedCampaign($campaign->fresh(), [
            'title_en' => 'Kubota Mini Tiller 2-Year Warranty',
            'body_en' => 'Authorized service centers islandwide',
            'cta_type' => 'link',
            'target_url' => 'https://ceylontractor.lk/offers',
        ]);
        $this->assertSame(AdCampaign::MOD_PENDING, $campaign->fresh()->moderation_status);

        // 4. Moderator approves -> becomes ACTIVE immediately (already paid)
        $moderation->approveCampaign($campaign->fresh(), $moderator);
        $campaign = $campaign->fresh();
        $this->assertSame(AdCampaign::STATUS_ACTIVE, $campaign->status);
        $this->assertSame(AdCampaign::MOD_APPROVED, $campaign->moderation_status);

        // 5. AdServer serves targeting-matched campaign & skips non-matching district
        /** @var AdServer $adServer */
        $adServer = app(AdServer::class);
        $adServer->flushSlotCaches();

        $reqMismatch = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0']);
        $this->assertNull($adServer->resolveForSlot('home_top_banner', 'home_feed', $reqMismatch, ['district' => 'Jaffna']));

        $reqMatch = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0']);
        $served = $adServer->resolveForSlot('home_top_banner', 'home_feed', $reqMatch, ['district' => 'Kurunegala']);
        $this->assertNotNull($served);
        $this->assertSame($campaign->id, $served['campaign_id']);
        $this->assertSame('Kubota Mini Tiller 2-Year Warranty', $served['title']);

        // Frequency cap: simulate reached cap -> excluded
        $freqCookie = json_encode(['c_' . $campaign->id => 10]);
        $reqCapped = Request::create('/', 'GET', [], ['govipola_ad_freq' => $freqCookie], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0']);
        $this->assertNull($adServer->resolveForSlot('home_top_banner', 'home_feed', $reqCapped, ['district' => 'Kurunegala']));

        // 6. Impression deduplication & signed click redirect + daily aggregates
        $tracker = app(AdTrackingService::class);
        $trackReq = Request::create('/', 'POST', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 TestBrowser', 'REMOTE_ADDR' => '10.0.0.5']);
        $tracker->recordImpression($campaign->id, $slot->id, $served['creative_id'], $trackReq, 'Kurunegala', 'desktop');
        $tracker->recordImpression($campaign->id, $slot->id, $served['creative_id'], $trackReq, 'Kurunegala', 'desktop'); // deduplicated within same hour/session
        $this->assertSame(1, (int) AdImpressionDaily::where('campaign_id', $campaign->id)->sum('impressions_count'));

        $clickRes = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 RealBrowser'])->get($served['click_url']);
        $clickRes->assertStatus(302);
        $clickRes->assertRedirect('https://ceylontractor.lk/offers');
        $this->assertSame(1, (int) AdClickDaily::where('campaign_id', $campaign->id)->sum('clicks_count'));

        // Bot UA must be ignored
        $botReq = Request::create('/', 'POST', [], [], [], ['HTTP_USER_AGENT' => 'Googlebot/2.1']);
        $this->assertFalse($tracker->recordImpression($campaign->id, $slot->id, $served['creative_id'], $botReq));

        // Aggregated report check
        $report = $tracker->getCampaignReport($campaign);
        $this->assertSame(1, $report['total_impressions']);
        $this->assertSame(1, $report['total_clicks']);
        $this->assertSame(100.0, $report['ctr_pct']);
    }

    public function test_payhere_webhook_signature_and_idempotency_and_refund(): void
    {
        $finance = $this->makeStaffUser(User::ROLE_FINANCE, '+94779000004');
        $advertiser = AdAdvertiser::create([
            'business_name' => 'AgriTech PayHere',
            'contact_name' => 'Saman',
            'contact_phone' => '0774445566',
            'status' => 'active',
        ]);
        $slot = AdSlot::where('key', 'home_top_banner')->firstOrFail();

        $created = app(AdModerationService::class)->createCampaign($advertiser, collect([$slot]), [
            'category' => 'services',
            'starts_at' => now(),
            'ends_at' => now()->addDays(5),
            'title_en' => 'Soil Testing Service',
            'body_en' => 'Fast lab reports',
            'cta_type' => 'link',
            'target_url' => 'https://example.lk/soil',
            'policy_accepted' => true,
        ], $this->makeFakePng());

        $invoice = $created['invoice'];
        $paymentService = app(AdPaymentService::class);
        $init = $paymentService->initiatePayHere($invoice, $advertiser, 'ph-idem-1');
        $payment = $init['payment'];

        /** @var PayHereGateway $gateway */
        $gateway = app(PayHereGateway::class);
        $merchantId = $gateway->getMerchantId();
        $secret = $gateway->getMerchantSecret();
        $amount = number_format((float) $payment->amount_rs, 2, '.', '');

        // Bad signature rejected
        $badSigRes = $this->post('/ads/payments/payhere/notify', [
            'merchant_id' => $merchantId,
            'order_id' => $payment->id,
            'payhere_amount' => $amount,
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'md5sig' => 'INVALID',
        ]);
        $badSigRes->assertStatus(400);

        // Valid signature succeeds & replay is idempotent
        $validSig = strtoupper(md5($merchantId . $payment->id . $amount . 'LKR' . '2' . strtoupper(md5($secret))));
        $goodPayload = [
            'merchant_id' => $merchantId,
            'order_id' => $payment->id,
            'payhere_amount' => $amount,
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'payment_id' => 'PH_TXN_9001',
            'md5sig' => $validSig,
        ];

        $this->post('/ads/payments/payhere/notify', $goodPayload)->assertStatus(200);
        $this->assertSame(AdInvoice::STATUS_PAID, $invoice->fresh()->status);

        // Replay must stay idempotent
        $this->post('/ads/payments/payhere/notify', $goodPayload)->assertStatus(200);
        $this->assertSame(1, AdPayment::where('invoice_id', $invoice->id)->where('status', AdPayment::STATUS_PAID)->count());

        // Refund marks invoice/payment refunded and pauses campaign
        $paymentService->refundPayment($payment->fresh(), $finance, 'Duplicate charge requested by customer');
        $this->assertSame(AdInvoice::STATUS_REFUNDED, $invoice->fresh()->status);
        $this->assertSame(AdCampaign::STATUS_PAUSED, $created['campaign']->fresh()->status);
    }

    public function test_idor_protection_prevents_accessing_other_advertisers_invoices(): void
    {
        $advA = AdAdvertiser::create(['business_name' => 'A', 'contact_name' => 'A', 'contact_phone' => '0775551111', 'status' => 'active'])->fresh();
        $advB = AdAdvertiser::create(['business_name' => 'B', 'contact_name' => 'B', 'contact_phone' => '0775552222', 'status' => 'active'])->fresh();
        $slot = AdSlot::where('key', 'home_top_banner')->firstOrFail();

        $created = app(AdModerationService::class)->createCampaign($advA, collect([$slot]), [
            'category' => 'seed',
            'starts_at' => now(),
            'ends_at' => now()->addDays(2),
            'title_en' => 'Adv A Seeds',
            'cta_type' => 'link',
            'target_url' => 'https://example.lk/a',
            'policy_accepted' => true,
        ], $this->makeFakePng());

        $this->actingAs($advB, 'advertiser')
            ->get(route('ads.invoices.show', $created['invoice']))
            ->assertStatus(403);
    }

    public function test_advertiser_portal_pages_and_invoice_pdf_render_cleanly(): void
    {
        $this->get(route('ads.auth'))->assertStatus(200);

        $adv = AdAdvertiser::create([
            'business_name' => 'Portal Tester Agri',
            'contact_name' => 'Kumara',
            'contact_phone' => '0778889900',
            'status' => 'active',
        ])->fresh();
        $slot = AdSlot::where('key', 'home_top_banner')->firstOrFail();

        $created = app(AdModerationService::class)->createCampaign($adv, collect([$slot]), [
            'category' => 'seed',
            'starts_at' => now(),
            'ends_at' => now()->addDays(4),
            'title_en' => 'Batalagoda Rice Seeds',
            'body_en' => 'High yield certified paddy',
            'cta_type' => 'link',
            'target_url' => 'https://example.lk/paddy',
            'policy_accepted' => true,
        ], $this->makeFakePng());

        $this->actingAs($adv, 'advertiser')->get(route('ads.dashboard'))->assertStatus(200)->assertSee('Portal Tester Agri');
        $this->actingAs($adv, 'advertiser')->get(route('ads.campaigns.create'))->assertStatus(200)->assertSee('Live Ad Preview');
        $this->actingAs($adv, 'advertiser')->get(route('ads.invoices.show', $created['invoice']))->assertStatus(200)->assertSee($created['invoice']->invoice_number);
        $this->actingAs($adv, 'advertiser')->get(route('ads.invoices.pdf', $created['invoice']))->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($adv, 'advertiser')->get(route('ads.campaigns.report', $created['campaign']))->assertStatus(200)->assertSee('Batalagoda Rice Seeds');
    }

    public function test_admin_dashboard_widget_and_env_switch_work_for_super_admin_only(): void
    {
        $admin = $this->makeStaffUser(User::ROLE_SUPER_ADMIN, '+94779000010');
        $mod = $this->makeStaffUser(User::ROLE_MODERATOR, '+94779000011');

        $this->actingAs($mod);
        $this->assertFalse(\App\Filament\Widgets\ModuleSwitchesWidget::canView());

        $this->actingAs($admin);
        $this->assertTrue(\App\Filament\Widgets\ModuleSwitchesWidget::canView());

        $tempEnv = tempnam(sys_get_temp_dir(), 'gv_env_');
        file_put_contents($tempEnv, "APP_NAME=Govipola\nMODULE_ADVERTISING_ENABLED=false\n");

        \App\Filament\Widgets\ModuleSwitchesWidget::writeEnvFlag('MODULE_ADVERTISING_ENABLED', 'true', $tempEnv);
        $this->assertStringContainsString('MODULE_ADVERTISING_ENABLED=true', file_get_contents($tempEnv));

        \App\Filament\Widgets\ModuleSwitchesWidget::writeEnvFlag('MODULE_ADVERTISING_ENABLED', 'false', $tempEnv);
        $this->assertStringContainsString('MODULE_ADVERTISING_ENABLED=false', file_get_contents($tempEnv));

        @unlink($tempEnv);

        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('Advertising Module Feature Switch');

        // Runtime toggle persists cleanly in platform_settings and never flips back unexpectedly
        config(['modules.advertising.enabled' => false]);
        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Widgets\ModuleSwitchesWidget::class)
            ->assertSet('advertisingEnabled', false)
            ->call('toggleAdvertising')
            ->assertSet('advertisingEnabled', true);

        $this->assertSame('true', \App\Models\PlatformSetting::find('module_advertising_enabled')?->value);
    }

    public function test_uninstall_command_dry_run_and_force_drops_only_ad_tables(): void
    {
        // Dry run keeps tables intact
        Artisan::call('ads:uninstall');
        $this->assertTrue(Schema::hasTable('ad_campaigns'));
        $this->assertTrue(Schema::hasTable('users'));

        // --force drops only ad_* tables and leaves all core tables untouched
        Artisan::call('ads:uninstall', ['--force' => true]);
        $this->assertFalse(Schema::hasTable('ad_campaigns'));
        $this->assertFalse(Schema::hasTable('ad_slots'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('listings'));
        $this->assertTrue(Schema::hasTable('bids'));
        $this->assertTrue(Schema::hasTable('point_transactions'));
    }
}
