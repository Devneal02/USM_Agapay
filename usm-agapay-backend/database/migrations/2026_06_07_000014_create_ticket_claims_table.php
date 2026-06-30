<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_claims', function (Blueprint $table) {
            $table->id();
            // One claim record per ticket (a ticket can be claimed once at a time)
            $table->char('ticket_id', 26)->unique();
            $table->unsignedBigInteger('claimed_by');
            $table->timestamp('claimed_at')->useCurrent();

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->foreign('claimed_by')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->index('ticket_id');
            $table->index('claimed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_claims');
    }
};
