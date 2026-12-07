<?php

use App\Support\Authorization\AccessCatalog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        AccessCatalog::synchronize();
        AccessCatalog::grantAdminToUsersWithoutRoles();
    }

    public function down(): void
    {
        //
    }
};
