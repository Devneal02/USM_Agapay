<?php

use Database\Seeders\DetailPermissionSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(DetailPermissionSeeder::class)->run();
    }

    public function down(): void
    {
        // Preserve operator permission assignments on rollback.
    }
};
