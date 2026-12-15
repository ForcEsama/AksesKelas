<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoLandingPageTest extends TestCase
{
    public function test_demo_page_renders_with_fallback_when_apk_url_is_not_configured(): void
    {
        config()->set('demo.apk_download_url', null);
        config()->set('demo.student_email', null);

        $response = $this->get('/demo');

        $response
            ->assertOk()
            ->assertSee('Buka Demo Website')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('APK Android tersedia di stan pameran');
    }

    public function test_demo_page_renders_apk_download_link_and_demo_email_when_configured(): void
    {
        config()->set('demo.apk_download_url', 'https://example.com/AksesKelas-Demo.apk');
        config()->set('demo.student_email', 'dirga@akseskelas.id');

        $response = $this->get('/demo');

        $response
            ->assertOk()
            ->assertSee('Unduh APK Android')
            ->assertSee('https://example.com/AksesKelas-Demo.apk')
            ->assertSee('dirga@akseskelas.id');
    }

    public function test_health_endpoint_responds_ok(): void
    {
        $this->get('/up')->assertOk();
    }
}
