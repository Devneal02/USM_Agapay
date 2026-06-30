<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        $this->dropRoleCheckConstraints();

        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_role_check CHECK ([role] IN (N'client', N'service_staff', N'office_admin', N'system_admin'))"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        $this->dropRoleCheckConstraints();

        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_role_check CHECK ([role] IN (N'client', N'service_staff', N'system_admin'))"
        );
    }

    private function dropRoleCheckConstraints(): void
    {
        if (DB::connection()->getDriverName() === 'sqlsrv') {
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
    }
};
