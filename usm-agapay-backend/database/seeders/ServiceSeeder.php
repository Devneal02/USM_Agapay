<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $officeIds = DB::table('offices')->pluck('id', 'code');

        $services = [
            // ── ARO (4) ──────────────────────────────────────────────
            [
                'office_code'           => 'ARO',
                'name'                  => 'Transcript of Records (TOR) Request',
                'description'           => 'Official transcript for employment, further studies, or other purposes.',
                'arta_classification'   => 'complex',
                'priority_level'        => 'medium',
            ],
            [
                'office_code'           => 'ARO',
                'name'                  => 'Certificate of Enrollment',
                'description'           => 'Confirms current enrollment status for scholarship or loan applications.',
                'arta_classification'   => 'simple',
                'priority_level'        => 'low',
            ],
            [
                'office_code'           => 'ARO',
                'name'                  => 'Graduation Clearance',
                'description'           => 'Required clearance for graduating clients to be included in the commencement ceremony.',
                'arta_classification'   => 'complex',
                'priority_level'        => 'high',
            ],
            [
                'office_code'           => 'ARO',
                'name'                  => 'True Copy of Grades',
                'description'           => 'Certified copy of academic grades for official use.',
                'arta_classification'   => 'simple',
                'priority_level'        => 'medium',
            ],

            [
                'office_code'           => 'ARO',
                'name'                  => 'Diploma Request',
                'description'           => 'Request for a copy of the official diploma upon graduation or as a replacement.',
                'arta_classification'   => 'highly_technical',
                'priority_level'        => 'medium',
            ],
            [
                'office_code'           => 'ARO',
                'name'                  => 'Certificate of Good Moral Character',
                'description'           => 'Certification of the student\'s good disciplinary record.',
                'arta_classification'   => 'simple',
                'priority_level'        => 'low',
            ],

            // ── ICTO (6) ────────────────────────────────────────────
            [
                'office_code'           => 'ICTO',
                'name'                  => 'Account & Password Reset',
                'description'           => 'Reset or recover institutional email, portal, or learning management system accounts.',
                'arta_classification'   => 'simple',
                'priority_level'        => 'medium',
            ],
            [
                'office_code'           => 'ICTO',
                'name'                  => 'Network / Wi-Fi Access Request',
                'description'           => 'Request Wi-Fi credentials or report network connectivity problems.',
                'arta_classification'   => 'simple',
                'priority_level'        => 'medium',
            ],
            [
                'office_code'           => 'ICTO',
                'name'                  => 'Software License Request',
                'description'           => 'Request institutional software licenses for academic use.',
                'arta_classification'   => 'complex',
                'priority_level'        => 'low',
            ],
            [
                'office_code'           => 'ICTO',
                'name'                  => 'Equipment / Hardware Support',
                'description'           => 'Request repair, replacement, or setup of university-owned equipment.',
                'arta_classification'   => 'complex',
                'priority_level'        => 'high',
            ],
            [
                'office_code'           => 'ICTO',
                'name'                  => 'ID Printing and Replacement',
                'description'           => 'Request for new or replacement university identification cards.',
                'arta_classification'   => 'complex',
                'priority_level'        => 'medium',
            ],
            [
                'office_code'           => 'ICTO',
                'name'                  => 'System Feature Request',
                'description'           => 'Request for new features or modifications in existing university systems.',
                'arta_classification'   => 'highly_technical',
                'priority_level'        => 'low',
            ],
        ];

        foreach ($services as $service) {
            $officeId = $officeIds[$service['office_code']] ?? null;
            if (! $officeId) {
                continue;
            }

            DB::table('services')->updateOrInsert(
                ['office_id' => $officeId, 'name' => $service['name']],
                [
                    'description'          => $service['description'],
                    'arta_classification'  => $service['arta_classification'],
                    'priority_level'       => $service['priority_level'],
                    'active'               => true,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
            );
        }
    }
}
