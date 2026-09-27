<?php

use App\Domain\Feature\Models\Feature;
use Database\Seeders\FeatureSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Required application configuration, not demo data. Existing catalogs
        // (including disabled features and history) must remain untouched.
        if (! Feature::query()->exists()) {
            app(FeatureSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Preserve operator settings and history on rollback.
    }
};
