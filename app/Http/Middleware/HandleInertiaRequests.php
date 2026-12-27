<?php

namespace App\Http\Middleware;

use App\Models\ContentItem;
use App\Services\MailOutbox;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'contact_success' => fn () => $request->session()->get('contact_success'),
            ],
            // Only the number; the bell loads its list when it is opened
            'unreadNotifications' => fn () => $user ? $user->inAppNotifications()->whereNull('read_at')->count() : 0,
            // Tells the browser to start a mail run (see MailOutbox)
            'mailWaiting' => fn () => app(MailOutbox::class)->waiting()->exists(),
            // Number shown beside "waiting for approval" in the menu
            'pendingReview' => fn () => $user?->hasPermission('content.review')
                ? ContentItem::where('status', ContentItem::STATUS_IN_REVIEW)->count()
                : 0,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'email_notifications_enabled' => $user->email_notifications_enabled,
                    'max_devices' => $user->max_devices,
                    'email_verified_at' => $user->email_verified_at,
                    'two_factor_confirmed_at' => $user->two_factor_confirmed_at,
                    'last_login_at' => $user->last_login_at,
                    'role' => $user->role ? [
                        'id' => $user->role->id,
                        'slug' => $user->role->slug,
                        'name_ar' => $user->role->name_ar,
                        'name_en' => $user->role->name_en,
                    ] : null,
                    'permissions' => $user->effectivePermissions(),
                ] : null,
            ],
        ];
    }
}
