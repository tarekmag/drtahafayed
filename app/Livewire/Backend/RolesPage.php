<?php

namespace App\Livewire\Backend;

use App\Enums\DeskLanding;
use App\Enums\RoleName;
use App\Support\Authorization\AccessCatalog;
use App\Support\Authorization\Permissions;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPage extends Component
{
    public ?int $roleId = null;

    /** @var list<string> */
    public array $selected = [];

    public string $newRoleName = '';

    public string $roleName = '';

    public string $landing = 'dashboard';

    public ?string $saved = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can(Permissions::RolesView), 403);
        AccessCatalog::synchronize();

        $role = Role::query()->where('name', RoleName::Doctor->value)->first()
            ?? Role::query()->orderBy('name')->first();

        if ($role) {
            $this->select($role->id);
        }
    }

    public function select(int $roleId): void
    {
        $role = Role::query()->with('permissions')->findOrFail($roleId);
        $this->roleId = $role->id;
        $this->roleName = $role->name;
        $this->landing = DeskLanding::tryFrom((string) $role->landing_page)?->value ?? DeskLanding::Dashboard->value;
        $this->selected = $role->permissions->pluck('name')->all();
        $this->saved = null;
        $this->resetValidation();
    }

    public function renameRole(): void
    {
        abort_unless(auth()->user()?->can(Permissions::RolesUpdate), 403);

        $role = Role::query()->findOrFail($this->roleId);

        if (! $this->allowsRoleChange($role)) {
            return;
        }

        $this->roleName = trim($this->roleName);
        $this->validate([
            'roleName' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role->id)],
        ], [
            'roleName.required' => 'اكتب اسم الدور.',
            'roleName.max' => 'الاسم أطول من المسموح.',
            'roleName.unique' => 'الاسم مستخدم لدور آخر.',
        ]);

        if (RoleName::isSystem($this->roleName)) {
            $this->addError('roleName', 'الاسم ده محجوز لدور أساسي.');

            return;
        }

        $role->update(['name' => $this->roleName]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->saved = 'تم تعديل اسم الدور.';
    }

    public function deleteRole(): void
    {
        abort_unless(auth()->user()?->can(Permissions::RolesUpdate), 403);

        $role = Role::query()->withCount('users')->findOrFail($this->roleId);

        if (! $this->allowsRoleChange($role)) {
            return;
        }

        if ($role->users_count > 0) {
            $this->addError('role', 'انقل المستخدمين من هذا الدور قبل حذفه.');

            return;
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $next = Role::query()->where('name', RoleName::Doctor->value)->first()
            ?? Role::query()->orderBy('name')->first();

        if ($next) {
            $this->select($next->id);
        }

        $this->saved = 'تم حذف الدور.';
    }

    private function allowsRoleChange(Role $role): bool
    {
        if (! RoleName::isSystem($role->name)) {
            return true;
        }

        $this->addError('role', 'الأدوار الأساسية لا يُغيّر اسمها ولا تُحذف.');

        return false;
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can(Permissions::RolesUpdate), 403);

        $role = Role::query()->findOrFail($this->roleId);
        $names = $this->selected;

        if ($role->name === RoleName::Admin->value && ! in_array(Permissions::AccessBackend, $names, true)) {
            $names[] = Permissions::AccessBackend;
        }

        $landing = DeskLanding::tryFrom($this->landing);

        if ($landing === null || ! $landing->allowedBy($names)) {
            $this->addError('landing', 'الصفحة دي محتاجة صلاحية مش مفعّلة للدور.');

            return;
        }

        $role->syncPermissions($names);
        $role->landing_page = $landing->value;
        $role->save();
        $this->selected = $role->permissions()->pluck('name')->all();
        $this->landing = $landing->value;
        $this->saved = 'تم حفظ الصلاحيات وصفحة الدخول.';
    }

    public function createRole(): void
    {
        abort_unless(auth()->user()?->can(Permissions::RolesUpdate), 403);

        $this->validate([
            'newRoleName' => ['required', 'string', 'max:80', 'unique:roles,name'],
        ]);

        $role = Role::query()->create([
            'name' => trim($this->newRoleName),
            'guard_name' => 'web',
        ]);

        $this->newRoleName = '';
        $this->select($role->id);
    }

    public function render()
    {
        $order = [
            RoleName::Admin->value => 0,
            RoleName::Secretary->value => 1,
            RoleName::Doctor->value => 2,
        ];
        $roles = Role::query()->withCount('users')->get()
            ->sortBy(fn (Role $role): array => [$order[$role->name] ?? 9, $role->name])
            ->values();
        $current = $roles->firstWhere('id', $this->roleId);

        return view('livewire.backend.roles-page', [
            'roles' => $roles,
            'groups' => Permissions::groups(),
            'canUpdate' => auth()->user()?->can(Permissions::RolesUpdate) ?? false,
            'locked' => $current?->name === RoleName::Admin->value,
            'systemRole' => $current !== null && RoleName::isSystem($current->name),
        ]);
    }
}
