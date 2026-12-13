<?php

use App\Enums\RoleName;
use App\Support\Authorization\AccessCatalog;
use App\Support\Authorization\Permissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::synchronize();

        Role::findByName(RoleName::Secretary->value, 'web')
            ->givePermissionTo(Permissions::BookingsDelete);
    }

    public function down(): void
    {
        $permission = Permission::findByName(Permissions::BookingsDelete, 'web');
        $permission->roles()->detach();
        $permission->users()->detach();
        $permission->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
