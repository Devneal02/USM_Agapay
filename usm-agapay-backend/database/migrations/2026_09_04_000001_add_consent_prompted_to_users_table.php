<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track whether the user has already been through their first-time
     * consent (signup) flow. Once true, the consent gate never prompts
     * again — even on later logins or when a new document version is
     * published.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('consent_prompted')->default(false);
        });

        // Existing accounts predate the signup-consent flow, so mark them as
        // already handled to avoid nagging them on their next login.
        if (DB::getDriverName() !== 'sqlsrv') {
            DB::statement('UPDATE users SET consent_prompted = 1');
        } else {
            DB::statement('UPDATE users SET [consent_prompted] = 1');
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('consent_prompted');
        });
    }
};
