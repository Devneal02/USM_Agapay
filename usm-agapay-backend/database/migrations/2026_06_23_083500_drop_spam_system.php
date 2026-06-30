<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('spam_events');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_spam_score_index');
            $table->dropColumn('spam_score');
        });
    }

    public function down(): void
    {
        Schema::create('spam_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event_type', 50);
            $table->smallInteger('spam_score_delta');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('spam_score')->default(0);
        });
    }
};
