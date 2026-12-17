<?php

namespace App\Livewire\Frontend;

use App\Enums\BookingSource;
use App\Enums\ContactLabel;
use App\Mail\ContactInquiryMail;
use App\Models\Clinic;
use App\Services\Desk\BookingService;
use App\Services\Desk\DeskRuleException;
use App\Services\Desk\PatientService;
use App\Support\BookingInbox;
use App\Support\Content;
use App\Support\MetaPixel;
use App\View\Presenters\ServicePresenter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $clinicId = '';

    public string $bookingDate = '';

    public string $service = '';

    public string $message = '';

    public bool $sent = false;

    public function rules(): array
    {
        return $this->leadRules();
    }

    /**
     * @return array<string, mixed>
     */
    public function bookingRules(): array
    {
        return [
            ...$this->leadRules(),
            'clinicId' => ['required', 'integer', 'exists:clinics,id'],
            'bookingDate' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function leadRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail): void {
                if (preg_match_all('/\d/', (string) $value) < 8) {
                    $fail(__('site.contact.invalid_phone'));
                }
            }],
            'service' => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('site.contact.required'),
            'phone.required' => __('site.contact.required'),
        ];
    }

    public function submit(PatientService $patients, BookingService $bookings): void
    {
        $this->validate($this->bookingRules());

        $clinic = Clinic::query()->findOrFail($this->clinicId);
        $patient = $patients->create($this->name, $this->phone, ContactLabel::Self, null);
        $notes = trim(implode("\n", array_filter([$this->service, $this->message])));

        try {
            $booking = $bookings->create(
                $patient,
                $clinic,
                $this->bookingDate,
                BookingSource::Website,
                $notes !== '' ? $notes : null,
                null,
            );
        } catch (DeskRuleException $exception) {
            $this->addError($exception->field, $exception->getMessage());

            return;
        }

        $booking->load('patient.contacts', 'clinic');

        foreach (BookingInbox::addresses() as $inbox) {
            try {
                Mail::to($inbox)->send(new ContactInquiryMail($booking));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $this->reset('name', 'phone', 'clinicId', 'bookingDate', 'service', 'message');
        $this->sent = true;
        $this->js(MetaPixel::track('Lead', 'Booking request'));
    }

    public function sendWhatsApp(): void
    {
        try {
            $this->validate();
        } catch (ValidationException $exception) {
            $this->js('window.__waPending?.close(); window.__waPending = null;');
            throw $exception;
        }

        $url = Content::whatsappUrl($this->whatsappText());

        if (! $url) {
            $this->js('window.__waPending?.close(); window.__waPending = null;');

            return;
        }

        $encoded = json_encode($url);
        $this->js('if (window.__waPending) { window.__waPending.location = '.$encoded.'; window.__waPending = null; } else { window.open('.$encoded.', "_blank", "noopener"); }');
        $this->js(MetaPixel::track('Lead', 'WhatsApp'));
    }

    public function render()
    {
        return view('livewire.frontend.contact-form', [
            'clinics' => Clinic::query()->where('is_active', true)->orderBy('sort')->get(),
            'services' => Content::services()
                ->map(fn (array $service) => ServicePresenter::make($service)->title)
                ->filter()
                ->values()
                ->all(),
            'whatsapp' => (bool) Content::whatsappUrl(),
        ]);
    }

    private function whatsappText(): string
    {
        $lines = array_filter([
            __('site.contact.wa_intro'),
            $this->name !== '' ? __('site.contact.name').': '.$this->name : '',
            $this->phone !== '' ? __('site.contact.phone').': '.$this->phone : '',
            $this->clinicId !== '' ? __('site.contact.branch').': '.Clinic::query()->find($this->clinicId)?->localizedName() : '',
            $this->bookingDate !== '' ? __('site.contact.date').': '.$this->bookingDate : '',
            $this->service !== '' ? __('site.contact.service').': '.$this->service : '',
            $this->message,
        ]);

        return implode("\n", $lines);
    }
}
