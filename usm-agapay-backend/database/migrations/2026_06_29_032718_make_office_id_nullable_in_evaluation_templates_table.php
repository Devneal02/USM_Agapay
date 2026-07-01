<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Try to alter the column. In SQL server, we need to drop foreign keys if they exist, but maybe we can just alter it if it's just making it nullable.
        // Actually, Schema::table works with doctrine/dbal if it's installed. Let's use raw SQL.
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE evaluation_templates ALTER COLUMN office_id bigint NULL');
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE evaluation_templates ALTER COLUMN office_id bigint NOT NULL');
    }
};
