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
        $this->call([
            RolePermissionSeeder::class,
            OfficeSeeder::class,
            UserSeeder::class,
            ServiceSeeder::class,
            // Creates the default evaluation template and assigns every
            // service to it (runs after ServiceSeeder so all services exist).
            EvaluationTemplateSeeder::class,
            FaqSeeder::class,
            LegalSeeder::class,
            SiteSettingSeeder::class,
            // Creates/updates the system_admin account used by the
            // non-Google admin login (skips when env is unset).
            SystemAdminSeeder::class,
            // Seeds tickets, assignments, ARTA metrics, evaluations,
            // transfers, and audit logs so the performance reports render.
            TicketSeeder::class,
            // NotificationSeeder::class,
            // SpamAndRestrictionSeeder::class,
        ]);
    }
}
