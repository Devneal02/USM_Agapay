<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Allow the denormalised `users.role` column to hold any Spatie role slug.
 *
 * Phase 2.3 (dynamic role management) lets administrators create custom roles
 * and assign them to users. The `role` column was previously constrained to
 * the four built-in slugs (enum CHECK on SQLite, explicit CHECK on SQL Server),
 * which rejected custom role slugs at the database level. This migration widens
 * the column to a plain string (matching the `roles.name` format) and drops the
 * CHECK constraints on both drivers.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->prepareRoleColumnChange();

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 63)->default('client')->change();
        });

        $this->restoreRoleColumnSupport();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            $this->prepareRoleColumnChange();

            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 63)->default('client')->change();
            });

            $this->restoreRoleColumnSupport();

            DB::statement(
                "ALTER TABLE users ADD CONSTRAINT users_role_check CHECK ([role] IN (N'client', N'service_staff', N'office_admin', N'system_admin'))"
            );

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['client', 'service_staff', 'office_admin', 'system_admin'])
                ->default('client')
                ->change();
        });
    }

    /**
     * SQL Server cannot ALTER a column that an index or CHECK constraint
     * depends on, so drop both before widening/narrowing the column.
     * SQLite/PostgreSQL rebuild the table on `change()` and handle this
     * themselves.
     */
    private function prepareRoleColumnChange(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        $this->dropRoleIndex();
        $this->dropRoleCheckConstraints();
    }

    /**
     * Recreate the `users.role` lookup index dropped in prepare().
     */
    private function restoreRoleColumnSupport(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->index('role');
        });
    }

    /**
     * Drop any CHECK constraint bound to the `users.role` column so the
     * column can be widened. SQL Server names the constraint explicitly
     * (users_role_check); SQLite/PostgreSQL constraints are dropped by the
     * table rebuild Laravel performs on `change()`.
     */
    private function dropRoleCheckConstraints(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        $constraint = DB::selectOne("
            SELECT cc.name
            FROM sys.check_constraints cc
            JOIN sys.columns c ON cc.parent_object_id = c.object_id AND cc.parent_column_id = c.column_id
            WHERE cc.parent_object_id = OBJECT_ID('users')
            AND c.name = 'role'
        ");

        if ($constraint) {
            DB::statement("ALTER TABLE users DROP CONSTRAINT {$constraint->name}");
        }
    }

    /**
     * Drop the `users.role` index so SQL Server will allow the column to be
     * altered. The index is recreated by restoreRoleColumnSupport().
     */
    private function dropRoleIndex(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        $index = DB::selectOne("
            SELECT i.name
            FROM sys.indexes i
            JOIN sys.columns c ON i.object_id = c.object_id
            JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id AND ic.column_id = c.column_id
            WHERE i.object_id = OBJECT_ID('users')
            AND c.name = 'role'
            AND i.name NOT LIKE '%_unique'
        ");

        if ($index) {
            DB::statement("DROP INDEX {$index->name} ON users");
        }
    }
};
