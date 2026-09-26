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
            // Services only exist once offices and their services are
            // configured from the UI; no offices or users are seeded.
            ServiceSeeder::class,
            // Creates the default evaluation template and assigns every
            // service to it (runs after ServiceSeeder so all services exist).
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
