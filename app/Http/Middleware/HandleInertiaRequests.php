<?php

namespace App\Http\Middleware;

use App\Models\ContentItem;
use App\Models\Role;
use App\Models\Subscription;
use App\Services\MailOutbox;
use App\Support\SiteNav;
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
                // Id of what was just added, so the list it was added from can choose it
                'added' => fn () => $request->session()->get('added'),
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
            // A teacher without a subscription sees where they stand at the top of every page
            'freeAccount' => fn () => (bool) $user?->hasRole(Role::TEACHER)
                && ! $user->hasPermission('content.view')
                && ! $user->subscriptions()->where('status', Subscription::STATUS_ACTIVE)->where('ends_at', '>', now())->exists(),
            // Tours this person has not finished yet; null means they cannot be shown at all
            'tours' => fn () => $user?->hasTours() ? $user->unseenTours() : null,
            'siteNav' => fn () => $request->routeIs('home', 'students.*', 'store.index', 'store.show', 'store.orders.show', 'news.index', 'news.show') ? SiteNav::get() : null,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar_url' => $user->avatarUrl(),
                    'can_add_avatar' => array_key_exists('avatar_path', $user->getAttributes()),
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
