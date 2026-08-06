<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add presentation_profile to the roles table.
 *
 * Presentation profiles are frontend composition metadata (CLIENT, STAFF,
 * OFFICE, SYSTEM) — they never authorize anything. Built-in roles ship with
 * their predefined profile; custom roles must select one explicitly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', static function (Blueprint $table) {
            $table->string('presentation_profile', 16)
                ->default('CLIENT')
                ->after('description');
        });

        // Built-in roles ship with predefined profiles. Any other (custom)
        // role keeps the CLIENT default until an admin assigns one.
        \Illuminate\Support\Facades\DB::table('roles')
            ->where('guard_name', 'web')
            ->update([
                'presentation_profile' => \Illuminate\Support\Facades\DB::raw(
                    "CASE name
                        WHEN 'system_admin' THEN 'SYSTEM'
                        WHEN 'office_admin' THEN 'OFFICE'
                        WHEN 'service_staff' THEN 'STAFF'
                        WHEN 'client' THEN 'CLIENT'
                        ELSE presentation_profile
                     END"
                ),
            ]);
    }

    public function down(): void
    {
        Schema::table('roles', static function (Blueprint $table) {
            $table->dropColumn('presentation_profile');
        });
    }
};
