<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable([
    'slug',
    'name',
    'address',
    'days',
    'opens',
    'closes',
    'phone',
    'map',
    'photos',
    'sort',
    'is_active',
])]
class Clinic extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'address' => 'array',
            'days' => 'array',
            'photos' => 'array',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $name = $this->name ?? [];

        return (string) ($name[$locale] ?? $name['ar'] ?? $name['en'] ?? $this->slug);
    }

    public function isOpenOn(\DateTimeInterface $date): bool
    {
        $days = array_map(intval(...), $this->days ?? []);

        return in_array((int) $date->format('w'), $days, true);
    }

    public function workingDate(?\DateTimeInterface $from = null): CarbonInterface
    {
        $day = Carbon::parse($from ?? today())->startOfDay();
        $days = array_map(intval(...), $this->days ?? []);

        if ($days === []) {
            return $day;
        }

        for ($offset = 0; $offset < 7; $offset++) {
            $candidate = $day->copy()->addDays($offset);

            if ($this->isOpenOn($candidate)) {
                return $candidate;
            }
        }

        return $day;
    }

    /**
     * Same shape the public views already read from Content::clinics().
     *
     * @return array<string, mixed>
     */
    public function toContentArray(): array
    {
        return [
            'id' => $this->slug,
            'sort' => $this->sort,
            'is_active' => $this->is_active,
            'name' => $this->name ?? [],
            'address' => $this->address ?? [],
            'days' => array_map('intval', $this->days ?? []),
            'opens' => (string) $this->opens,
            'closes' => (string) $this->closes,
            'phone' => (string) $this->phone,
            'map' => (string) $this->map,
            'photos' => $this->photos ?? [],
        ];
    }
}
