<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_demo_login_issues_token_and_syncs_roles(): void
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

        $this->assertDatabaseHas('users', ['email' => 'aro.admin@email.test', 'role' => 'office_admin']);
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => \Spatie\Permission\Models\Role::where('name', 'office_admin')->value('id'),
            'model_type' => \App\Domain\Auth\Models\User::class,
        ]);
    }
}
