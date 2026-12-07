<?php

use App\Enums\DeskLanding;
use App\Enums\RoleName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('landing_page')->default(DeskLanding::Dashboard->value);
        });

        DB::table('roles')
            ->where('name', RoleName::Secretary->value)
            ->update(['landing_page' => DeskLanding::Bookings->value]);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('landing_page');
        });
    }
};
