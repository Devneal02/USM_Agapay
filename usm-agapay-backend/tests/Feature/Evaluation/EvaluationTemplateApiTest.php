<?php

namespace Tests\Feature\Evaluation;

use App\Domain\Auth\Models\User;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Office\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EvaluationTemplateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_admin_can_manage_templates_only_in_assigned_office(): void
    {
        $office = $this->createOffice('Registrar', 'REG');
        $otherOffice = $this->createOffice('Other Office', 'OTH');
        $officeAdmin = User::factory()->create(['role' => 'office_admin']);
        $officeAdmin->offices()->attach($office);
        $otherTemplate = EvaluationTemplate::create([
            'office_id' => $otherOffice->id,
            'name' => 'ICT Template',
            'active' => true,
        ]);

        Sanctum::actingAs($officeAdmin);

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

        $this->patchJson("/api/evaluation-templates/{$otherTemplate->id}", [
            'name' => 'Unauthorized update',
        ])->assertForbidden();

        $this->deleteJson("/api/evaluation-templates/{$templateId}")
            ->assertNoContent();

        $this->assertDatabaseHas('evaluation_templates', [
            'id' => $templateId,
            'active' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $officeAdmin->id,
            'action' => 'evaluation_template.archived',
            'entity_type' => 'EvaluationTemplate',
            'entity_id' => (string) $templateId,
        ]);
    }

    public function test_clients_cannot_manage_evaluation_templates(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'client']));

        $this->getJson('/api/evaluation-templates')
            ->assertForbidden();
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
