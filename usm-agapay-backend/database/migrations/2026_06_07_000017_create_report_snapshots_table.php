<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_snapshots', function (Blueprint $table) {
            $table->id();
            // e.g. 'office', 'service', 'ticket', 'evaluation', 'arta'
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id');
            $table->date('snapshot_date');
            // Full denormalized stats payload for the entity on that date
            $table->json('data');
            $table->timestamps();

            $table->index('entity_type');
            $table->index('entity_id');
            $table->index('snapshot_date');
            $table->index(['entity_type', 'entity_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_snapshots');
    }
};
