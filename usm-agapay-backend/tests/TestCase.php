<?php

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seed the baseline roles/permissions for every feature test.
     *
     * The app relies on Spatie roles/permissions that are normally installed
     * by RolePermissionSeeder. Without them, UserObserver's role sync is a
     * no-op and every `permission:`/`role:` middleware check throws
     * PermissionDoesNotExist or denies access, so the whole suite produces
     * false 403/500 failures. RefreshDatabase migrates but never seeds, so we
     * seed the permission baseline here inside the per-test transaction.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $this->seed(RolePermissionSeeder::class);
        }
    }

    /**
     * Force the test environment into $_ENV/$_SERVER before the app boots.
     *
     * PHPUnit 12 applies <php><env> entries via putenv() only, while Laravel's
     * Env reads from $_ENV/$_SERVER. Without this, tests resolve the real
     * (SQL Server) connection from .env and RefreshDatabase would wipe data.
     *
     * DB is pinned to the dedicated test database as a safety net so the
     * suite can never touch the production database.
     */
    public function createApplication(): Application
    {
        $_ENV['APP_ENV'] = 'testing';
        $_SERVER['APP_ENV'] = 'testing';
        putenv('APP_ENV=testing');

        $_ENV['DB_CONNECTION'] = 'sqlsrv';
        $_SERVER['DB_CONNECTION'] = 'sqlsrv';
        putenv('DB_CONNECTION=sqlsrv');

        $_ENV['DB_DATABASE'] = 'USM_Agapay_Test';
        $_SERVER['DB_DATABASE'] = 'USM_Agapay_Test';
        putenv('DB_DATABASE=USM_Agapay_Test');

        $_ENV['DB_URL'] = '';
        $_SERVER['DB_URL'] = '';
        putenv('DB_URL=');

        return parent::createApplication();
    }
}
