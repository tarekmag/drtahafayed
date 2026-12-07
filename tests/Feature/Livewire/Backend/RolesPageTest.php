<?php

namespace Tests\Feature\Livewire\Backend;

use App\Enums\DeskLanding;
use App\Enums\RoleName;
use App\Livewire\Backend\RolesPage;
use App\Models\User;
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

    public function test_the_secretary_starts_on_the_bookings_page(): void
    {
        $secretary = Role::query()->where('name', RoleName::Secretary->value)->firstOrFail();

        Livewire::actingAs($this->deskUser(RoleName::Admin))
            ->test(RolesPage::class)
            ->call('select', $secretary->id)
            ->assertSet('landing', DeskLanding::Bookings->value)
            ->assertSee('بعد تسجيل الدخول يفتح')
            ->assertSee('قائمة الحجوزات ورسالة المريض، من غير أرقام الملخص.')
            ->set('landing', DeskLanding::Queue->value)
            ->call('save')
            ->assertSet('saved', 'تم حفظ الصلاحيات وصفحة الدخول.');

        $this->assertSame(DeskLanding::Queue->value, $secretary->refresh()->landing_page);
    }

    public function test_a_custom_role_can_be_renamed_and_deleted(): void
    {
        $role = Role::query()->create(['name' => 'استقبال', 'guard_name' => 'web']);

        Livewire::actingAs($this->deskUser(RoleName::Admin))
            ->test(RolesPage::class)
            ->call('select', $role->id)
            ->set('roleName', 'استقبال فرعي')
            ->call('renameRole')
            ->assertSet('saved', 'تم تعديل اسم الدور.')
            ->call('deleteRole')
            ->assertSet('saved', 'تم حذف الدور.');

        $this->assertDatabaseMissing('roles', ['name' => 'استقبال فرعي']);
    }

    public function test_a_system_role_keeps_its_name_and_cannot_be_deleted(): void
    {
        $doctor = Role::query()->where('name', RoleName::Doctor->value)->firstOrFail();

        Livewire::actingAs($this->deskUser(RoleName::Admin))
            ->test(RolesPage::class)
            ->call('renameRole')
            ->assertHasErrors('role')
            ->call('deleteRole')
            ->assertHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $doctor->id, 'name' => RoleName::Doctor->value]);
    }

    public function test_a_role_assigned_to_a_user_cannot_be_deleted(): void
    {
        $role = Role::query()->create(['name' => 'استقبال', 'guard_name' => 'web']);
        User::factory()->create()->assignRole($role);

        Livewire::actingAs($this->deskUser(RoleName::Admin))
            ->test(RolesPage::class)
            ->call('select', $role->id)
            ->call('deleteRole')
            ->assertSee('انقل المستخدمين من هذا الدور قبل حذفه.');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }
}
