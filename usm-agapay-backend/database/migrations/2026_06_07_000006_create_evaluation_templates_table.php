<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Created before `services` because services.evaluation_template_id FK
     * references this table (circular dep resolved by ordering here first).
     */
    public function up(): void
    {
        Schema::create('evaluation_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('office_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('office_id')
                ->references('id')->on('offices')
                ->onDelete('cascade');

            $table->index('office_id');
            $table->index('active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_templates');
    }
};
