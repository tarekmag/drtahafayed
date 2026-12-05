<?php

namespace Tests\Feature;

use App\Models\ClinicContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetaPixelTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_tracks_whatsapp_phone_and_booking_clicks(): void
    {
        $response = $this->get('/ar');

        $response->assertOk();
        $response->assertSee("fbq('init', '1013801091792988')", false);
        $response->assertSee("fbq('track', 'PageView')", false);
        $response->assertSee("href.includes('wa.me/')", false);
        $response->assertSee("href.includes('api.whatsapp.com')", false);
        $response->assertSee("href.startsWith('tel:')", false);
        $response->assertSee("track('Lead', 'WhatsApp')", false);
        $response->assertSee("track('Contact', 'Phone')", false);
        $response->assertSee("track('Lead', 'Booking')", false);
        $response->assertDontSee('<meta name="booking-lead-url"', false);
    }

    public function test_home_page_marks_an_external_booking_url_as_a_lead(): void
    {
        ClinicContact::query()->create([
            'booking_url' => 'https://booking.example/visit',
        ]);

        $this->get('/ar')
            ->assertOk()
            ->assertSee('<meta name="booking-lead-url" content="https://booking.example/visit">', false);
    }
}
