<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->char('ticket_id', 26);
            $table->unsignedBigInteger('user_id');
            $table->string('filename');            // Stored filename (UUID-based)
            $table->string('original_name');        // Original upload filename
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('path');                // Relative storage path
            $table->timestamps();

            $table->foreign('ticket_id')
                ->references('id')->on('tickets')
                ->onDelete('cascade');

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('no action');

            $table->index('ticket_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_attachments');
    }
};
