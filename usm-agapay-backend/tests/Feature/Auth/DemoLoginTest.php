<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_demo_login_issues_token_and_seeds_catalog(): void
    {
        $this->postJson('/api/auth/demo', ['role' => 'office_admin'])
            ->assertOk()
            ->assertJsonPath('user.role', 'office_admin')
            ->assertJsonPath('credentials.email', 'qa.office.admin@usm.test')
            ->assertJsonPath('credentials.password', 'password')
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'status', 'offices'],
            ]);

        $this->assertDatabaseHas('offices', ['code' => 'REG']);
        $this->assertDatabaseHas('services', ['name' => 'Transcript of Records Request']);
    }
}
