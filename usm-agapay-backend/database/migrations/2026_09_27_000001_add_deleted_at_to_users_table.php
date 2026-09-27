<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enable soft-deletes on users.
     *
     * Deleting a user now sets `deleted_at` instead of removing the row, so
     * historical records (tickets, comments, evaluations, audit logs, etc.)
     * keep their FK references and can still attribute the user by name.
     *
     * The `email` unique constraint intentionally stays in place: a deleted
     * user retains their row, so their email address is not reusable.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};