<?php

namespace App\Http\Middleware;

use App\Models\ProblemReport;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MailOutbox;
use App\Services\TeacherSubjectList;
use App\Support\SchemaReady;
use App\Support\SiteNav;
use App\Support\StoreSwitch;
use Illuminate\Http\Request;
use Inertia\Inertia;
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
            // A teacher without a subscription sees where they stand at the top of every page
            'freeAccount' => fn () => (bool) $user?->hasRole(Role::TEACHER)
                && ! $user->hasPermission('content.view')
                && ! $user->subscriptions()->where('status', Subscription::STATUS_ACTIVE)->where('ends_at', '>', now())->exists(),
            // The teacher's own part of the menu. The browser keeps it from page to page, so it costs nothing after the first one.
            'teacherMenu' => $user?->hasRole(Role::TEACHER) && ! $user->hasPermission('content.view')
                ? Inertia::once(fn () => $this->teacherMenu($user))
                    ->as("teacher-menu-{$user->id}-".(int) StoreSwitch::isOpen())
                    ->until(now()->addMinutes(10))
                    ->fresh($request->session()->has('subjects_saved'))
                : null,
            // The same for those who fill the subjects. Kept too, and read again after anything is saved.
            'staffMenu' => $user?->hasPermission('content.view')
                ? Inertia::once(fn () => ['subjects' => app(TeacherSubjectList::class)->all()])
                    ->as('staff-menu')
                    ->until(now()->addMinutes(10))
                    ->fresh($request->session()->has('success'))
                : null,
            // Tours this person has not finished yet; null means they cannot be shown at all
            'tours' => fn () => $user?->hasTours() ? $user->unseenTours() : null,
            // The three dots on the cards
            'canReport' => fn () => $user !== null && ProblemReport::ready(),
            // Every link to the store follows this
            'storeOpen' => fn () => StoreSwitch::isOpen(),
            'siteNav' => fn () => $request->routeIs('home', 'home.*', 'students.*', 'store.index', 'store.show', 'store.orders.show') ? SiteNav::get() : null,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar_url' => $user->avatarUrl(),
                    'can_add_avatar' => array_key_exists('avatar_path', $user->getAttributes()),
                    'gender' => $user->gender,
                    'can_set_gender' => array_key_exists('gender', $user->getAttributes()),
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

    /** @return array{subjects: mixed, has_purchases: bool} */
    private function teacherMenu(User $user): array
    {
        return [
            'subjects' => $user->relationLoaded('teacherSubjects') || SchemaReady::table('teacher_subjects') ? app(TeacherSubjectList::class)->links($user) : [],
            // What was bought stays within reach when the store is hidden
            'has_purchases' => ! StoreSwitch::isOpen() && StoreOrder::where('user_id', $user->id)->orWhere('buyer_email', $user->email)->exists(),
        ];
    }
}
