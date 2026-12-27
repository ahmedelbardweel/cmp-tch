<?php

namespace App\Http\Controllers;

use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\Role;
use App\Models\TeacherSubject;
use App\Models\User;
use App\Services\PrivateFileStorage;
use App\Services\SubjectBrowser;
use App\Services\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class TeacherLibraryController extends Controller
{
    public function __construct(
        private readonly SubscriptionAccessService $access,
        private readonly PrivateFileStorage $files,
        private readonly SubjectBrowser $browser,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->input('search', ''));
        $browse = $this->browser->browse($request, publishedOnly: true);
        $results = $search !== '' ? $this->browser->search($search, publishedOnly: true) : collect();

        $mine = $user->teacherSubjects()
            ->with(['grade:id,educational_stage_id,name_ar,name_en', 'subject:id,name_ar,name_en', 'track:id,name_ar,name_en'])
            ->get();
        $choosing = $request->boolean('choose') || ($mine->isEmpty() && ! $browse['curriculum'] && $search === '' && ! $browse['place']['grade_id']);

        return Inertia::render('Library/Index', [
            ...$browse,
            'files' => $this->markDownloadable($user, collect($browse['files'])),
            'search' => $search,
            'results' => $this->markDownloadable($user, $results),
            'mySubjects' => $this->mySubjects($mine, $browse['place']),
            'choosing' => $choosing,
            'available' => $choosing ? $this->availableSubjects() : [],
            'contentTypes' => ContentType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'bookmarkedIds' => $user->bookmarkedContents()->pluck('content_items.id')->all(),
            'hasActiveSubscription' => $this->canDownloadAttachments($user),
        ]);
    }

    /** Replace the teacher's own list of subjects. */
    public function saveSubjects(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subjects' => ['present', 'array', 'max:60'],
            'subjects.*.grade_id' => ['required', 'integer', 'exists:grades,id'],
            'subjects.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'subjects.*.academic_track_id' => ['nullable', 'integer', 'exists:academic_tracks,id'],
        ]);

        $rows = collect($data['subjects'])
            ->map(fn ($row) => [
                'grade_id' => (int) $row['grade_id'],
                'subject_id' => (int) $row['subject_id'],
                'academic_track_id' => ($row['academic_track_id'] ?? null) ?: null,
            ])
            ->unique(fn ($row) => implode('-', $row));

        DB::transaction(function () use ($request, $rows) {
            $request->user()->teacherSubjects()->delete();
            $request->user()->teacherSubjects()->createMany($rows->all());
        });

        return redirect()->route('library.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حفظ موادك.' : 'Your subjects were saved.');
    }

    public function show(Request $request, ContentItem $contentItem): Response
    {
        $user = $request->user();

        if ($contentItem->status !== ContentItem::STATUS_PUBLISHED && ! $this->isStaff($user)) {
            abort(404);
        }

        $contentItem->load([
            'academicYear:id,name_ar,name_en',
            'stage:id,name_ar,name_en',
            'grade:id,name_ar,name_en',
            'track:id,name_ar,name_en',
            'semester:id,name_ar,name_en',
            'subject:id,name_ar,name_en,code',
            'unit:id,curriculum_id,title_ar,title_en',
            'lesson.objectives',
            'contentType:id,name_ar,name_en',
            'questionType:id,name_ar,name_en',
            'difficultyLevel:id,name_ar,name_en',
            'attachments:id,content_item_id,original_name,extension,file_size,mime_type',
        ]);

        return Inertia::render('Library/Show', [
            'item' => $contentItem,
            'backUrl' => ($id = $this->browser->curriculumIdFor($contentItem))
                ? route('library.index', ['curriculum_id' => $id])
                : route('library.index'),
            'isBookmarked' => $user->bookmarkedContents()->where('content_items.id', $contentItem->id)->exists(),
            'hasActiveSubscription' => $this->canDownloadAttachments($user),
            'itemAccess' => $this->access->checkContentScope($user, $contentItem),
            'accessSummary' => $this->access->summaryForUser($user),
        ]);
    }

    public function bookmarks(Request $request): Response
    {
        $user = $request->user();

        $items = $user->bookmarkedContents()
            ->where('status', ContentItem::STATUS_PUBLISHED)
            ->with([
                'stage:id,name_ar,name_en',
                'grade:id,name_ar,name_en',
                'semester:id,name_ar,name_en',
                'subject:id,name_ar,name_en',
                'unit:id,title_ar,title_en',
                'lesson:id,title_ar,title_en',
                'contentType:id,name_ar,name_en',
                'attachments:id,content_item_id,original_name,extension,file_size',
            ])
            ->latest('content_bookmarks.created_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Library/Bookmarks', [
            'items' => $items,
            'hasActiveSubscription' => $this->canDownloadAttachments($user),
        ]);
    }

    public function toggleBookmark(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $user = $request->user();

        if ($contentItem->status !== ContentItem::STATUS_PUBLISHED && ! $this->isStaff($user)) {
            abort(404);
        }

        $exists = $user->bookmarkedContents()->where('content_items.id', $contentItem->id)->exists();

        if ($exists) {
            $user->bookmarkedContents()->detach($contentItem->id);
            $msg = app()->getLocale() === 'ar' ? 'تمت الإزالة من المفضلة.' : 'Removed from favorites.';
        } else {
            $user->bookmarkedContents()->syncWithoutDetaching([$contentItem->id]);
            $msg = app()->getLocale() === 'ar' ? 'تمت الإضافة إلى المفضلة.' : 'Added to favorites.';
        }

        return back()->with('success', $msg);
    }

    public function downloadAttachment(Request $request, ContentAttachment $attachment): SymfonyResponse
    {
        $user = $request->user();
        $attachment->load('contentItem');

        if (! $attachment->contentItem || ($attachment->contentItem->status !== ContentItem::STATUS_PUBLISHED && ! $this->isStaff($user))) {
            abort(404);
        }

        $check = $this->access->checkAttachmentDownload($user, $attachment);
        if (! $check['allowed']) {
            return redirect('/subscriptions')->with('error', $check['message']);
        }

        abort_unless($this->files->exists($attachment->file_path), 404);

        $this->access->recordDownload($user, $attachment);

        return $this->files->response($attachment->file_path, $attachment->original_name);
    }

    /**
     * The teacher's list with the page and number of files of each subject in the chosen semester.
     *
     * @param  Collection<int, TeacherSubject>  $mine
     * @param  array<string, ?int>  $place
     */
    private function mySubjects(Collection $mine, array $place): Collection
    {
        $curricula = $mine->isEmpty() || ! $place['semester_id'] ? collect() : Curriculum::query()
            ->where('academic_year_id', $place['year_id'])
            ->where('semester_id', $place['semester_id'])
            ->whereIn('grade_id', $mine->pluck('grade_id')->unique()->all())
            ->whereIn('subject_id', $mine->pluck('subject_id')->unique()->all())
            ->get();
        $this->browser->countFiles($curricula, publishedOnly: true);

        return $mine
            ->map(function (TeacherSubject $row) use ($curricula) {
                $curriculum = $curricula->first(fn ($c) => $c->grade_id === $row->grade_id
                    && $c->subject_id === $row->subject_id
                    && $c->academic_track_id === $row->academic_track_id);

                return [
                    ...$row->only(['id', 'grade_id', 'subject_id', 'academic_track_id', 'grade', 'subject', 'track']),
                    'curriculum_id' => $curriculum?->id,
                    'files_count' => $curriculum?->files_count ?? 0,
                ];
            })
            ->values();
    }

    /** Every grade, subject and track taught in the current year, once each. */
    private function availableSubjects(): Collection
    {
        $year = $this->browser->currentYear();

        return $year ? Curriculum::query()
            ->where('academic_year_id', $year->id)
            ->with(['subject:id,name_ar,name_en', 'track:id,name_ar,name_en'])
            ->get(['id', 'grade_id', 'subject_id', 'academic_track_id'])
            ->unique(fn ($c) => "{$c->grade_id}-{$c->subject_id}-{$c->academic_track_id}")
            ->sortBy(fn ($c) => $c->subject?->name_ar)
            ->values() : collect();
    }

    /** Lets the page show a download button or a subscribe button without asking about each file. */
    private function markDownloadable(User $user, Collection $items): Collection
    {
        $isStaff = $this->isStaff($user);
        $plan = $isStaff || $items->isEmpty() ? null : $user->activeSubscription()?->plan;

        return $items->each(fn (ContentItem $item) => $item->setAttribute(
            'can_download',
            $isStaff || ($plan !== null && $plan->allowsContentItem($item)),
        ));
    }

    private function isStaff(User $user): bool
    {
        return $user->isAdmin() || $user->hasRole(Role::CONTENT_MANAGER);
    }

    private function canDownloadAttachments(User $user): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $user->activeSubscription() !== null;
    }
}
