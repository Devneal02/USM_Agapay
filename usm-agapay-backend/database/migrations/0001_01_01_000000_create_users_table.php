<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Replaces the default Laravel users table with the full USM Agapay schema.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('google_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            // Identifier fields — only one should be filled per user type

            // Nullable for OAuth-only users who never set a password
            $table->string('password')->nullable();
            $table->rememberToken();
            // Quick-access role classification (detailed permissions via roles table)
            $table->enum('role', ['client', 'service_staff', 'office_admin', 'system_admin'])->default('client');
            $table->enum('status', ['active', 'warning', 'suspended', 'disabled'])->default('active');
            $table->unsignedSmallInteger('spam_score')->default(0);
            $table->timestamps();

            // Indexes for common query patterns
            $table->index('role');
            $table->index('status');
            $table->index('spam_score');

            // Unique constraints for non-SQL Server
            if (DB::getDriverName() !== 'sqlsrv') {
                $table->unique('google_id');

            }
        });

        // Filtered unique indexes for SQL Server to handle nullable unique columns
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('CREATE UNIQUE NONCLUSTERED INDEX users_google_id_unique ON users(google_id) WHERE google_id IS NOT NULL');

        }
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
