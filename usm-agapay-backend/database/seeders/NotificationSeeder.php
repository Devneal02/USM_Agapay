<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $now     = Carbon::now();
        $users   = DB::table('users')->pluck('id')->toArray();
        $tickets = DB::table('tickets')->get(['id', 'title', 'status', 'client_id'])->toArray();

        $notificationTypes = [
            'App\\Notifications\\TicketSubmitted',
            'App\\Notifications\\TicketClaimed',
            'App\\Notifications\\TicketStatusUpdated',
            'App\\Notifications\\TicketTransferred',
            'App\\Notifications\\TicketResolved',
            'App\\Notifications\\EvaluationPrompt',
            'App\\Notifications\\TicketCommentAdded',
        ];

        $rows = [];

        foreach ($tickets as $i => $ticket) {
            // Notify client about their own ticket
            $type     = $notificationTypes[$i % count($notificationTypes)];
            $readAt   = ($i % 3 === 0) ? $now->copy()->subHours(rand(1, 48)) : null;

            $rows[] = [
                'id'         => (string) Str::uuid(),
                'user_id'    => $ticket->client_id,
                'type'       => $type,
                'data'       => json_encode([
                    'ticket_id'    => $ticket->id,
                    'ticket_title' => $ticket->title,
                    'message'      => $this->messageFor($type, $ticket->title),
                    'action_url'   => "/tickets/{$ticket->id}",
                ]),
                'read_at'    => $readAt,
                'created_at' => $now->copy()->subDays(rand(0, 30)),
                'updated_at' => $now->copy()->subDays(rand(0, 30)),
            ];
        }

        // Extra unread notifications for admin
        $adminId = DB::table('users')->where('role', 'system_admin')->value('id');
        $rows[] = [
            'id'         => (string) Str::uuid(),
            'user_id'    => $adminId,
            'type'       => 'App\\Notifications\\SystemAlert',
            'data'       => json_encode([
                'message'    => 'Monthly SLA compliance report is ready for review.',
                'action_url' => '/reports',
            ]),
            'read_at'    => null,
            'created_at' => $now->copy()->subDays(1),
            'updated_at' => $now->copy()->subDays(1),
        ];

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('notifications')->insert($chunk);
        }
    }

    private function messageFor(string $type, string $ticketTitle): string
    {
        return match (true) {
            str_contains($type, 'Submitted')     => "Your ticket \"{$ticketTitle}\" has been successfully submitted.",
            str_contains($type, 'Claimed')       => "Your ticket \"{$ticketTitle}\" has been claimed by a staff member.",
            str_contains($type, 'StatusUpdated') => "The status of your ticket \"{$ticketTitle}\" has been updated.",
            str_contains($type, 'Transferred')   => "Your ticket \"{$ticketTitle}\" has been transferred to another office.",
            str_contains($type, 'Resolved')      => "Your ticket \"{$ticketTitle}\" has been marked as resolved.",
            str_contains($type, 'Evaluation')    => "Please rate your experience for ticket \"{$ticketTitle}\".",
            str_contains($type, 'Comment')       => "A new comment was added to your ticket \"{$ticketTitle}\".",
            default                              => "You have a new notification regarding \"{$ticketTitle}\".",
        };
    }
}
