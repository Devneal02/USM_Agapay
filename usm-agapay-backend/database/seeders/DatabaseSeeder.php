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
            // EvaluationSeeder::class,
            ServiceSeeder::class,
            FaqSeeder::class,
            LegalSeeder::class,
            SiteSettingSeeder::class,
            // TicketSeeder::class,
            // NotificationSeeder::class,
            // SpamAndRestrictionSeeder::class,
        ]);
    }
}
