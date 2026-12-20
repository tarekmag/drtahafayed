<?php

namespace App\Support\Desk;

use App\Models\Clinic;

class CurrentClinic
{
    public const SESSION_KEY = 'desk.clinic_id';

    public static function id(): ?int
    {
        $stored = session(self::SESSION_KEY);

        if (is_numeric($stored)) {
            $clinic = Clinic::query()->where('is_active', true)->find((int) $stored);

            if ($clinic !== null) {
                return $clinic->id;
            }
        }

        $fallback = Clinic::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->value('id');

        if ($fallback === null) {
            return null;
        }

        session([self::SESSION_KEY => (int) $fallback]);

        return (int) $fallback;
    }

    public static function get(): ?Clinic
    {
        $id = self::id();

        return $id === null ? null : Clinic::query()->find($id);
    }

    public static function workingDate(): string
    {
        return (self::get()?->workingDate() ?? today())->toDateString();
    }

    public static function select(int $id): void
    {
        Clinic::query()->where('is_active', true)->findOrFail($id);

        session([self::SESSION_KEY => $id]);
    }
}
