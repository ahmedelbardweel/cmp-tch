<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\ContentItem;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\TeacherReview;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\DatabaseUpdater;
use App\Services\DashboardNumbers;
use App\Services\SubjectBrowser;
use App\Services\TeacherSubjectList;
use App\Services\VisitNumbers;
use App\Support\SchemaReady;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardNumbers $numbers,
        private readonly SubjectBrowser $browser,
        private readonly TeacherSubjectList $subjects,
        private readonly VisitNumbers $visits,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole(Role::TEACHER) && ! $user->hasPermission('content.view')) {
            return $this->teacherStarts($user) ? to_route('start') : $this->teacherHome($user);
        }

        // The database comes first: the setup steps wait until it is up to date
        $needsUpdate = $user->isAdmin() && app(DatabaseUpdater::class)->pending() !== [];
        if (! $needsUpdate && $user->needsSetup()) {
            return to_route('setup');
        }

        $canManageSite = $user->hasPermission('landing.manage');

        // null means the person may not see it
        $stats = [
            // Waiting for a decision
            'in_review_content' => $user->hasPermission('content.review') ? ContentItem::where('status', ContentItem::STATUS_IN_REVIEW)->count() : null,
            'pending_devices' => $user->hasPermission('devices.view')
                ? UserDevice::where('status', UserDevice::STATUS_PENDING)->count()
                : null,
            'new_messages' => $canManageSite ? ContactMessage::where('status', ContactMessage::STATUS_NEW)->count() : null,
            'pending_reviews' => $canManageSite ? TeacherReview::where('status', TeacherReview::STATUS_PENDING)->count() : null,
            'pending_invoices' => $user->hasPermission('finance.view') ? Invoice::where('status', Invoice::STATUS_PENDING)->count() : null,

            // Beside the numbers of the period
            'total_users' => $user->hasPermission('users.view') ? User::count() : null,
            'active_subscriptions' => $user->hasPermission('subscriptions.view')
                ? Subscription::where('status', Subscription::STATUS_ACTIVE)->where('ends_at', '>', now())->count()
                : null,
            'published_content' => ContentItem::where('status', ContentItem::STATUS_PUBLISHED)->count(),
        ];

        $recentLogs = $user->hasPermission('activity_logs.view')
            ? ActivityLog::with('actor:id,name,email')->latest('created_at')->limit(6)->get()
            : ActivityLog::where('actor_id', $user->id)->latest('created_at')->limit(6)->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'numbers' => $this->numbers->for($user, in_array($request->query('period'), array_keys(DashboardNumbers::PERIODS), true) ? $request->query('period') : 'year'),
            'visits' => $user->hasPermission('users.view') && SchemaReady::table('site_visits') ? $this->visits->today() : null,
            'recentLogs' => $recentLogs,
            'needsUpdate' => $needsUpdate,
        ]);
    }

    /** A teacher who has no subjects yet goes through the first steps, and comes back to them until they end */
    private function teacherStarts(User $user): bool
    {
        if (! $user->hasTours() || $user->hasSeen(User::START) || ! SchemaReady::table('teacher_subjects')) {
            return false;
        }
        if ($user->hasSeen(User::START_OPEN)) {
            return true;
        }
        // Nothing to choose from until subjects are added to this year
        if ($user->teacherSubjects->isNotEmpty() || $this->browser->availableSubjects()->isEmpty()) {
            return false;
        }
        $user->markSeen(User::START_OPEN);

        return true;
    }

    /** The teacher's first page: subscription, then subjects. */
    private function teacherHome(User $user): Response
    {
        // An admin updates the database after a new version is live; sign-in must work until then
        $hasSubjects = SchemaReady::table('teacher_subjects') && $user->teacherSubjects->isNotEmpty();
        $year = $hasSubjects ? $this->browser->currentYear() : null;
        $semester = $year ? $this->browser->currentSemester($this->browser->semesters($year->id)) : null;

        $subjects = $hasSubjects ? $this->subjects->cards($user, $year?->id, $semester?->id) : collect();

        $subscriptions = $user->activeSubscriptions();

        return Inertia::render('TeacherHome', [
            'subjects' => $subjects,
            'semester' => $semester,
            'subscriptions' => $subscriptions,
            // The same as on every page, without asking the database again
            'freeAccount' => $subscriptions->isEmpty(),
        ]);
    }
}
