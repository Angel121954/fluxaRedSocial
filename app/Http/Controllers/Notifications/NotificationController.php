<?php

declare(strict_types=1);

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $user->load('profile');
        $profile = $user->profile;

        return view('notifications.index', [
            'profile' => $profile,
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $filter = $request->query('filter', 'all');

        $query = Notification::forUser(Auth::id())->orderBy('created_at', 'desc');

        if ($filter !== 'all') {
            $query->where('type', $filter);
        }

        $notifications = $query->with('fromUser.profile')->paginate(20);

        return response()->json([
            'notifications' => collect($notifications->items())->map(function ($n) {
                $body = $n->body;
                if ($n->fromUser && str_starts_with($body, $n->fromUser->name)) {
                    $body = trim(substr($body, strlen($n->fromUser->name)));
                }

                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'body' => $body,
                    'link' => $n->link,
                    'is_read' => $n->is_read,
                    'created_at' => $n->created_at->toIso8601String(),
                    'from_user' => $n->fromUser ? [
                        'id' => $n->fromUser->id,
                        'name' => $n->fromUser->name,
                        'username' => $n->fromUser->username,
                        'avatar_url' => $n->fromUser->avatar_url,
                    ] : null,
                ];
            }),
            'unread_count' => Notification::unreadCount(Auth::id()),
            'has_more' => $notifications->hasMorePages(),
            'next_page' => $notifications->currentPage() + 1,
        ]);
    }

    public function unread(): JsonResponse
    {
        return response()->json([
            'count' => Notification::unreadCount(Auth::id()),
        ]);
    }

    public function markAsRead(Notification $notification): JsonResponse
    {
        $this->authorize('view', $notification);

        $notification->markAsRead();

        return response()->json(['message' => 'Notificación marcada como leída']);
    }

    public function markAllAsRead(): JsonResponse
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['message' => 'Todas las notificaciones marcadas como leídas']);
    }

    public function destroy(Notification $notification): JsonResponse
    {
        $this->authorize('delete', $notification);

        $notification->delete();

        return response()->json(['success' => true]);
    }
}
