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
        if (! $user->can('downloadAttachment', $ticket)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to download this attachment.');
        }
    }
}
