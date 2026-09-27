<?php

use App\Domain\Faq\Models\Faq;
use Database\Seeders\FaqSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Required application configuration, not demo data. Existing FAQ
        // entries (including site-specific edits) must be preserved.
        if (! Faq::query()->exists()) {
            app(FaqSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Preserve site content on rollback.
    }
};