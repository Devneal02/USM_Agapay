<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->text('question_text');
            $table->enum('question_type', [
                'five_star',
                'likert',
                'numeric',
                'yes_no',
                'multiple_choice',
                'multi_select',
                'open_text',
            ]);
            // For multiple_choice/multi_select: JSON array of option strings
            $table->json('options')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('required')->default(true);

            $table->foreign('template_id')
                ->references('id')->on('evaluation_templates')
                ->onDelete('cascade');

            $table->index('template_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_questions');
    }
};
