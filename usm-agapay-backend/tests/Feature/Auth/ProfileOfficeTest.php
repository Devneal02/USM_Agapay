<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileOfficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_profile_includes_assigned_offices(): void
    {
        $user = User::factory()->create([
            'role' => 'service_staff',
        ]);

        $office = Office::create([
            'name' => 'Registrar',
            'code' => 'REG',
            'description' => 'Client records and enrollment services.',
        ]);

        $user->offices()->attach($office);

        Sanctum::actingAs($user);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('offices.0.id', $office->id)
            ->assertJsonPath('offices.0.name', 'Registrar')
            ->assertJsonPath('offices.0.code', 'REG');
    }
}
