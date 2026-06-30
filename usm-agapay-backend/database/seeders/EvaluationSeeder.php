<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class EvaluationSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $officeIds = DB::table('offices')->pluck('id')->toArray();

        // ── Evaluation Templates ─────────────────────────────────────────────
        $templates = [
            [
                'office_id'   => $officeIds[0] ?? null,  // Registrar
                'name'        => 'Registrar Service Evaluation',
                'description' => 'Evaluate the quality of service from the Registrar\'s Office.',
                'active'      => true,
            ],
            [
                'office_id'   => $officeIds[1] ?? null,  // ICT
                'name'        => 'IT Support Satisfaction Survey',
                'description' => 'Share your experience with ITS helpdesk support.',
                'active'      => true,
            ],
        ];

        DB::table('evaluation_templates')->insert(array_map(fn ($t) => array_merge($t, [
            'created_at' => $now,
            'updated_at' => $now,
        ]), $templates));

        $templateIds = DB::table('evaluation_templates')->pluck('id')->toArray();

        // ── Evaluation Questions per template ────────────────────────────────
        $questionSets = [
            // Template 0: Registrar
            [
                ['question_text' => 'How satisfied are you with the overall service you received?', 'question_type' => 'five_star',        'options' => null,                                                                       'sort_order' => 1, 'required' => true],
                ['question_text' => 'The staff was courteous and professional.',                    'question_type' => 'likert',            'options' => null,                                                                       'sort_order' => 2, 'required' => true],
                ['question_text' => 'Your request was handled within an acceptable timeframe.',     'question_type' => 'yes_no',            'options' => null,                                                                       'sort_order' => 3, 'required' => true],
                ['question_text' => 'What could we improve?',                                       'question_type' => 'multiple_choice',   'options' => json_encode(['Waiting time', 'Staff attitude', 'Process clarity', 'Facilities', 'Nothing — excellent service!']), 'sort_order' => 4, 'required' => false],
                ['question_text' => 'Additional comments or suggestions.',                          'question_type' => 'open_text',         'options' => null,                                                                       'sort_order' => 5, 'required' => false],
            ],
            // Template 1: ICT
            [
                ['question_text' => 'Overall satisfaction with IT support.',                       'question_type' => 'five_star',         'options' => null,                                                                       'sort_order' => 1, 'required' => true],
                ['question_text' => 'The technician resolved your issue effectively.',             'question_type' => 'likert',            'options' => null,                                                                       'sort_order' => 2, 'required' => true],
                ['question_text' => 'What type of issue was resolved?',                           'question_type' => 'multiple_choice',   'options' => json_encode(['Network / Wi-Fi', 'Account / Password', 'Software', 'Hardware', 'System Access', 'Other']), 'sort_order' => 3, 'required' => true],
                ['question_text' => 'Was the resolution time acceptable?',                        'question_type' => 'yes_no',            'options' => null,                                                                       'sort_order' => 4, 'required' => true],
                ['question_text' => 'Any additional comments?',                                   'question_type' => 'open_text',         'options' => null,                                                                       'sort_order' => 5, 'required' => false],
            ],
        ];

        $questionRows = [];
        foreach ($questionSets as $tIdx => $questions) {
            if (!isset($templateIds[$tIdx])) continue;
            foreach ($questions as $q) {
                $questionRows[] = array_merge($q, [
                    'template_id' => $templateIds[$tIdx],
                ]);
            }
        }

        DB::table('evaluation_questions')->insert($questionRows);
    }
}
