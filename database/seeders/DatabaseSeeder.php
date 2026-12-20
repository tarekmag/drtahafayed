<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin@123'),
        ]);
        $admin->assignRole(RoleName::Admin->value);

        $this->call([
            DoctorSeeder::class,
            ClinicContactSeeder::class,
            SocialProfileSeeder::class,
            ClinicSeeder::class,
            ServiceSeeder::class,
            ArticleSeeder::class,
            PhotoSeeder::class,
            VideoSeeder::class,
            FaqSeeder::class,
            SeoPageSeeder::class,
            PatientReviewSeeder::class,
        ]);
    }
}
