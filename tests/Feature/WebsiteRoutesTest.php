<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebsiteRoutesTest extends TestCase
{
    public function test_base_url_and_website_pages_render_website_components(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Website/Home'));

        $this->get('/contact-us')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Website/Contact'));

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Website/Legal')
                ->where('type', 'privacy'));

        $this->get('/terms-conditions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Website/Legal')
                ->where('type', 'terms'));
    }

    public function test_login_page_remains_accessible_at_login_route(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }
}
