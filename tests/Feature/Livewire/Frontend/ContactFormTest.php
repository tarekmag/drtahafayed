<?php

namespace Tests\Feature\Livewire\Frontend;

use App\Livewire\Frontend\ContactForm;
use App\Mail\ContactInquiryMail;
use App\Models\ClinicContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_booking_request_sends_a_lead_event(): void
    {
        Mail::fake();

        ClinicContact::query()->create([
            'email' => 'clinic@example.com',
        ]);

        Livewire::test(ContactForm::class)
            ->set('name', 'Nada')
            ->set('phone', '01029305718')
            ->set('message', 'I need an appointment')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true)
            ->assertJs('if (typeof fbq === "function") { fbq("track", "Lead", {"content_name":"Booking request"}); }');

        $this->assertDatabaseHas('contacts', [
            'name' => 'Nada',
            'phone' => '01029305718',
            'message' => 'I need an appointment',
        ]);

        Mail::assertSent(ContactInquiryMail::class, function (ContactInquiryMail $mail): bool {
            return $mail->hasTo('clinic@example.com')
                && $mail->contact->name === 'Nada';
        });
    }

    public function test_incomplete_booking_request_does_not_send_a_lead_event(): void
    {
        Livewire::test(ContactForm::class)
            ->call('submit')
            ->assertHasErrors(['name', 'phone'])
            ->assertNoJs();

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_valid_whatsapp_request_sends_a_lead_event(): void
    {
        ClinicContact::query()->create([
            'whatsapp' => '201029305718',
        ]);

        $component = Livewire::test(ContactForm::class)
            ->set('name', 'Nada')
            ->set('phone', '01029305718')
            ->call('sendWhatsApp')
            ->assertHasNoErrors()
            ->assertJs('if (typeof fbq === "function") { fbq("track", "Lead", {"content_name":"WhatsApp"}); }');

        $expressions = array_column($component->effects['xjs'], 'expression');

        $this->assertTrue(collect($expressions)->contains(
            fn (string $expression): bool => str_contains($expression, 'wa.me') && str_contains($expression, '201029305718'),
        ));
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_invalid_whatsapp_request_does_not_send_a_lead_event(): void
    {
        $component = Livewire::test(ContactForm::class)
            ->call('sendWhatsApp')
            ->assertHasErrors(['name', 'phone'])
            ->assertJs('window.__waPending?.close(); window.__waPending = null;');

        $this->assertCount(1, $component->effects['xjs']);
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_whatsapp_request_without_a_number_does_not_send_a_lead_event(): void
    {
        ClinicContact::query()->create([
            'phone' => '01029305718',
        ]);

        $component = Livewire::test(ContactForm::class)
            ->set('name', 'Nada')
            ->set('phone', '01029305718')
            ->call('sendWhatsApp')
            ->assertHasNoErrors()
            ->assertJs('window.__waPending?.close(); window.__waPending = null;');

        $this->assertCount(1, $component->effects['xjs']);
        $this->assertDatabaseCount('contacts', 0);
    }
}
