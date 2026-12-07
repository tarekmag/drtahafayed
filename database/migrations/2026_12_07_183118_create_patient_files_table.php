<?php

use App\Enums\RoleName;
use App\Support\Authorization\AccessCatalog;
use App\Support\Authorization\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime');
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        AccessCatalog::synchronize();

        foreach ([RoleName::Secretary, RoleName::Doctor] as $roleName) {
            Role::findByName($roleName->value, 'web')->givePermissionTo(Permissions::PatientFilesManage);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_files');
    }
};
