<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN start_date DATETIME2 NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN due_date DATETIME2 NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN remaining_time DECIMAL(5,1) NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN start_date DATE NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN due_date DATE NOT NULL');
        DB::statement('ALTER TABLE arta_metrics ALTER COLUMN remaining_time INT NOT NULL');
    }
};
