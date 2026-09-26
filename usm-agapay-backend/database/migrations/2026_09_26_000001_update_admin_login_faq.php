<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_ANSWER = 'Visit the USM Agapay login page and click "Sign in with Google" to authenticate using your USM Google account. If you are a System Administrator, you can use the dedicated admin login at /admin/login with your username and password.';

    private const NEW_ANSWER = 'Visit the USM Agapay login page and click "Sign in with Google" using the Google account registered with Agapay. System administrators use the same Google sign-in page; their assigned role opens the System dashboard. Contact your deployment administrator if the first administrator account has not been created.';

    public function up(): void
    {
        // Update only the obsolete seeded answer; preserve administrator edits.
        DB::table('faqs')->where('answer', self::OLD_ANSWER)->update(['answer' => self::NEW_ANSWER, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('faqs')->where('answer', self::NEW_ANSWER)->update(['answer' => self::OLD_ANSWER, 'updated_at' => now()]);
    }
};
