<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permission_dependencies', static function (Blueprint $table) {
            $table->string('type', 20)->default('required')->after('depends_on_id');
            $table->string('group_key', 50)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('permission_dependencies', static function (Blueprint $table) {
            $table->dropColumn(['type', 'group_key']);
        });
    }
};
