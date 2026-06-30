<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Custom notifications table compatible with Laravel's Notifiable trait.
     * The UUID primary key matches Laravel's built-in DatabaseNotification model.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            // UUID matches Laravel's built-in DatabaseNotification PK convention
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            // Fully qualified class name of the notification, e.g. App\Notifications\TicketUpdated
            $table->string('type');
            // Notification payload (message, action URL, entity ref, etc.)
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->index('user_id');
            $table->index('read_at');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
