<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->char('ticket_id', 26)->nullable()->after('type');
            $table->unsignedBigInteger('message_count')->default(1)->after('ticket_id');

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->index(['user_id', 'type', 'ticket_id'], 'notif_user_type_ticket');
            $table->index('ticket_id');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
            $table->dropIndex('notif_user_type_ticket');
            $table->dropIndex(['ticket_id']);
            $table->dropColumn(['ticket_id', 'message_count']);
        });
    }
};
