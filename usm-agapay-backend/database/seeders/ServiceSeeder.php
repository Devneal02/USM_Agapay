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
            // ── Registrar's Office ───────────────────────────────────────────
            [
                'office_id'              => $officeIds['REG'],
                'name'                   => 'Transcript of Records (TOR) Request',
                'description'            => 'Official transcript for employment, further studies, or other purposes.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[0] ?? null,
            ],
            [
                'office_id'              => $officeIds['REG'],
                'name'                   => 'Certificate of Enrollment',
                'description'            => 'Confirms current enrollment status for scholarship or loan applications.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'low',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[0] ?? null,
            ],
            [
                'office_id'              => $officeIds['REG'],
                'name'                   => 'Graduation Clearance',
                'description'            => 'Required clearance for graduating clients to be included in the commencement ceremony.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'high',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[0] ?? null,
            ],
            // ── Office of Client Affairs ────────────────────────────────────
            [
                'office_id'              => $officeIds['OSA'],
                'name'                   => 'Scholarship Application',
                'description'            => 'Apply for institutional or government scholarships administered by OSA.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'high',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[1] ?? null,
            ],
            [
                'office_id'              => $officeIds['OSA'],
                'name'                   => 'Client Disciplinary Concern',
                'description'            => 'Report or respond to disciplinary incidents involving clients.',
                'arta_classification'    => 'highly_technical',
                'priority_level'         => 'critical',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[1] ?? null,
            ],
            [
                'office_id'              => $officeIds['OSA'],
                'name'                   => 'Organization Accreditation',
                'description'            => 'Process for client organizations to obtain or renew their official accreditation.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[1] ?? null,
            ],
            // ── Finance & Accounting Office ──────────────────────────────────
            [
                'office_id'              => $officeIds['FAO'],
                'name'                   => 'Tuition Fee Assessment',
                'description'            => 'Review and clarification of tuition and miscellaneous fees.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[2] ?? null,
            ],
            [
                'office_id'              => $officeIds['FAO'],
                'name'                   => 'Payment Dispute',
                'description'            => 'Contest a payment charge or request a billing adjustment.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'high',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[2] ?? null,
            ],
            // ── Information Technology Services ──────────────────────────────
            [
                'office_id'              => $officeIds['ITS'],
                'name'                   => 'Account & Password Reset',
                'description'            => 'Reset or recover institutional email, portal, or learning management system accounts.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[3] ?? null,
            ],
            [
                'office_id'              => $officeIds['ITS'],
                'name'                   => 'Network / Wi-Fi Access Request',
                'description'            => 'Request Wi-Fi credentials or report network connectivity problems.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[3] ?? null,
            ],
            [
                'office_id'              => $officeIds['ITS'],
                'name'                   => 'Software License Request',
                'description'            => 'Request institutional software licenses for academic use.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'low',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[3] ?? null,
            ],
            // ── Library Services ─────────────────────────────────────────────
            [
                'office_id'              => $officeIds['LIB'],
                'name'                   => 'Library Card Application',
                'description'            => 'Apply for a new or replacement library card.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'low',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[4] ?? null,
            ],
            [
                'office_id'              => $officeIds['LIB'],
                'name'                   => 'Book Lost/Damaged Report',
                'description'            => 'Report a lost or damaged library material and process replacement.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => $templateIds[4] ?? null,
            ],
            // ── Health Services ───────────────────────────────────────────────
            [
                'office_id'              => $officeIds['HSU'],
                'name'                   => 'Medical Certificate Request',
                'description'            => 'Request a medical certificate for school, employment, or other purposes.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => null,
            ],
            // ── HRMO ──────────────────────────────────────────────────────────
            [
                'office_id'              => $officeIds['HRMO'],
                'name'                   => 'Leave Application',
                'description'            => 'Submit and track employee leave requests.',
                'arta_classification'    => 'simple',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => null,
            ],
            [
                'office_id'              => $officeIds['HRMO'],
                'name'                   => 'Service Record Request',
                'description'            => 'Request an official service record for government or employment purposes.',
                'arta_classification'    => 'complex',
                'priority_level'         => 'medium',
                'active'                 => true,
                'evaluation_template_id' => null,
            ],
        ];

        DB::table('services')->insert(array_map(fn ($s) => array_merge($s, [
            'created_at' => $now,
            'updated_at' => $now,
        ]), $services));
    }
}
