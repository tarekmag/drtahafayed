<?php

namespace Tests\Feature\Livewire\Backend;

use App\Enums\RoleName;
use App\Livewire\Backend\RolesPage;
use App\Support\Authorization\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithDesk;
use Tests\TestCase;

class RolesPageTest extends TestCase
{
    use InteractsWithDesk, RefreshDatabase;

    public function test_the_doctor_role_is_explained_in_plain_language(): void
    {
        $grouped = collect(Permissions::groups())
            ->flatMap(fn (array $group): array => array_column($group['items'], 0))
            ->sort()
            ->values()
            ->all();
        $known = collect(Permissions::all())->sort()->values()->all();

        $this->assertSame($known, $grouped);

        $doctor = Role::query()->where('name', RoleName::Doctor->value)->firstOrFail();

        Livewire::actingAs($this->deskUser(RoleName::Admin))
            ->test(RolesPage::class)
            ->assertSee('الدكتور')
            ->assertSee('يشوف المرضى بالترتيب، يبدأ الكشف وينهِيه، ويكتب ملاحظة الكشف.')
            ->assertSee('بدء الكشف')
            ->assertSet('roleId', $doctor->id)
            ->assertSet('selected', function (array $selected): bool {
                return in_array(Permissions::ConsultationStart, $selected, true)
                    && ! in_array(Permissions::BookingsCreate, $selected, true);
            });
    }
}
