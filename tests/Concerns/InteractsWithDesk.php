<?php

namespace Tests\Concerns;

use App\Enums\RoleName;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Support\Str;

trait InteractsWithDesk
{
    protected function clinic(array $overrides = []): Clinic
    {
        return Clinic::query()->create(array_merge([
            'slug' => 'clinic-'.Str::lower(Str::random(8)),
            'name' => ['ar' => 'مدينة نصر', 'en' => 'Nasr City'],
            'address' => ['ar' => 'عنوان', 'en' => 'Address'],
            'days' => [0, 1, 2, 3, 4, 5, 6],
            'opens' => '10:00',
            'closes' => '22:00',
            'photos' => [],
            'is_active' => true,
        ], $overrides));
    }

    protected function deskUser(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }
}
