<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $identifiers = [
        'google_id',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            foreach ($this->identifiers as $column) {
                $table->dropUnique("users_{$column}_unique");
            }
        });

        foreach ($this->identifiers as $column) {
            DB::statement(
                "CREATE UNIQUE INDEX users_{$column}_unique ON users ({$column}) WHERE {$column} IS NOT NULL"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        foreach ($this->identifiers as $column) {
            DB::statement("DROP INDEX users_{$column}_unique ON users");
        }

        Schema::table('users', function (Blueprint $table) {
            foreach ($this->identifiers as $column) {
                $table->unique($column, "users_{$column}_unique");
            }
        });
    }
};
