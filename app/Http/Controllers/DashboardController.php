<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\ContentItem;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\TeacherReview;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\DatabaseUpdater;
use App\Services\FinanceService;
use App\Services\SubjectBrowser;
use App\Services\TeacherSubjectList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FinanceService $finance,
        private readonly SubjectBrowser $browser,
        private readonly TeacherSubjectList $subjects,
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

        $canViewFinance = $user->hasPermission('finance.view');
        $financeSummary = $canViewFinance ? $this->finance->summary() : null;

        $canViewUsers = $user->hasPermission('users.view');
        $canViewSubscriptions = $user->hasPermission('subscriptions.view');
        $canViewContent = $user->hasPermission('content.view');
        $contentByStatus = ContentItem::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $canManageSite = $user->hasPermission('landing.manage');

        // null means the person may not see it
        $stats = [
            // Waiting for a decision
            'in_review_content' => $user->hasPermission('content.review') ? (int) $contentByStatus->get(ContentItem::STATUS_IN_REVIEW, 0) : null,
            'pending_devices' => $user->hasPermission('devices.view')
                ? UserDevice::where('status', UserDevice::STATUS_PENDING)->count()
                : null,
            'new_messages' => $canManageSite ? ContactMessage::where('status', ContactMessage::STATUS_NEW)->count() : null,
            'pending_reviews' => $canManageSite ? TeacherReview::where('status', TeacherReview::STATUS_PENDING)->count() : null,
            'pending_invoices' => $financeSummary ? $financeSummary['pending_invoices'] : null,

            // Site numbers
            'total_users' => $canViewUsers ? User::count() : null,
            'active_users' => $canViewUsers ? User::where('is_active', true)->count() : null,
            'active_subscriptions' => $canViewSubscriptions
                ? Subscription::where('status', Subscription::STATUS_ACTIVE)->where('ends_at', '>', now())->count()
                : null,
            'pending_subscriptions' => $canViewSubscriptions
                ? Subscription::where('status', Subscription::STATUS_PENDING)->count()
                : null,
            'net_revenue' => $financeSummary ? $financeSummary['net_revenue'] : null,
            'monthly_revenue' => $financeSummary ? $financeSummary['monthly_revenue'] : null,
            'total_content' => $canViewContent ? (int) $contentByStatus->sum() : null,
            'published_content' => (int) $contentByStatus->get(ContentItem::STATUS_PUBLISHED, 0),
            'draft_content' => $canViewContent ? (int) $contentByStatus->get(ContentItem::STATUS_DRAFT, 0) : null,
        ];

        $recentLogs = $user->hasPermission('activity_logs.view')
            ? ActivityLog::with('actor:id,name,email')->latest('created_at')->limit(6)->get()
            : ActivityLog::where('actor_id', $user->id)->latest('created_at')->limit(6)->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentLogs' => $recentLogs,
            'needsUpdate' => $needsUpdate,
        ]);
    }

    /** A teacher who has no subjects yet goes through the first steps, and comes back to them until they end */
    private function teacherStarts(User $user): bool
    {
        if (! $user->hasTours() || $user->hasSeen(User::START) || ! Schema::hasTable('teacher_subjects')) {
            return false;
        }
        if ($user->hasSeen(User::START_OPEN)) {
            return true;
        }
        // Nothing to choose from until subjects are added to this year
        if ($user->teacherSubjects()->exists() || $this->browser->availableSubjects()->isEmpty()) {
            return false;
        }
        $user->markSeen(User::START_OPEN);

        return true;
    }

    /** The teacher's first page: subscription, subjects, then what is new. */
    private function teacherHome(User $user): Response
    {
        // An admin updates the database after a new version is live; sign-in must work until then
        $hasSubjects = Schema::hasTable('teacher_subjects') && $user->teacherSubjects()->exists();
        $year = $hasSubjects ? $this->browser->currentYear() : null;
        $semester = $year ? $this->browser->currentSemester($this->browser->semesters($year->id)) : null;

        $subjects = $hasSubjects ? $this->subjects->cards($user, $year?->id, $semester?->id) : collect();
        $newest = $this->subjects->newest($user, $subjects);

        return Inertia::render('TeacherHome', [
            'subjects' => $subjects,
            'semester' => $semester,
            'newest' => $newest,
            'bookmarkedIds' => $newest->isEmpty() ? [] : $user->bookmarkedContents()->pluck('content_items.id')->all(),
            'subscriptions' => $user->activeSubscriptions(),
        ]);
    }
}
