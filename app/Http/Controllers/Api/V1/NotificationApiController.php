<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InAppNotification;
use App\Models\NotificationBroadcast;
use App\Services\ManualNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function __construct(private readonly ManualNotificationService $notifications) {}

    public function myNotifications(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->inAppNotifications()->whereNull('read_at')->count(),
            'notifications' => $user->inAppNotifications()->latest()->paginate(20),
        ]);
    }

    public function markRead(Request $request, InAppNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $notification->update(['read_at' => now()]);

        return response()->json(['message' => 'Marked as read.']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->inAppNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    public function broadcasts(): JsonResponse
    {
        return response()->json(
            NotificationBroadcast::with(['sender:id,name', 'targetRole:id,name_ar,name_en', 'targetUser:id,name,email'])
                ->latest()
                ->paginate(15)
        );
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:2000'],
            'type' => ['required', 'in:info,success,warning,danger'],
            'channel' => ['required', 'in:site,email,both'],
            'target_type' => ['required', 'in:all,role,user'],
            'target_role_id' => ['nullable', 'required_if:target_type,role', 'exists:roles,id'],
            'target_user_id' => ['nullable', 'required_if:target_type,user', 'exists:users,id'],
            'action_url' => ['nullable', 'string', 'max:255'],
        ]);

        $broadcast = $this->notifications->send($data, $request->user(), $request);

        return response()->json(['broadcast' => $broadcast], 201);
    }
}
