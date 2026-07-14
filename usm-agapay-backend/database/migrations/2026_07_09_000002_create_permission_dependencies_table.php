<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permission dependency graph.
 *
 * Each row states "permission_id depends on depends_on_id", allowing a single
 * permission to require many prerequisites (one row per prerequisite) and a
 * single prerequisite to be shared by many permissions.
 *
 * Note on the cascade design: SQL Server rejects two `ON DELETE CASCADE`
 * foreign keys that both reference the same parent table ("may cause cycles or
 * multiple cascade paths"). Therefore the outgoing edge (permission_id) cascades
 * — deleting a permission auto-cleans every dependency it owns — while the
 * incoming edge (depends_on_id) uses NO ACTION, which blocks deletion of a
 * permission that other permissions still depend on until those edges are
 * removed first. This is the intended integrity behavior.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_dependencies', static function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('depends_on_id');
            $table->timestamps();

            $table->foreign('permission_id')
                ->references('id')
                ->on('permissions')
                ->cascadeOnDelete();

            $table->foreign('depends_on_id')
                ->references('id')
                ->on('permissions')
                ->noActionOnDelete();

            $table->unique(['permission_id', 'depends_on_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_dependencies');
    }
};
