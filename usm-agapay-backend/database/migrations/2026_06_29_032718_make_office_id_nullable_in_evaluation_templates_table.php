<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            // SQLite does not support ALTER COLUMN; column types are already
            // flexible enough for the test environment.
            return;
        }

        \Illuminate\Support\Facades\DB::statement('ALTER TABLE evaluation_templates ALTER COLUMN office_id bigint NULL');
    }

    public function down(): void
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        \Illuminate\Support\Facades\DB::statement('ALTER TABLE evaluation_templates ALTER COLUMN office_id bigint NOT NULL');
    }
};
