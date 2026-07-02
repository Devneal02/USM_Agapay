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
                'name'              => 'Information and Communications Technology',
                'code'              => 'ICT',
                'description'       => 'Provides IT support, network access, system accounts, and software licenses.',
                'active'            => true,
                'performance_score' => 97,
                'flag_count'        => 0,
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

        foreach ($scheduleRows as $row) {
            DB::table('office_schedules')->updateOrInsert(
                ['office_id' => $row['office_id'], 'day_of_week' => $row['day_of_week']],
                $row,
            );
        }
    }
}
