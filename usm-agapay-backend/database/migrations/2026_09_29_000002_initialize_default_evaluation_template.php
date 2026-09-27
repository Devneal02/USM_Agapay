<?php

use App\Domain\Evaluation\Models\EvaluationTemplate;
use Database\Seeders\EvaluationTemplateSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Required application configuration, not demo data. An existing
        // default template (possibly customized) is left untouched.
        if (! EvaluationTemplate::query()->exists()) {
            app(EvaluationTemplateSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Preserve operator-defined templates on rollback.
    }
};