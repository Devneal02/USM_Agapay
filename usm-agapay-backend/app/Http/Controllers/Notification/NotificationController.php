<?php

namespace App\Http\Controllers\Notification;

use App\Domain\Notification\Models\Notification;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Notification::class, 'id');
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 50);
        $user = $request->user();

        $query = Notification::query()
            ->where('user_id', $user->id);

        if (! $user->can('arta.view') && ! $user->hasAnyPermission(['tickets.open', 'tickets.resolve'])) {
            $query->whereNotIn('type', ['arta.warning', 'arta.breached', 'ticket.arta_warning', 'ticket.arta_breached']);
        }

        $notifications = $query->latest()
            ->paginate($perPage)
            ->through(fn (Notification $n) => $this->payload($n));

        return response()->json($notifications);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = Notification::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'data' => $this->payload($notification->refresh()),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => __('Notifications marked as read.'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'ticket_id' => $notification->ticket_id,
            'message_count' => $notification->message_count,
            'data' => $notification->data,
            'read_at' => $notification->read_at?->toISOString(),
            'created_at' => $notification->created_at?->toISOString(),
        ];
    }
}
