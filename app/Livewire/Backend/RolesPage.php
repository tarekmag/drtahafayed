<?php

namespace App\Livewire\Backend;

use App\Enums\RoleName;
use App\Support\Authorization\AccessCatalog;
use App\Support\Authorization\Permissions;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RolesPage extends Component
{
    public ?int $roleId = null;

    /** @var list<string> */
    public array $selected = [];

    public string $newRoleName = '';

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
        $this->selected = $role->permissions->pluck('name')->all();
        $this->saved = null;
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can(Permissions::RolesUpdate), 403);

        $role = Role::query()->findOrFail($this->roleId);
        $names = $this->selected;

        if ($role->name === RoleName::Admin->value && ! in_array(Permissions::AccessBackend, $names, true)) {
            $names[] = Permissions::AccessBackend;
        }

        $role->syncPermissions($names);
        $this->selected = $role->permissions()->pluck('name')->all();
        $this->saved = 'تم حفظ صلاحيات الدور.';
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
        $roles = Role::query()->get()
            ->sortBy(fn (Role $role): array => [$order[$role->name] ?? 9, $role->name])
            ->values();

        return view('livewire.backend.roles-page', [
            'roles' => $roles,
            'groups' => Permissions::groups(),
            'canUpdate' => auth()->user()?->can(Permissions::RolesUpdate) ?? false,
            'locked' => $roles->firstWhere('id', $this->roleId)?->name === RoleName::Admin->value,
        ]);
    }
}
