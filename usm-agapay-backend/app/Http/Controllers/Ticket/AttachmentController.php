<?php

namespace App\Http\Controllers\Ticket;

use App\Domain\Ticket\Models\Ticket;
use App\Domain\Ticket\Models\TicketAttachment;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AttachmentController extends Controller
{
    public function download(Request $request, Ticket $ticket, TicketAttachment $attachment): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        // Ensure attachment actually belongs to the provided ticket
        if ($attachment->ticket_id !== $ticket->id) {
            abort(Response::HTTP_NOT_FOUND, 'Attachment not found for this ticket.');
        }

        $this->authorizeDownload($request->user(), $ticket);

        $disk = config('filesystems.default', 'local');
        if (!Storage::disk($disk)->exists($attachment->path)) {
            abort(Response::HTTP_NOT_FOUND, 'File not found on the server.');
        }

        return Storage::disk($disk)->download(
            $attachment->path,
            $attachment->original_name
        );
    }

    private function authorizeDownload($user, Ticket $ticket): void
    {
        // System Admins have global access
        if ($user->role === 'system_admin') {
            return;
        }

        // Office Admins can access if ticket is currently in their office
        if ($user->role === 'office_admin') {
            $officeIds = collect($user->offices)->pluck('id')->toArray();
            if (in_array($ticket->current_office_id, $officeIds)) {
                return;
            }
        }

        // Service Staff can access if actively assigned or claimed
        if ($user->role === 'service_staff') {
            if ($ticket->assignment && (int) $ticket->assignment->staff_id === (int) $user->id) {
                return;
            }
            if ($ticket->claim && (int) $ticket->claim->claimed_by === (int) $user->id) {
                return;
            }
        }

        // Clients can access their own tickets
        if ($user->role === 'client') {
            if ((int) $ticket->client_id === (int) $user->id) {
                return;
            }
        }

        abort(Response::HTTP_FORBIDDEN, 'You do not have permission to download this attachment.');
    }
}
