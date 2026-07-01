<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS arta_metrics_due_date_index ON arta_metrics');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN start_date DATETIME2 NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN due_date DATETIME2 NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN remaining_time DECIMAL(5,1) NOT NULL');
        DB::statement('CREATE INDEX arta_metrics_due_date_index ON arta_metrics (due_date)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS arta_metrics_due_date_index ON arta_metrics');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN start_date DATE NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN due_date DATE NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN remaining_time INT NOT NULL');
        DB::statement('CREATE INDEX arta_metrics_due_date_index ON arta_metrics (due_date)');
    }
};
