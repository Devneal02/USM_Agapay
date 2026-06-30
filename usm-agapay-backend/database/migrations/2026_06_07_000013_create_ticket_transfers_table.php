<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_transfers', function (Blueprint $table) {
            $table->id();
            $table->char('ticket_id', 26);
            $table->unsignedBigInteger('origin_service_id');
            $table->unsignedBigInteger('origin_office_id');
            $table->unsignedBigInteger('destination_service_id');
            $table->unsignedBigInteger('destination_office_id');
            $table->text('transfer_reason');
            $table->unsignedBigInteger('transferred_by');
            $table->timestamp('transferred_at')->useCurrent();

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->foreign('origin_service_id')
                ->references('id')->on('services')
                ->onDelete('no action');

            $table->foreign('origin_office_id')
                ->references('id')->on('offices')
                ->onDelete('no action');

            $table->foreign('destination_service_id')
                ->references('id')->on('services')
                ->onDelete('no action');

            $table->foreign('destination_office_id')
                ->references('id')->on('offices')
                ->onDelete('no action');

            $table->foreign('transferred_by')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->index('ticket_id');
            $table->index('origin_service_id');
            $table->index('origin_office_id');
            $table->index('destination_service_id');
            $table->index('destination_office_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_transfers');
    }
};
