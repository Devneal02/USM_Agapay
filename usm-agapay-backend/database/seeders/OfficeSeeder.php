<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class OfficeSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // ── Offices ──────────────────────────────────────────────────────────
        $offices = [
            [
                'name'              => 'Registrar\'s Office',
                'code'              => 'REG',
                'description'       => 'Handles client enrollment, academic records, official transcripts, and graduation clearances.',
                'active'            => true,
                'performance_score' => 95,
                'flag_count'        => 1,
            ],
            [
                'name'              => 'Office of Client Affairs',
                'code'              => 'OSA',
                'description'       => 'Oversees client welfare, discipline, scholarships, and extracurricular activities.',
                'active'            => true,
                'performance_score' => 92,
                'flag_count'        => 2,
            ],
            [
                'name'              => 'Finance & Accounting Office',
                'code'              => 'FAO',
                'description'       => 'Manages client fees, payments, billing, and financial aid disbursement.',
                'active'            => true,
                'performance_score' => 88,
                'flag_count'        => 3,
            ],
            [
                'name'              => 'Information Technology Services',
                'code'              => 'ITS',
                'description'       => 'Provides IT support, network access, system accounts, and software licenses.',
                'active'            => true,
                'performance_score' => 97,
                'flag_count'        => 0,
            ],
            [
                'name'              => 'Library Services',
                'code'              => 'LIB',
                'description'       => 'Manages library cards, book loans, research access, and resource availability.',
                'active'            => true,
                'performance_score' => 100,
                'flag_count'        => 0,
            ],
            [
                'name'              => 'Health Services Unit',
                'code'              => 'HSU',
                'description'       => 'Provides medical consultations, health certificates, and wellness programs.',
                'active'            => true,
                'performance_score' => 90,
                'flag_count'        => 2,
            ],
            [
                'name'              => 'Human Resources Management Office',
                'code'              => 'HRMO',
                'description'       => 'Handles employee hiring, records, leave requests, and personnel concerns.',
                'active'            => true,
                'performance_score' => 85,
                'flag_count'        => 4,
            ],
            [
                'name'              => 'Campus Security Office',
                'code'              => 'CSO',
                'description'       => 'Manages campus security, lost and found, and gate clearances.',
                'active'            => false,
                'performance_score' => 78,
                'flag_count'        => 6,
            ],
        ];

        foreach ($offices as $office) {
            DB::table('offices')->updateOrInsert(
                ['code' => $office['code']],
                array_merge($office, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        // ── Office Schedules (Mon–Sat open, Sun closed) ──────────────────────
        $officeIds = DB::table('offices')->pluck('id');

        $scheduleRows = [];
        foreach ($officeIds as $officeId) {
            for ($day = 0; $day <= 6; $day++) {
                $isSunday = ($day === 0);
                $isSaturday = ($day === 6);

                $scheduleRows[] = [
                    'office_id'   => $officeId,
                    'day_of_week' => $day,
                    'open_time'   => $isSunday ? null : '08:00:00',
                    'close_time'  => $isSunday ? null : ($isSaturday ? '12:00:00' : '17:00:00'),
                    'is_closed'   => $isSunday,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }

        DB::table('office_schedules')->insert($scheduleRows);
    }
}
