<?php

return [

    /*
    |--------------------------------------------------------------------------
    | System Administrator (non-Google login)
    |--------------------------------------------------------------------------
    |
    | Credentials used by the SystemAdminSeeder to create or keep the built-in
    | system_admin account. The dedicated POST /api/admin/login endpoint then
    | authenticates against the existing Spatie `system_admin` role.
    |
    | Keep these values in .env — never commit real credentials. The seeder
    | skips silently (with a console warning) when either value is empty.
    |
    */

    'email' => env('SYSTEM_ADMIN_EMAIL'),
    'password' => env('SYSTEM_ADMIN_PASSWORD'),
    'name' => env('SYSTEM_ADMIN_NAME', 'System Administrator'),
];
