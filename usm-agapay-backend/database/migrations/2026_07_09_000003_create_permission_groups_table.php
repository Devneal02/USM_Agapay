<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formalizes permission grouping in the database.
 *
 * Previously the role-management UI derived permission groups by splitting the
 * permission slug on "." and mapping the prefix to a hard-coded label table in
 * the Vue component (see RoleManagement.vue). This migration promotes that
 * convention into a first-class, queryable `permission_groups` table and links
 * each permission to its group through an optional, nullable foreign key so
 * existing data and the current prefix-based fallback remain fully functional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_groups', static function (Blueprint $table) {
            $table->id();
            // Stable machine key (e.g. "tickets", "offices"). Matches the slug
            // prefix already used by the frontend fallback grouping.
            $table->string('key')->unique();
            // Human-readable label shown in the role management UI.
            $table->string('name');
            $table->text('description')->nullable();
            // Controls display order in the role management UI.
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('permissions', static function (Blueprint $table) {
            $table->unsignedBigInteger('permission_group_id')->nullable();
            $table->foreign('permission_group_id')
                ->references('id')
                ->on('permission_groups')
                ->onDelete('set null');
            $table->index('permission_group_id', 'permissions_permission_group_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('permissions', static function (Blueprint $table) {
            $table->dropForeign('permissions_permission_group_id_foreign');
            $table->dropIndex('permissions_permission_group_id_index');
            $table->dropColumn('permission_group_id');
        });

        Schema::dropIfExists('permission_groups');
    }
};