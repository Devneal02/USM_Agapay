<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_evaluations', function (Blueprint $table) {
            $table->id();
            $table->char('ticket_id', 26)->unique(); // One evaluation per ticket
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('template_id');
            // JSON object keyed by question_id → answer value
            $table->json('answers');
            $table->timestamp('submitted_at')->useCurrent();

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->foreign('client_id')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->foreign('template_id')
                ->references('id')->on('evaluation_templates')
                ->onDelete('no action');

            $table->index('ticket_id');
            $table->index('client_id');
            $table->index('template_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_evaluations');
    }
};
