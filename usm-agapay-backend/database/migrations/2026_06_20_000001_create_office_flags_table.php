<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_flags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('office_id');
            $table->ulid('ticket_id');
            $table->unsignedBigInteger('cancelled_by');
            $table->string('reason');
            $table->timestamps();

            $table->foreign('office_id')
                ->references('id')->on('offices')
                ->onDelete('no action');

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('no action');

            $table->foreign('cancelled_by')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->index('office_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_flags');
    }
};
