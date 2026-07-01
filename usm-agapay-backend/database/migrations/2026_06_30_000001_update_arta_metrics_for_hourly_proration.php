<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            // SQLite does not support ALTER COLUMN; column types are already
            // flexible enough for the test environment.
            return;
        }

        DB::statement('DROP INDEX IF EXISTS arta_metrics_due_date_index ON arta_metrics');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN start_date DATETIME2 NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN due_date DATETIME2 NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN remaining_time DECIMAL(5,1) NOT NULL');
        DB::statement('CREATE INDEX arta_metrics_due_date_index ON arta_metrics (due_date)');
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS arta_metrics_due_date_index ON arta_metrics');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN start_date DATE NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN due_date DATE NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN remaining_time INT NOT NULL');
        DB::statement('CREATE INDEX arta_metrics_due_date_index ON arta_metrics (due_date)');
    }
};
