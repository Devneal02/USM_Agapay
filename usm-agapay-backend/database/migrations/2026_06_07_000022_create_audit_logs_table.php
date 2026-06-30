<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit log — no updated_at column by design.
     * Records must never be updated or deleted; only inserted.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            // UUID primary key — globally unique, no sequential leakage
            $table->uuid('id')->primary();
            // Nullable for system-generated actions (e.g. scheduled jobs)
            $table->unsignedBigInteger('actor_id')->nullable();
            // e.g. "user.login", "ticket.status_changed", "office.created"
            $table->string('action', 100);
            // e.g. "User", "Ticket", "Office"
            $table->string('entity_type', 50);
            // Polymorphic entity ID — char(26) covers ULIDs and bigInts as strings
            $table->string('entity_id', 26);
            // Full before/after payload for the action
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();   // IPv4 or IPv6
            $table->text('user_agent')->nullable();
            // Only created_at — this table is append-only
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('actor_id')
                ->references('id')->on('users')
                ->onDelete('set null');

            $table->index('actor_id');
            $table->index('action');
            $table->index('entity_type');
            $table->index('entity_id');
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
