<?php

namespace App\Support;

final class BookingInbox
{
    /**
     * @return list<string>
     */
    public static function addresses(): array
    {
        $configured = config('clinic.booking_emails', [config('clinic.email')]);
        $contactEmail = Content::contact()['email'] ?? '';

        return collect([...$configured, $contactEmail])
            ->map(fn (mixed $email): string => trim((string) $email))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
