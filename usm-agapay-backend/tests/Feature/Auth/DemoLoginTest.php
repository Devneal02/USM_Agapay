<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_issues_token_for_valid_role(): void
    {
        $this->postJson('/api/auth/demo', ['role' => 'office_admin_1'])
            ->assertOk()
            ->assertJsonPath('user.role', 'office_admin')
            ->assertJsonPath('credentials.email', 'aro.admin@email.test')
            ->assertJsonPath('credentials.password', 'password')
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'status', 'offices'],
            ]);
    }

    public function test_demo_login_rejects_invalid_role(): void
    {
        $this->postJson('/api/auth/demo', ['role' => 'office_admin'])
            ->assertStatus(422);
    }
}
