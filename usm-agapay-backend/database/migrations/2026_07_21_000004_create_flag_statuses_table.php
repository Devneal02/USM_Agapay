<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flag_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('flaggable_type');
            $table->unsignedBigInteger('flaggable_id');
            $table->decimal('cancellation_rate', 5, 2)->default(0);
            $table->boolean('is_flagged')->default(false);
            $table->unsignedSmallInteger('window_days')->default(30);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['flaggable_type', 'flaggable_id']);
            $table->index('is_flagged');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flag_statuses');
    }
};
