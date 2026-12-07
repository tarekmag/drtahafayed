<?php

namespace App\Support\Authorization;

use App\Enums\RoleName;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessCatalog
{
    public static function synchronize(): void
    {
        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $admin = Role::findOrCreate(RoleName::Admin->value, 'web');
        $admin->syncPermissions(Permissions::all());

        foreach ([
            RoleName::Secretary->value => Permissions::secretary(),
            RoleName::Doctor->value => Permissions::doctor(),
        ] as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function grantAdminToUsersWithoutRoles(): void
    {
        $admin = Role::findOrCreate(RoleName::Admin->value, 'web');

        User::query()
            ->whereDoesntHave('roles')
            ->each(function (User $user) use ($admin): void {
                $user->assignRole($admin);
            });
    }
}
