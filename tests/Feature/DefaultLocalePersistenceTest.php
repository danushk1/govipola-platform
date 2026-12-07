<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultLocalePersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_visit_defaults_to_english_and_persists_user_choice_via_cookie(): void
    {
        // Even if server config has si, a fresh browser visit defaults to English
        config(['app.locale' => 'si']);

        $fresh = $this->get('/');
        $fresh->assertOk();
        $fresh->assertSee('<html lang="en"', false);

        // User switches language to Sinhala -> saved in session and browser cookie
        $switched = $this->get(route('lang.switch', 'si'));
        $switched->assertRedirect();
        $switched->assertCookie(SetLocale::COOKIE_NAME, 'si');

        // Reopening later with browser cookie restores Sinhala even without session
        $this->flushSession();
        $reloaded = $this->withCookie(SetLocale::COOKIE_NAME, 'si')->get('/');
        $reloaded->assertOk();
        $reloaded->assertSee('<html lang="si"', false);
    }
}
