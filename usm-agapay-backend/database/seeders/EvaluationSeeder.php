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
                'office_id'   => $officeIds[0],  // Registrar
                'name'        => 'Registrar Service Evaluation',
                'description' => 'Evaluate the quality of service from the Registrar\'s Office.',
                'active'      => true,
            ],
            [
                'office_id'   => $officeIds[1],  // OSA
                'name'        => 'Client Affairs Service Evaluation',
                'description' => 'Rate your experience with the Office of Client Affairs.',
                'active'      => true,
            ],
            [
                'office_id'   => $officeIds[2],  // Finance
                'name'        => 'Finance Office Evaluation',
                'description' => 'Evaluate the efficiency and courtesy of Finance & Accounting Office.',
                'active'      => true,
            ],
            [
                'office_id'   => $officeIds[3],  // ITS
                'name'        => 'IT Support Satisfaction Survey',
                'description' => 'Share your experience with ITS helpdesk support.',
                'active'      => true,
            ],
            [
                'office_id'   => $officeIds[4],  // Library
                'name'        => 'Library Services Feedback Form',
                'description' => 'Help us improve library services with your honest feedback.',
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
            // Template 1: OSA
            [
                ['question_text' => 'Rate your overall satisfaction with OSA services.',            'question_type' => 'five_star',         'options' => null,                                                                       'sort_order' => 1, 'required' => true],
                ['question_text' => 'The client affairs officer listened to your concerns.',       'question_type' => 'likert',            'options' => null,                                                                       'sort_order' => 2, 'required' => true],
                ['question_text' => 'Which services did you avail?',                               'question_type' => 'multi_select',      'options' => json_encode(['Scholarship', 'Clearance', 'Certificate', 'Disciplinary concern', 'Other']), 'sort_order' => 3, 'required' => true],
                ['question_text' => 'Would you recommend others to transact at OSA?',              'question_type' => 'yes_no',            'options' => null,                                                                       'sort_order' => 4, 'required' => true],
                ['question_text' => 'Please share any additional feedback.',                       'question_type' => 'open_text',         'options' => null,                                                                       'sort_order' => 5, 'required' => false],
            ],
            // Template 2: Finance
            [
                ['question_text' => 'How would you rate the Finance Office\'s service?',           'question_type' => 'five_star',         'options' => null,                                                                       'sort_order' => 1, 'required' => true],
                ['question_text' => 'The billing process was clear and transparent.',              'question_type' => 'likert',            'options' => null,                                                                       'sort_order' => 2, 'required' => true],
                ['question_text' => 'Were your payments processed correctly on the first attempt?','question_type' => 'yes_no',            'options' => null,                                                                       'sort_order' => 3, 'required' => true],
                ['question_text' => 'How long did you wait to be served? (minutes)',               'question_type' => 'numeric',           'options' => null,                                                                       'sort_order' => 4, 'required' => false],
                ['question_text' => 'Suggestions for the Finance Office.',                         'question_type' => 'open_text',         'options' => null,                                                                       'sort_order' => 5, 'required' => false],
            ],
            // Template 3: ITS
            [
                ['question_text' => 'Overall satisfaction with IT support.',                       'question_type' => 'five_star',         'options' => null,                                                                       'sort_order' => 1, 'required' => true],
                ['question_text' => 'The technician resolved your issue effectively.',             'question_type' => 'likert',            'options' => null,                                                                       'sort_order' => 2, 'required' => true],
                ['question_text' => 'What type of issue was resolved?',                           'question_type' => 'multiple_choice',   'options' => json_encode(['Network / Wi-Fi', 'Account / Password', 'Software', 'Hardware', 'System Access', 'Other']), 'sort_order' => 3, 'required' => true],
                ['question_text' => 'Was the resolution time acceptable?',                        'question_type' => 'yes_no',            'options' => null,                                                                       'sort_order' => 4, 'required' => true],
                ['question_text' => 'Any additional comments?',                                   'question_type' => 'open_text',         'options' => null,                                                                       'sort_order' => 5, 'required' => false],
            ],
            // Template 4: Library
            [
                ['question_text' => 'Rate the helpfulness of the library staff.',                 'question_type' => 'five_star',         'options' => null,                                                                       'sort_order' => 1, 'required' => true],
                ['question_text' => 'Library resources met your research needs.',                  'question_type' => 'likert',            'options' => null,                                                                       'sort_order' => 2, 'required' => true],
                ['question_text' => 'Which resources did you use?',                               'question_type' => 'multi_select',      'options' => json_encode(['Physical books', 'E-journals', 'Thesis repository', 'Computer terminals', 'Study rooms']), 'sort_order' => 3, 'required' => false],
                ['question_text' => 'Were you able to find the materials you needed?',            'question_type' => 'yes_no',            'options' => null,                                                                       'sort_order' => 4, 'required' => true],
                ['question_text' => 'Suggestions to improve library services.',                   'question_type' => 'open_text',         'options' => null,                                                                       'sort_order' => 5, 'required' => false],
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
