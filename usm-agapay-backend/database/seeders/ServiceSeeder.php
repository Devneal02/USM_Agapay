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

        $officeIds    = DB::table('offices')->pluck('id', 'code');
        $templateIds  = DB::table('evaluation_templates')->pluck('id')->toArray();

        $services = [
            // ── Admission and Records Office ─────────────────────────────────
            [
                'office_id'              => $officeIds['ARO'],
                'name'                   => 'Transcript of Records (TOR) Request',
                'description'            => 'Official transcript for employment, further studies, or other purposes.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[0] ?? null,
            ],
            [
                'office_id'              => $officeIds['ARO'],
                'name'                   => 'Certificate of Enrollment',
                'description'            => 'Confirms current enrollment status for scholarship or loan applications.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'low',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[0] ?? null,
            ],
            [
                'office_id'              => $officeIds['ARO'],
                'name'                   => 'Graduation Clearance',
                'description'            => 'Required clearance for graduating clients to be included in the commencement ceremony.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'high',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[0] ?? null,
            ],
            // ── Information and Communications Technology Office ─────────────
            [
                'office_id'              => $officeIds['ICTO'],
                'name'                   => 'Account & Password Reset',
                'description'            => 'Reset or recover institutional email, portal, or learning management system accounts.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[1] ?? null,
            ],
            [
                'office_id'              => $officeIds['ICTO'],
                'name'                   => 'Network / Wi-Fi Access Request',
                'description'            => 'Request Wi-Fi credentials or report network connectivity problems.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[1] ?? null,
            ],
            [
                'office_id'              => $officeIds['ICTO'],
                'name'                   => 'Software License Request',
                'description'            => 'Request institutional software licenses for academic use.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'low',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[1] ?? null,
            ],
        ];

        foreach ($services as $service) {
            DB::table('services')->updateOrInsert(
                ['office_id' => $service['office_id'], 'name' => $service['name']],
                array_merge($service, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
            );
        }
    }
}
