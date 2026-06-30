<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_responses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_evaluation_id');
            $table->unsignedBigInteger('question_id');
            $table->text('answer_value')->nullable();

            $table->foreign('ticket_evaluation_id')
                ->references('id')->on('ticket_evaluations')
                ->onDelete('cascade');

            $table->foreign('question_id')
                ->references('id')->on('evaluation_questions')
                ->onDelete('no action');

            $table->index('ticket_evaluation_id');
            $table->index('question_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_responses');
    }
};
