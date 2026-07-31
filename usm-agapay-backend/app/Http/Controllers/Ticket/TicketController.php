<?php

namespace App\Http\Controllers\Ticket;

use App\Domain\Ticket\Services\TicketService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\CancelTicketRequest;
use App\Http\Requests\Ticket\ClaimTicketRequest;
use App\Http\Requests\Ticket\IndexTicketRequest;
use App\Http\Requests\Ticket\ResolveTicketRequest;
use App\Http\Requests\Ticket\StoreTicketAttachmentRequest;
use App\Http\Requests\Ticket\StoreTicketCommentRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\TicketNoteRequest;
use App\Http\Traits\QueryFilterTrait;
use App\Http\Resources\Ticket\TicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    use QueryFilterTrait;

    // Note: $this->authorizeResource() is intentionally NOT used here.
    // Ticket routes use {ticket} as a string UUID parameter (not implicit
    // model binding), so Gate cannot resolve a policy class for the
    // argument and would deny every request. Row-level visibility
    // (including the "do not leak existence" 404 behavior) is enforced
    // by TicketService::findVisible().
    public function __construct(private readonly TicketService $tickets) {}

    public function index(IndexTicketRequest $request): JsonResponse
    {
        $paginator = $this->tickets->listFor(
            $request->user(),
            $request->validated(),
            $request->statuses(),
            (int) $request->integer('per_page', 15),
        );

        return $this->paginatedResponse($paginator, TicketResource::class);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->tickets->createForClient(
            $request->user(),
            $request->validated(),
        );

        return (new TicketResource($ticket))
            ->response()
            ->setStatusCode(201);
    }

    public function canCreate(Request $request): JsonResponse
    {
        $status = $this->tickets->checkClientCanCreateTicket($request->user());
        return response()->json($status);
    }

    public function newCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $this->tickets->newTicketCount($request->user()),
        ]);
    }

    public function markViewed(Request $request): JsonResponse
    {
        $this->tickets->markTicketsViewed($request->user());

        return response()->json([
            'count' => 0,
            'tickets_last_viewed_at' => $request->user()->tickets_last_viewed_at?->toISOString(),
        ]);
    }

    public function show(Request $request, string $ticket): JsonResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticket);
        $this->tickets->markCommentsAsSeen($request->user(), $ticket);

        return (new TicketResource($ticket))->response();
    }

    public function open(TicketNoteRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->tickets->openTicket(
            $request->user(),
            $ticket,
            $request->validated('note'),
        )))->response();
    }

    public function accept(Request $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->tickets->acceptTicket(
            $request->user(),
            $ticket,
        )))->response();
    }

    public function resolve(ResolveTicketRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->tickets->resolve(
            $request->user(),
            $ticket,
            $request->validated('resolution_note'),
        )))->response();
    }

    public function cancel(CancelTicketRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->tickets->cancel(
            $request->user(),
            $ticket,
            $request->validated('reason'),
            $request->boolean('at_client_request'),
        )))->response();
    }



    public function comment(StoreTicketCommentRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->tickets->addComment(
            $request->user(),
            $ticket,
            $request->validated('body'),
        )))->response();
    }

    public function attach(StoreTicketAttachmentRequest $request, string $ticket): JsonResponse
    {
        return (new TicketResource($this->tickets->addAttachments(
            $request->user(),
            $ticket,
            $request->file('files'),
        )))->response();
    }

    public function downloadAttachment(Request $request, string $ticketId, string $attachmentId): StreamedResponse
    {
        $ticket = $this->tickets->findVisible($request->user(), $ticketId);
        $attachment = $ticket->attachments()->findOrFail($attachmentId);
        
        if (!Storage::disk(config('filesystems.default'))->exists($attachment->path)) {
            abort(404, 'File not found on storage.');
        }
        
        return Storage::disk(config('filesystems.default'))->download($attachment->path, $attachment->original_name);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        // TODO: update a ticket
        return response()->json(['message' => 'Not implemented'], 501);
    }

    public function destroy(Request $request, string $ticket): JsonResponse
    {
        $user = $request->user();
        $model = $this->tickets->findVisible($user, $ticket);

        if ($user->isClient() && $model->client_id !== $user->id) {
            abort(403, 'You can only delete your own tickets.');
        }

        $this->tickets->deleteTicket($model);

        return response()->noContent();
    }
}
