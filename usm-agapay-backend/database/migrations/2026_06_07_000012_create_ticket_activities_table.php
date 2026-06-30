<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_activities', function (Blueprint $table) {
            $table->id();
            $table->char('ticket_id', 26);
            $table->unsignedBigInteger('actor_id')->nullable();
            // e.g. "ticket.created", "ticket.status_changed", "ticket.transferred"
            $table->string('action', 100);
            // Flexible JSON payload (old/new values, notes, etc.)
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->foreign('actor_id')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->index('ticket_id');
            $table->index('actor_id');
            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_activities');
    }
};
