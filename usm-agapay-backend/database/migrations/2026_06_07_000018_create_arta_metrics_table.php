<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arta_metrics', function (Blueprint $table) {
            $table->id();
            $table->char('ticket_id', 26)->unique(); // One ARTA record per ticket
            $table->date('start_date');
            $table->date('due_date');
            // Remaining working days/hours (updated by a scheduled job)
            $table->integer('remaining_time');
            $table->boolean('breached')->default(false);
            $table->timestamp('warned_at')->nullable();  // When 20%/1-day warning was sent

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->index('ticket_id');
            $table->index('breached');
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arta_metrics');
    }
};
