<?php

namespace App\Http\Controllers;

use App\Models\InAppNotification;
use App\Models\NotificationBroadcast;
use App\Models\Role;
use App\Models\User;
use App\Services\ManualNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(private readonly ManualNotificationService $notifications) {}

    public function index(): Response
    {
        return Inertia::render('Notifications/Index', [
            'roles' => Role::all(['id', 'slug', 'name_ar', 'name_en']),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'broadcasts' => NotificationBroadcast::with([
                'sender:id,name',
                'targetRole:id,name_ar,name_en',
                'targetUser:id,name,email',
            ])->latest()->paginate(15),
        ]);
    }

    public function send(Request $request): RedirectResponse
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

        return back()->with(
            'success',
            app()->getLocale() === 'ar'
                ? "تم إرسال الإشعار بنجاح إلى {$broadcast->recipients_count} مستخدم."
                : "Notification sent successfully to {$broadcast->recipients_count} user(s)."
        );
    }

    public function markRead(Request $request, InAppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->inAppNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }
}
