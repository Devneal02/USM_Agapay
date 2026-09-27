<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->call(SystemAdminSeeder::class);

            return;
        }

        $this->call([
            RolePermissionSeeder::class,
            FeatureSeeder::class,
            // Offices and their services are configured from the UI; no
            // offices, users, or services are seeded.
            EvaluationTemplateSeeder::class,
            FaqSeeder::class,
            LegalSeeder::class,
            SiteSettingSeeder::class,
            // First-admin bootstrap (skips if an admin already exists).
            SystemAdminSeeder::class,
            // NotificationSeeder::class,
        ]);
    }
}
