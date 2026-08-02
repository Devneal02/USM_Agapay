<?php

namespace Tests\Feature\Evaluation;

use App\Domain\Auth\Models\User;
use App\Domain\Office\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EvaluationTemplateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_manage_evaluation_templates(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        Sanctum::actingAs(User::factory()->create(['role' => 'system_admin']));

        $templateId = $this->postJson('/api/evaluation-templates', [
            'office_id' => $office->id,
            'name' => 'Registrar Service Evaluation',
            'description' => 'Measures service quality.',
            'questions' => [
                [
                    'question_text' => 'How satisfied are you?',
                    'question_type' => 'five_star',
                    'sort_order' => 1,
                    'required' => true,
                ],
                [
                    'question_text' => 'What can we improve?',
                    'question_type' => 'open_text',
                    'sort_order' => 2,
                    'required' => false,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.office.id', $office->id)
            ->assertJsonCount(2, 'data.questions')
            ->json('data.id');

        $this->getJson('/api/evaluation-templates')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $templateId);

        $this->patchJson("/api/evaluation-templates/{$templateId}", [
            'name' => 'Updated Registrar Evaluation',
            'questions' => [
                [
                    'question_text' => 'Rate the service.',
                    'question_type' => 'numeric',
                    'required' => true,
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Registrar Evaluation')
            ->assertJsonCount(1, 'data.questions');

        $this->deleteJson("/api/evaluation-templates/{$templateId}")
            ->assertNoContent();

        $this->assertDatabaseHas('evaluation_templates', [
            'id' => $templateId,
            'active' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'evaluation_template.archived',
            'entity_type' => 'EvaluationTemplate',
            'entity_id' => (string) $templateId,
        ]);
    }

    public function test_office_admin_and_client_cannot_manage_evaluation_templates(): void
    {
        foreach (['office_admin', 'client'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));

            $this->getJson('/api/evaluation-templates')
                ->assertForbidden();

            $this->postJson('/api/evaluation-templates', [
                'office_id' => 1,
                'name' => 'Unauthorized template',
                'questions' => [],
            ])->assertForbidden();
        }
    }

    private function createOffice(string $name, string $code): Office
    {
        return Office::create([
            'name' => $name,
            'code' => $code,
            'description' => "{$name} description.",
            'active' => true,
        ]);
    }
}
