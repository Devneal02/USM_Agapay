<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('office_flags', function (Blueprint $table) {
            $table->boolean('cancelled_at_client_request')->default(false)->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('office_flags', function (Blueprint $table) {
            $table->dropColumn('cancelled_at_client_request');
        });
    }
};
