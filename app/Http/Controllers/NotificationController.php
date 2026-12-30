<?php

namespace App\Http\Controllers;

use App\Models\InAppNotification;
use App\Models\NotificationBroadcast;
use App\Models\Role;
use App\Models\User;
use App\Services\MailOutbox;
use App\Services\ManualNotificationService;
use App\Support\SiteLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class NotificationController extends Controller
{
    public function __construct(private readonly ManualNotificationService $notifications) {}

    public function index(MailOutbox $outbox): Response
    {
        return Inertia::render('Notifications/Index', [
            // How many people each choice reaches
            'roles' => Role::withCount(['users as people' => fn ($q) => $q->where('is_active', true)])->get(['id', 'slug', 'name_ar', 'name_en']),
            'everyone' => User::where('is_active', true)->count(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'broadcasts' => NotificationBroadcast::with([
                'sender:id,name',
                'targetRole:id,name_ar,name_en',
                'targetUser:id,name,email',
            ])->latest()->paginate(15),
            'mail' => $outbox->status(),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(ManualNotificationService::rules());

        $broadcast = $this->notifications->send($data, $request->user(), $request);

        return back()->with(
            'success',
            match ($broadcast->channel) {
                'site' => app()->getLocale() === 'ar'
                    ? "وصل الإشعار إلى {$broadcast->recipients_count} مستخدم داخل الموقع."
                    : "The notification reached {$broadcast->recipients_count} user(s) on the site.",
                default => app()->getLocale() === 'ar'
                    ? "تم الإرسال إلى {$broadcast->recipients_count} مستخدم. رسائل البريد تخرج الآن تباعًا، ويمكنك متابعة عملك."
                    : "Sent to {$broadcast->recipients_count} user(s). The emails are going out now, and you can carry on working.",
            }
        );
    }

    /** Everything this person was told, newest first. */
    public function mine(Request $request): Response
    {
        $unreadOnly = $request->boolean('unread');

        return Inertia::render('Notifications/Mine', [
            'items' => $request->user()->inAppNotifications()
                ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
                ->latest('id')
                ->paginate(20, InAppNotification::LIST_COLUMNS)
                ->withQueryString(),
            'unreadOnly' => $unreadOnly,
        ]);
    }

    /** For the bell. */
    public function latest(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->inAppNotifications()->whereNull('read_at')->count(),
            'items' => $user->inAppNotifications()->latest('id')->limit(8)->get(InAppNotification::LIST_COLUMNS),
        ]);
    }

    /** Marks it as read and goes where it points. */
    public function open(Request $request, InAppNotification $notification): HttpResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markAsRead();
        $link = SiteLink::clean($notification->action_url);

        return match (true) {
            $link === null => redirect()->route('my-notifications.index'),
            str_starts_with($link, '/') => redirect($link),
            default => Inertia::location($link),
        };
    }

    public function markRead(Request $request, InAppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markAsRead();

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
