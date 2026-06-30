<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            // One active assignment per ticket (unique constraint)
            $table->char('ticket_id', 26)->unique();
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('assigned_by');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('reassigned_at')->nullable();

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->foreign('staff_id')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->foreign('assigned_by')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->index('ticket_id');
            $table->index('staff_id');
            $table->index('assigned_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_assignments');
    }
};
