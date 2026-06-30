<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            // ULID primary key — 26-char, lexicographically sortable
            $table->ulid('id')->primary();
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('office_id');
            $table->unsignedBigInteger('service_id');
            // Office that originally received the ticket (preserved across transfers)
            $table->unsignedBigInteger('origin_office_id');
            // Office currently holding/processing the ticket
            $table->unsignedBigInteger('current_office_id');
            $table->string('title');
            $table->text('description');
            $table->enum('status', [
                'submitted',
                'open',
                'in_progress',
                'resolved',
                'waiting_for_evaluation',
                'closed',
                'cancelled_by_client',
                'cancelled_by_office',
                'transferred',
            ])->default('submitted');
            $table->unsignedSmallInteger('transfer_count')->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->foreign('client_id')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->foreign('office_id')
                ->references('id')->on('offices')
                ->onDelete('no action');

            $table->foreign('service_id')
                ->references('id')->on('services')
                ->onDelete('no action');

            $table->foreign('origin_office_id')
                ->references('id')->on('offices')
                ->onDelete('no action');

            $table->foreign('current_office_id')
                ->references('id')->on('offices')
                ->onDelete('no action');

            $table->index('client_id');
            $table->index('office_id');
            $table->index('service_id');
            $table->index('current_office_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
