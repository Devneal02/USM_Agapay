<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('office_id');
            // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
            $table->unsignedTinyInteger('day_of_week');
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->foreign('office_id')
                ->references('id')->on('offices')
                ->onDelete('cascade');

            // Unique constraint: one schedule row per office per day
            $table->unique(['office_id', 'day_of_week']);
            $table->index('office_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_schedules');
    }
};
