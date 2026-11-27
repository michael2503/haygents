<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MarkNotificationReadRequest;
use App\Http\Resources\UserNotificationResource;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $query = UserNotification::query()->where('user_id', $user->id);

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        if ($type = $request->query('type')) {
            $query->where('type', trim((string) $type));
        }

        $notifications = $query->latest('id')->paginate($perPage);
        $unreadCount = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $unreadCount,
                'notifications' => UserNotificationResource::collection($notifications),
            ],
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function markRead(MarkNotificationReadRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $query = UserNotification::where('user_id', $user->id)->whereNull('read_at');

        if (!empty($validated['all'])) {
            $updated = $query->update(['read_at' => now()]);
        } elseif (!empty($validated['notification_ids']) && is_array($validated['notification_ids'])) {
            $ids = array_map('intval', $validated['notification_ids']);
            $updated = $query->whereIn('id', $ids)->update(['read_at' => now()]);
        } elseif (!empty($validated['notification_id'])) {
            $updated = $query->where('id', (int) $validated['notification_id'])->update(['read_at' => now()]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Please provide notification_id, notification_ids, or all=true.',
            ], 422);
        }

        $unreadCount = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Notifications marked as read.',
            'data' => [
                'updated_count' => $updated,
                'unread_count' => $unreadCount,
            ],
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();

        $updated = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
            'data' => [
                'updated_count' => $updated,
                'unread_count' => 0,
            ],
        ]);
    }

    public function destroy(Request $request, UserNotification $notification): JsonResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You cannot delete another user\'s notification.',
            ], 403);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted.',
        ]);
    }
}
