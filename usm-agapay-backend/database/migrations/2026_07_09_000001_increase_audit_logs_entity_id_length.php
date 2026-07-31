<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite is dynamically typed and rebuilds indexes implicitly,
        // so the length increase is a no-op there.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('DROP INDEX audit_logs_entity_type_entity_id_index ON audit_logs');
        DB::statement('DROP INDEX audit_logs_entity_id_index ON audit_logs');

        DB::statement('ALTER TABLE audit_logs ALTER COLUMN entity_id VARCHAR(36) NOT NULL');

        DB::statement('CREATE INDEX audit_logs_entity_id_index ON audit_logs (entity_id)');
        DB::statement('CREATE INDEX audit_logs_entity_type_entity_id_index ON audit_logs (entity_type, entity_id)');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('DROP INDEX audit_logs_entity_type_entity_id_index ON audit_logs');
        DB::statement('DROP INDEX audit_logs_entity_id_index ON audit_logs');

        DB::statement('ALTER TABLE audit_logs ALTER COLUMN entity_id VARCHAR(26) NOT NULL');

        DB::statement('CREATE INDEX audit_logs_entity_id_index ON audit_logs (entity_id)');
        DB::statement('CREATE INDEX audit_logs_entity_type_entity_id_index ON audit_logs (entity_type, entity_id)');
    }
};
