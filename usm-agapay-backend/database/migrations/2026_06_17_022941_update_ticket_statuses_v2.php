<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Sqlite check
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->dropCheckConstraint();
        }

        // 1. Update existing data to new statuses
        DB::table('tickets')->where('status', 'waiting_for_assignment')->update(['status' => 'submitted']);
        DB::table('tickets')->where('status', 'waiting_for_claim')->update(['status' => 'submitted']);
        DB::table('tickets')->where('status', 'claimed')->update(['status' => 'open']);
        DB::table('tickets')->where('status', 'assigned')->update(['status' => 'in_progress']);
        DB::table('tickets')->where('status', 'pending_client_response')->update(['status' => 'in_progress']);
        DB::table('tickets')->where('status', 'waiting_for_client_response')->update(['status' => 'in_progress']);


        // Recreate with new allowed values
        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("
                ALTER TABLE [tickets]
                ADD CONSTRAINT [tickets_status_check]
                CHECK ([status] IN (
                    'submitted',
                    'open',
                    'in_progress',
                    'resolved',
                    'waiting_for_evaluation',
                    'closed',
                    'cancelled_by_client',
                    'cancelled_by_office',
                    'transferred'
                ))
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Can't reliably reverse data mapping, but we can revert the constraint
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        $this->dropCheckConstraint();

        DB::statement("
            ALTER TABLE [tickets]
            ADD CONSTRAINT [tickets_status_check]
            CHECK ([status] IN (
                'submitted',
                'waiting_for_assignment',
                'claimed',
                'assigned',
                'in_progress',
                'pending_client_response',
                'resolved',
                'closed',
                'cancelled_by_client',
                'cancelled_by_office',
                'transferred'
            ))
        ");
    }

    /**
     * Find the CHECK constraint name for the status column.
     */
    private function dropCheckConstraint(): void
    {
        if (DB::connection()->getDriverName() === 'sqlsrv') {
            $constraint = DB::selectOne("
                SELECT cc.name
                FROM sys.check_constraints cc
                JOIN sys.columns c ON cc.parent_object_id = c.object_id AND cc.parent_column_id = c.column_id
                WHERE cc.parent_object_id = OBJECT_ID('tickets')
                AND c.name = 'status'
            ");

            if ($constraint) {
                DB::statement("ALTER TABLE [tickets] DROP CONSTRAINT [{$constraint->name}]");
            }
        }
    }
};
