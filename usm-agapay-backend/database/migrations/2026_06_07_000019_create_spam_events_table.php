<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spam_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->enum('event_type', [
                'flood_warning',    // Too many submissions in short window
                'duplicate',        // Near-identical ticket submitted again
                'content',          // Inappropriate content detected
                'behavior',         // Abusive behavior reported
            ]);
            // Positive delta = spam score increase, negative = reduction
            $table->smallInteger('spam_score_delta')->default(0);
            $table->json('metadata')->nullable();   // Context: ticket_id, rule, etc.
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->index('user_id');
            $table->index('event_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_events');
    }
};
