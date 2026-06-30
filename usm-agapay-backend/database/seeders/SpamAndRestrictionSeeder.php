<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SpamAndRestrictionSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // Target the two "problem" accounts
        $warnedUser     = DB::table('users')->where('status', 'warning')->first();
        $suspendedUser  = DB::table('users')->where('status', 'suspended')->first();

        if (!$warnedUser || !$suspendedUser) {
            return;
        }

        // ── Spam Events ──────────────────────────────────────────────────────
        $spamRows = [
            // Warned user — flood warnings
            [
                'user_id'          => $warnedUser->id,
                'event_type'       => 'flood_warning',
                'spam_score_delta' => 15,
                'metadata'         => json_encode(['rule' => 'more_than_5_tickets_per_hour', 'count' => 6]),
                'created_at'       => $now->copy()->subDays(30),
            ],
            [
                'user_id'          => $warnedUser->id,
                'event_type'       => 'duplicate',
                'spam_score_delta' => 20,
                'metadata'         => json_encode(['similar_ticket_ids' => ['01HX...', '01HY...']]),
                'created_at'       => $now->copy()->subDays(20),
            ],
            // Suspended user — multiple violations
            [
                'user_id'          => $suspendedUser->id,
                'event_type'       => 'flood_warning',
                'spam_score_delta' => 15,
                'metadata'         => json_encode(['rule' => 'more_than_5_tickets_per_hour', 'count' => 9]),
                'created_at'       => $now->copy()->subDays(60),
            ],
            [
                'user_id'          => $suspendedUser->id,
                'event_type'       => 'content',
                'spam_score_delta' => 25,
                'metadata'         => json_encode(['flagged_words' => ['inappropriate', 'threat'], 'ticket_id' => 'sample']),
                'created_at'       => $now->copy()->subDays(45),
            ],
            [
                'user_id'          => $suspendedUser->id,
                'event_type'       => 'behavior',
                'spam_score_delta' => 35,
                'metadata'         => json_encode(['report_by' => 'service_staff', 'detail' => 'Abusive language in comments']),
                'created_at'       => $now->copy()->subDays(30),
            ],
        ];

        DB::table('spam_events')->insert($spamRows);

        // ── User Restrictions ────────────────────────────────────────────────
        $restrictionRows = [
            [
                'user_id'          => $warnedUser->id,
                'restriction_type' => 'ticket_submission',
                'reason'           => 'User has been warned for submitting duplicate and flood tickets. Ticket submission is temporarily restricted pending review.',
                'lifted_at'        => $now->copy()->addDays(7),  // Still active (future date means not lifted yet)
                'created_at'       => $now->copy()->subDays(5),
            ],
            [
                'user_id'          => $suspendedUser->id,
                'restriction_type' => 'ticket_submission',
                'reason'           => 'User repeatedly violated anti-spam policies and was reported for abusive behavior. Ticket submission suspended indefinitely.',
                'lifted_at'        => null,  // Active, no expiry
                'created_at'       => $now->copy()->subDays(25),
            ],
            [
                'user_id'          => $suspendedUser->id,
                'restriction_type' => 'commenting',
                'reason'           => 'User used abusive language in ticket comments. Commenting privilege suspended.',
                'lifted_at'        => null,
                'created_at'       => $now->copy()->subDays(25),
            ],
        ];

        DB::table('user_restrictions')->insert($restrictionRows);
    }
}
