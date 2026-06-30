<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $clientIds = DB::table('users')->where('role', 'client')->pluck('id')->toArray();
        // Only assign tickets to service_staff, excluding office_admin
        $staffIds = DB::table('users')->where('role', 'service_staff')->pluck('id')->toArray();
        $services = DB::table('services')->get(['id', 'office_id', 'name'])->toArray();

        // Fetch office staff mapping to assign tickets only to staff members in the same office
        $officeStaff = DB::table('office_staff')
            ->join('users', 'office_staff.user_id', '=', 'users.id')
            ->where('users.role', 'service_staff')
            ->select('office_staff.office_id', 'office_staff.user_id')
            ->get()
            ->groupBy('office_id')
            ->map(fn($rows) => $rows->pluck('user_id')->toArray())
            ->toArray();

        $statuses = [
            'submitted', 'open', 'in_progress', 'resolved',
            'waiting_for_evaluation', 'closed', 'cancelled_by_client', 'cancelled_by_office', 'transferred',
        ];

        $ticketTitles = [
            'Cannot access my client portal account',
            'Request for Transcript of Records',
            'Incorrect fee assessment on my billing',
            'Wi-Fi connection issue in the library',
            'Scholarship application question',
            'Lost library card replacement request',
            'Password reset for LMS account',
            'Graduation clearance processing delay',
            'Medical certificate for board exam',
            'Leave application not yet approved',
            'Billing dispute — double charge on tuition',
            'Organization accreditation renewal',
            'Enrollment certificate needed urgently',
            'Software license for research project',
            'IT equipment malfunction in Computer Lab 3',
            'Client disciplinary incident report',
            'Service record request for GSIS update',
            'Book lost report — library fine concern',
            'Network access for new faculty member',
            'Payment receipt not reflected in system',
        ];

        $descriptions = [
            'I have been unable to log into the client portal since last week despite using the correct credentials. I have already tried resetting my password but still encounter the same issue.',
            'I need an official Transcript of Records for my graduate school application. The deadline is next month and I would like to request it as soon as possible.',
            'My tuition assessment appears to have an additional charge that was not in the previous semester. I would like to request a review and correction.',
            'The Wi-Fi in the library reading area has been disconnecting every 10 minutes, making it impossible to complete my research work.',
            'I am a current client and would like to know about the scholarship opportunities available for the next school year and how to apply.',
            'I lost my library card during the intramurals. I would like to request a replacement card as I still have borrowed books.',
            'My Canvas LMS account is locked and I cannot access any of my course materials before the midterm exams.',
            'I submitted my graduation clearance requirements two weeks ago but it is still showing as "pending" in the system.',
            'I need a medical certificate from the Health Services Unit for my upcoming licensure examination.',
            'I submitted a leave application three weeks ago through the online portal but it has not yet been approved or returned.',
            'I noticed a double charge on my tuition billing statement. Two identical charges appear for the same subject. Please investigate.',
            'Our client organization\'s accreditation expired last April. We would like to start the renewal process for the current academic year.',
            'I urgently need a Certificate of Enrollment for my GSIS loan application. Please process at the earliest.',
            'Our research team requires SPSS and MATLAB licenses for data analysis as part of our funded research project.',
            'Three computers in Computer Laboratory 3 are unable to boot. Several clients cannot use them during their scheduled laboratory class.',
            'I would like to formally report an incident of bullying that occurred during our department activity last October 5.',
            'I need my official service record for updating my GSIS records before the end of the year.',
            'I accidentally damaged a borrowed book. I would like to know the process for the replacement or fine payment.',
            'I am a newly hired faculty member and I have not yet been given access credentials for the institutional network.',
            'I paid my miscellaneous fees last Monday but the system still shows a balance. I have attached the receipt for reference.',
        ];

        $ticketRows = [];
        $ticketIds = [];

        $count = 350; // Increased to 350 tickets for more extensive testing

        for ($i = 0; $i < $count; $i++) {
            $service = $services[$i % count($services)];
            $officeId = $service->office_id;
            $serviceId = $service->id;
            $clientId = $clientIds[$i % count($clientIds)];
            $status = $statuses[$i % count($statuses)];

            $createdAt = $now->copy()->subDays(rand(1, 120))->subHours(rand(0, 23));
            $resolvedAt = null;
            $closedAt = null;

            if (in_array($status, ['resolved', 'closed'])) {
                $resolvedAt = $createdAt->copy()->addDays(rand(1, 7));
                if ($status === 'closed') {
                    $closedAt = $resolvedAt->copy()->addDays(rand(1, 3));
                }
            }

            $ulid = (string) Str::ulid();
            $ticketIds[] = $ulid;

            $ticketRows[] = [
                'id' => $ulid,
                'client_id' => $clientId,
                'office_id' => $officeId,
                'service_id' => $serviceId,
                'origin_office_id' => $officeId,
                'current_office_id' => $officeId,
                'title' => $ticketTitles[$i % count($ticketTitles)] . ' (' . ($i + 1) . ')',
                'description' => $descriptions[$i % count($descriptions)],
                'status' => $status,
                'transfer_count' => ($status === 'transferred') ? 1 : 0,
                'resolved_at' => $resolvedAt,
                'closed_at' => $closedAt,
                'cancellation_reason' => in_array($status, ['cancelled_by_client', 'cancelled_by_office'])
                    ? 'Concern resolved through a separate channel.'
                    : null,
                'resolution_note' => in_array($status, ['resolved', 'closed'])
                    ? 'Issue has been verified and resolved. Please check your portal.'
                    : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        foreach (array_chunk($ticketRows, 25) as $chunk) {
            DB::table('tickets')->insert($chunk);
        }

        // ── Ticket Assignments ───────────────────────────────────────────────
        $assignableStatuses = ['in_progress', 'resolved', 'waiting_for_evaluation', 'closed'];
        $claimableStatuses = [];
        $assignmentRows = [];

        foreach ($ticketRows as $ticket) {
            if (in_array($ticket['status'], $assignableStatuses)) {
                $ticketOfficeId = $ticket['office_id'];
                $availableStaff = $officeStaff[$ticketOfficeId] ?? [];
                
                if (empty($availableStaff)) {
                    $assignedStaffId = $staffIds[array_rand($staffIds)];
                } else {
                    $assignedStaffId = $availableStaff[array_rand($availableStaff)];
                }

                $assignmentRows[] = [
                    'ticket_id' => $ticket['id'],
                    'staff_id' => $assignedStaffId,
                    'assigned_by' => $assignedStaffId,
                    'assigned_at' => Carbon::parse($ticket['created_at'])->addHours(rand(1, 12)),
                    'reassigned_at' => null,
                ];
            }
        }

        if (! empty($assignmentRows)) {
            foreach (array_chunk($assignmentRows, 25) as $chunk) {
                DB::table('ticket_assignments')->insert($chunk);
            }
        }

        // ── Ticket Claims ────────────────────────────────────────────────────
        $claimRows = [];

        foreach ($ticketRows as $ticket) {
            if (in_array($ticket['status'], $claimableStatuses)) {
                $ticketOfficeId = $ticket['office_id'];
                $availableStaff = $officeStaff[$ticketOfficeId] ?? [];
                
                if (empty($availableStaff)) {
                    $claimedStaffId = $staffIds[array_rand($staffIds)];
                } else {
                    $claimedStaffId = $availableStaff[array_rand($availableStaff)];
                }

                $claimRows[] = [
                    'ticket_id' => $ticket['id'],
                    'claimed_by' => $claimedStaffId,
                    'claimed_at' => Carbon::parse($ticket['created_at'])->addHours(rand(1, 12)),
                ];
            }
        }

        if (! empty($claimRows)) {
            foreach (array_chunk($claimRows, 25) as $chunk) {
                DB::table('ticket_claims')->insert($chunk);
            }
        }

        // ── Ticket Comments ──────────────────────────────────────────────────
        $commentBodies = [
            'Thank you for submitting your concern. We are currently reviewing your request.',
            'We need additional documents to proceed. Please provide the required information at your earliest convenience.',
            'Your request has been forwarded to the concerned department for action.',
            'We apologize for the delay. We are working to resolve your concern as quickly as possible.',
            'Your concern has been escalated to the supervisor for immediate action.',
            'We have verified the issue on our end and are currently processing the correction.',
            'Please visit the office in person to complete the verification process.',
            'The concern has been noted. Expect a resolution within 3-5 working days.',
        ];

        $commentRows = [];
        $allTickets = array_slice($ticketRows, 0, 150); // comments on first 150 tickets

        foreach ($allTickets as $ticket) {
            $commentCount = rand(1, 3);
            $commentTime = Carbon::parse($ticket['created_at'])->addHours(rand(2, 24));

            for ($c = 0; $c < $commentCount; $c++) {
                $isStaff = ($c % 2 === 0);
                
                if ($isStaff) {
                    $ticketOfficeId = $ticket['office_id'];
                    $availableStaff = $officeStaff[$ticketOfficeId] ?? [];
                    $authorId = empty($availableStaff) 
                        ? $staffIds[array_rand($staffIds)] 
                        : $availableStaff[array_rand($availableStaff)];
                } else {
                    $authorId = $ticket['client_id'];
                }

                $commentRows[] = [
                    'ticket_id' => $ticket['id'],
                    'user_id' => $authorId,
                    'body' => $commentBodies[($c + array_search($ticket['id'], array_column($allTickets, 'id'))) % count($commentBodies)],
                    'created_at' => $commentTime->copy()->addHours($c * 2),
                    'updated_at' => $commentTime->copy()->addHours($c * 2),
                ];
            }
        }

        if (! empty($commentRows)) {
            foreach (array_chunk($commentRows, 25) as $chunk) {
                DB::table('ticket_comments')->insert($chunk);
            }
        }

        // ── Ticket Activities ────────────────────────────────────────────────
        $activityRows = [];

        foreach ($ticketRows as $ticket) {
            $ticketOfficeId = $ticket['office_id'];
            $availableStaff = $officeStaff[$ticketOfficeId] ?? [];
            $officeStaffId = empty($availableStaff)
                ? $staffIds[array_rand($staffIds)]
                : $availableStaff[array_rand($availableStaff)];

            $activityRows[] = [
                'ticket_id' => $ticket['id'],
                'actor_id' => $ticket['client_id'],
                'action' => 'ticket.created',
                'payload' => json_encode(['status' => 'submitted']),
                'created_at' => $ticket['created_at'],
                'updated_at' => $ticket['created_at'],
            ];

            if (! in_array($ticket['status'], ['submitted', 'open'])) {
                $activityRows[] = [
                    'ticket_id' => $ticket['id'],
                    'actor_id' => $officeStaffId,
                    'action' => 'ticket.status_changed',
                    'payload' => json_encode([
                        'old_status' => 'submitted',
                        'new_status' => $ticket['status'],
                    ]),
                    'created_at' => Carbon::parse($ticket['created_at'])->addHours(rand(1, 6)),
                    'updated_at' => Carbon::parse($ticket['created_at'])->addHours(rand(1, 6)),
                ];
            }
        }

        foreach (array_chunk($activityRows, 25) as $chunk) {
            DB::table('ticket_activities')->insert($chunk);
        }

        // ── Ticket Transfers ─────────────────────────────────────────────────
        $transferredTickets = array_filter($ticketRows, fn ($t) => $t['status'] === 'transferred');

        $transferRows = [];
        foreach ($transferredTickets as $ticket) {
            $originOffice = $ticket['origin_office_id'];
            $destinationService = DB::table('services')
                ->where('active', true)
                ->where('office_id', '<>', $originOffice)
                ->first(['id', 'office_id']);

            if ($destinationService) {
                $ticketOfficeId = $ticket['office_id'];
                $availableStaff = $officeStaff[$ticketOfficeId] ?? [];
                $transferredBy = empty($availableStaff)
                    ? $staffIds[array_rand($staffIds)]
                    : $availableStaff[array_rand($availableStaff)];

                $transferRows[] = [
                    'ticket_id' => $ticket['id'],
                    'origin_service_id' => $ticket['service_id'],
                    'origin_office_id' => $originOffice,
                    'destination_service_id' => $destinationService->id,
                    'destination_office_id' => $destinationService->office_id,
                    'transfer_reason' => 'The service requested falls outside the jurisdiction of this office. Transferring to the appropriate department.',
                    'transferred_by' => $transferredBy,
                    'transferred_at' => Carbon::parse($ticket['created_at'])->addHours(rand(4, 48)),
                ];
            }
        }

        if (! empty($transferRows)) {
            foreach (array_chunk($transferRows, 25) as $chunk) {
                DB::table('ticket_transfers')->insert($chunk);
            }
        }

        // ── Ticket Attachments ───────────────────────────────────────────────
        $attachmentRows = [];
        $firstFiftyTickets = array_slice($ticketRows, 0, 75); // attachments on first 75 tickets

        foreach ($firstFiftyTickets as $ticket) {
            $attachmentRows[] = [
                'ticket_id' => $ticket['id'],
                'user_id' => $ticket['client_id'],
                'filename' => Str::uuid().'.pdf',
                'original_name' => 'supporting_document.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => rand(50000, 500000),
                'path' => 'attachments/'.date('Y/m').'/'.Str::uuid().'.pdf',
                'created_at' => $ticket['created_at'],
                'updated_at' => $ticket['created_at'],
            ];
        }

        foreach (array_chunk($attachmentRows, 25) as $chunk) {
            DB::table('ticket_attachments')->insert($chunk);
        }

        // ── ARTA Metrics ─────────────────────────────────────────────────────
        $artaRows = [];

        foreach ($ticketRows as $ticket) {
            $startDate = Carbon::parse($ticket['created_at'])->toDateString();
            $daysAllowed = 7;
            $dueDate = Carbon::parse($startDate)->addDays($daysAllowed)->toDateString();
            $remaining = max(0, Carbon::parse($dueDate)->diffInDays($now, false) * -1);
            $breached = ($remaining <= 0 && ! in_array($ticket['status'], ['resolved', 'closed', 'cancelled_by_client', 'cancelled_by_office']));

            $artaRows[] = [
                'ticket_id' => $ticket['id'],
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'remaining_time' => (int) $remaining,
                'breached' => $breached,
                'warned_at' => $breached ? Carbon::parse($dueDate)->subDay() : null,
            ];
        }

        foreach (array_chunk($artaRows, 25) as $chunk) {
            DB::table('arta_metrics')->insert($chunk);
        }

        // ── Ticket Evaluations (for resolved/closed tickets) ─────────────────
        $resolvedTickets = array_filter($ticketRows, fn ($t) => in_array($t['status'], ['resolved', 'closed']));
        $templateIds = DB::table('evaluation_templates')->pluck('id')->toArray();

        $evaluationRows = [];
        foreach ($resolvedTickets as $ticket) {
            $templateId = $templateIds[array_rand($templateIds)];
            $questions = DB::table('evaluation_questions')->where('template_id', $templateId)->get();

            $answers = [];
            foreach ($questions as $q) {
                $answers[$q->id] = match ($q->question_type) {
                    'five_star' => rand(3, 5),
                    'likert' => rand(2, 5),
                    'yes_no' => ['yes', 'no'][rand(0, 1)],
                    'numeric' => rand(5, 60),
                    'multiple_choice' => 'Process clarity',
                    'multi_select' => ['Physical books', 'E-journals'],
                    'open_text' => 'The service was satisfactory. I appreciate the prompt response.',
                    default => null,
                };
            }

            $evaluationRows[] = [
                'ticket_id' => $ticket['id'],
                'client_id' => $ticket['client_id'],
                'template_id' => $templateId,
                'answers' => json_encode($answers),
                'submitted_at' => Carbon::parse($ticket['resolved_at'] ?? $ticket['created_at'])->addDays(1),
            ];
        }

        if (! empty($evaluationRows)) {
            foreach (array_chunk($evaluationRows, 25) as $chunk) {
                DB::table('ticket_evaluations')->insert($chunk);
            }
        }

    }
}
