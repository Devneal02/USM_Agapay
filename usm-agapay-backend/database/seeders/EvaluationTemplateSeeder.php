<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Domain\Evaluation\Models\EvaluationTemplate;
use App\Domain\Evaluation\Models\EvaluationQuestion;

class EvaluationTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $template = EvaluationTemplate::create([
            'office_id' => null, // Default system-wide template
            'name' => 'Default Service Evaluation',
            'description' => 'Standard evaluation template for all services',
            'active' => true,
        ]);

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
                'question_text' => 'How quickly was your concern addressed?',
                'question_type' => 'likert',
                'options' => json_encode(['Very Slow', 'Slow', 'Neutral', 'Fast', 'Very Fast']),
                'sort_order' => 3,
                'required' => true,
            ],
            [
                'question_text' => 'Do you have any additional comments or suggestions?',
                'question_type' => 'open_text',
                'options' => null,
                'sort_order' => 4,
                'required' => false,
            ]
        ];

        foreach ($questions as $q) {
            $template->questions()->create($q);
        }
    }
}
