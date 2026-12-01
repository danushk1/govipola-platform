<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayHereCompliancePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_points_packages_page_is_accessible_without_login(): void
    {
        $response = $this->get(route('legal.points-packages'));

        $response->assertOk();
        $response->assertSee('100');
        $response->assertSee('Rs. 150.00');
        $response->assertSee('150');
        $response->assertSee('Rs. 200.00');
        $response->assertSee('250');
        $response->assertSee('Rs. 300.00');
        $response->assertSee('මෙම ලකුණු (Points) වේදිකාව තුළ මිල යෝජනා ඉදිරිපත් කිරීමේ සහ සේවා ගාස්තු සඳහා පමණක් භාවිතා වේ. මිලදී ගත් ලකුණු නැවත මුදල් බවට පත් කළ නොහැක.');
    }

    public function test_public_refund_policy_page_is_accessible_without_login(): void
    {
        $response = $this->get(route('legal.refund'));

        $response->assertOk();
        $response->assertSee('මුදල් ආපසු ගෙවීමේ ප්‍රතිපත්තිය');
        $response->assertSee('48');
        $response->assertSee('7 working days');
    }

    public function test_points_policy_and_contact_pages_display_required_compliance_info(): void
    {
        $pointsPolicy = $this->get(route('legal.points'));
        $pointsPolicy->assertOk();
        $pointsPolicy->assertSee('Govipola does not collect, hold, or process payments for agricultural harvests.');

        $contact = $this->get(route('legal.contact'));
        $contact->assertOk();
        $contact->assertSee('Govipola');
        $contact->assertSee('[YOUR_ADDRESS]');
        $contact->assertSee('[YOUR_PHONE]');
        $contact->assertSee('[YOUR_EMAIL]');
    }

    public function test_header_and_footer_contain_points_packages_and_refund_policy_links(): void
    {
        $response = $this->withSession(['locale' => 'si'])->get(route('marketplace.index'));

        $response->assertOk();
        $response->assertSee(route('legal.points-packages'), false);
        $response->assertSee('ලකුණු පැකේජ');
        $response->assertSee(route('legal.refund'), false);
        $response->assertSee('මුදල් ආපසු ගෙවීමේ ප්‍රතිපත්තිය');
    }
}
