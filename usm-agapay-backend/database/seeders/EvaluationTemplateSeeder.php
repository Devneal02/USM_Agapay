<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Service\Models\Service;

class EvaluationTemplateSeeder extends Seeder
{
    /**
     * Create the default, system-wide evaluation template, its questions,
     * and attach every service to it so all tickets can be evaluated out of
     * the box. Idempotent — safe to run on every seed.
     */
    public function run(): void
    {
        $template = EvaluationTemplate::query()->firstOrCreate(
            ['name' => 'Default Service Evaluation'],
            [
                'office_id' => null, // System-wide default template
                'description' => 'Standard evaluation template for all services',
                'active' => true,
            ],
        );

        $questions = [
            [
                'question_text' => 'How would you rate the overall quality of the service provided?',
                'question_type' => 'five_star',
                'options' => null,
                'sort_order' => 1,
                'required' => true,
            ],
            [
                'question_text' => 'Was the staff courteous and helpful?',
                'question_type' => 'yes_no',
                'options' => null,
                'sort_order' => 2,
                'required' => true,
            ],
            [
                'question_text' => 'My concern was addressed quickly.',
                'question_type' => 'likert',
                'options' => ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'],
                'sort_order' => 3,
                'required' => true,
            ],
            [
                'question_text' => 'Do you have any additional comments or suggestions?',
                'question_type' => 'open_text',
                'options' => null,
                'sort_order' => 4,
                'required' => false,
            ],
        ];

        foreach ($questions as $question) {
            $template->questions()->updateOrCreate(
                ['question_text' => $question['question_text']],
                [
                    'question_type' => $question['question_type'],
                    'options' => $question['options'],
                    'sort_order' => $question['sort_order'],
                    'required' => $question['required'],
                ],
            );
        }

        // Auto-assign every service to the default template.
        Service::query()->update(['evaluation_template_id' => $template->id]);
    }
}
