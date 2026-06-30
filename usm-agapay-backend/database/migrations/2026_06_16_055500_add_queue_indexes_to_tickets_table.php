<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['current_office_id', 'status', 'created_at'], 'idx_tickets_queue');
            $table->index(['client_id', 'status', 'created_at'], 'idx_tickets_client_queue');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('idx_tickets_queue');
            $table->dropIndex('idx_tickets_client_queue');
        });
    }
};
