<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an index on the `depends_on_id` column of `permission_dependencies`.
 *
 * The existing unique composite index on [permission_id, depends_on_id] efficiently
 * serves forward lookups ("which permissions does X depend on?") but does not help
 * reverse lookups ("which permissions depend on X?"). Reverse lookups are issued by
 * the role-management UI (RoleController::validateDependencies, frontend
 * getDirectDependents) to lock prerequisite permissions when a dependent is selected.
 * Adding a dedicated index on `depends_on_id` accelerates those queries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permission_dependencies', static function (Blueprint $table) {
            $table->index('depends_on_id', 'permission_dependencies_depends_on_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('permission_dependencies', static function (Blueprint $table) {
            $table->dropIndex('permission_dependencies_depends_on_id_index');
        });
    }
};