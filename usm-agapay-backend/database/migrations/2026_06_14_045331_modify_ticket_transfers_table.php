<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ticket_transfers') || Schema::hasColumn('ticket_transfers', 'origin_service_id')) {
            return;
        }

        Schema::table('ticket_transfers', function (Blueprint $table) {
            $table->dropForeign(['from_office_id']);
            $table->dropForeign(['to_office_id']);
        });

        Schema::table('ticket_transfers', function (Blueprint $table) {
            $table->renameColumn('from_office_id', 'origin_office_id');
            $table->renameColumn('to_office_id', 'destination_office_id');
        });

        Schema::table('ticket_transfers', function (Blueprint $table) {
            $table->unsignedBigInteger('origin_service_id')->nullable()->after('ticket_id');
            $table->unsignedBigInteger('destination_service_id')->nullable()->after('origin_office_id');

            $table->foreign('origin_office_id')->references('id')->on('offices')->onDelete('no action');
            $table->foreign('destination_office_id')->references('id')->on('offices')->onDelete('no action');
            $table->foreign('origin_service_id')->references('id')->on('services')->onDelete('no action');
            $table->foreign('destination_service_id')->references('id')->on('services')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('ticket_transfers') || ! Schema::hasColumn('ticket_transfers', 'origin_service_id')) {
            return;
        }

        Schema::table('ticket_transfers', function (Blueprint $table) {
            $table->dropForeign(['origin_office_id']);
            $table->dropForeign(['destination_office_id']);
            $table->dropForeign(['origin_service_id']);
            $table->dropForeign(['destination_service_id']);

            $table->dropColumn('origin_service_id');
            $table->dropColumn('destination_service_id');
        });

        Schema::table('ticket_transfers', function (Blueprint $table) {
            $table->renameColumn('origin_office_id', 'from_office_id');
            $table->renameColumn('destination_office_id', 'to_office_id');
        });

        Schema::table('ticket_transfers', function (Blueprint $table) {
            $table->foreign('from_office_id')->references('id')->on('offices')->onDelete('no action');
            $table->foreign('to_office_id')->references('id')->on('offices')->onDelete('no action');
        });
    }
};
