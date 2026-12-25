<?php

namespace App\Http\Controllers;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Services\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherLibraryController extends Controller
{
    public function __construct(private readonly SubscriptionAccessService $access) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $years = AcademicYear::where('is_active', true)
            ->withCount('semesters')
            ->orderByDesc('is_current')
            ->latest('id')
            ->get(['id', 'name_ar', 'name_en', 'is_current'])
            ->map(function (AcademicYear $year) {
                $year->setAttribute(
                    'published_items_count',
                    ContentItem::where('academic_year_id', $year->id)
                        ->where('status', ContentItem::STATUS_PUBLISHED)
                        ->count()
                );

                return $year;
            });

        $search = trim((string) $request->input('search', ''));
        $yearId = $request->integer('year_id') ?: null;
        $semesterId = $request->integer('semester_id') ?: null;
        $stageId = $request->integer('stage_id') ?: null;
        $gradeId = $request->integer('grade_id') ?: null;
        $trackId = $request->integer('track_id') ?: null;
        $curriculumId = $request->integer('curriculum_id') ?: null;

        $selectedYear = null;
        $semesters = collect();
        $selectedSemester = null;
        $stages = collect();
        $selectedStage = null;
        $grades = collect();
        $tracks = collect();
        $selectedGrade = null;
        $selectedTrack = null;
        $curricula = collect();
        $selectedCurriculum = null;
        $contentItems = collect();

        if ($search !== '') {
            $contentItems = ContentItem::query()
                ->where('status', ContentItem::STATUS_PUBLISHED)
                ->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"))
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
                ->latest('published_at')
                ->limit(40)
                ->get();
        } else {
            if ($curriculumId) {
                $selectedCurriculum = Curriculum::with([
                    'academicYear:id,name_ar,name_en',
                    'stage:id,name_ar,name_en,has_tracks',
                    'grade:id,name_ar,name_en',
                    'track:id,name_ar,name_en',
                    'semester:id,name_ar,name_en',
                    'subject:id,name_ar,name_en,code',
                    'units.lessons.objectives',
                    'weeklyDistributions.lesson',
                ])->find($curriculumId);

                if ($selectedCurriculum) {
                    $yearId = $selectedCurriculum->academic_year_id;
                    $semesterId = $selectedCurriculum->semester_id;
                    $stageId = $selectedCurriculum->educational_stage_id;
                    $gradeId = $selectedCurriculum->grade_id;
                    $trackId = $selectedCurriculum->academic_track_id;

                    $contentQuery = ContentItem::query()
                        ->where('status', ContentItem::STATUS_PUBLISHED)
                        ->where('academic_year_id', $selectedCurriculum->academic_year_id)
                        ->where('educational_stage_id', $selectedCurriculum->educational_stage_id)
                        ->where('grade_id', $selectedCurriculum->grade_id)
                        ->where('semester_id', $selectedCurriculum->semester_id)
                        ->where('subject_id', $selectedCurriculum->subject_id)
                        ->with([
                            'unit:id,title_ar,title_en',
                            'lesson:id,title_ar,title_en',
                            'contentType:id,name_ar,name_en',
                            'questionType:id,name_ar,name_en',
                            'difficultyLevel:id,name_ar,name_en',
                            'attachments:id,content_item_id,original_name,extension,file_size',
                        ])
                        ->latest('published_at');

                    if ($selectedCurriculum->academic_track_id) {
                        $contentQuery->where(function ($q) use ($selectedCurriculum) {
                            $q->where('academic_track_id', $selectedCurriculum->academic_track_id)
                                ->orWhereNull('academic_track_id');
                        });
                    }

                    $contentItems = $contentQuery->get();
                }
            }

            if ($yearId) {
                $selectedYear = $years->firstWhere('id', $yearId) ?? AcademicYear::find($yearId);
            }

            if ($selectedYear) {
                $semesters = Semester::where('academic_year_id', $selectedYear->id)
                    ->orderBy('sort_order')
                    ->get(['id', 'academic_year_id', 'name_ar', 'name_en'])
                    ->map(function (Semester $sem) use ($selectedYear) {
                        $sem->setAttribute(
                            'published_items_count',
                            ContentItem::where('academic_year_id', $selectedYear->id)
                                ->where('semester_id', $sem->id)
                                ->where('status', ContentItem::STATUS_PUBLISHED)
                                ->count()
                        );

                        return $sem;
                    });
            }

            if ($semesterId && $selectedYear) {
                $selectedSemester = $semesters->firstWhere('id', $semesterId);
            }

            if ($selectedYear && $selectedSemester) {
                $stages = EducationalStage::where('is_active', true)
                    ->withCount('grades')
                    ->orderBy('sort_order')
                    ->get()
                    ->map(function (EducationalStage $stage) use ($selectedYear, $selectedSemester) {
                        $stage->setAttribute(
                            'published_items_count',
                            ContentItem::where('educational_stage_id', $stage->id)
                                ->where('academic_year_id', $selectedYear->id)
                                ->where('semester_id', $selectedSemester->id)
                                ->where('status', ContentItem::STATUS_PUBLISHED)
                                ->count()
                        );

                        return $stage;
                    });
            }

            if ($stageId && $selectedYear && $selectedSemester) {
                $selectedStage = EducationalStage::with(['grades', 'tracks'])->find($stageId);
                if ($selectedStage) {
                    $grades = $selectedStage->grades->map(function (Grade $grade) use ($selectedYear, $selectedSemester) {
                        $grade->setAttribute(
                            'published_items_count',
                            ContentItem::where('grade_id', $grade->id)
                                ->where('academic_year_id', $selectedYear->id)
                                ->where('semester_id', $selectedSemester->id)
                                ->where('status', ContentItem::STATUS_PUBLISHED)
                                ->count()
                        );

                        return $grade;
                    });
                    $tracks = $selectedStage->tracks;
                }
            }

            if ($gradeId) {
                $selectedGrade = Grade::find($gradeId);
            }

            if ($trackId) {
                $selectedTrack = AcademicTrack::find($trackId);
            }

            if ($selectedYear && $selectedSemester && $stageId && $gradeId && ! $selectedCurriculum) {
                $curQuery = Curriculum::query()
                    ->where('academic_year_id', $selectedYear->id)
                    ->where('semester_id', $selectedSemester->id)
                    ->where('educational_stage_id', $stageId)
                    ->where('grade_id', $gradeId)
                    ->with(['subject:id,name_ar,name_en,code', 'semester:id,name_ar,name_en', 'track:id,name_ar,name_en'])
                    ->withCount(['units', 'weeklyDistributions']);

                if ($trackId) {
                    $curQuery->where(function ($q) use ($trackId) {
                        $q->where('academic_track_id', $trackId)->orWhereNull('academic_track_id');
                    });
                }

                $curricula = $curQuery->get()->map(function (Curriculum $cur) {
                    $cur->setAttribute(
                        'published_items_count',
                        ContentItem::where('status', ContentItem::STATUS_PUBLISHED)
                            ->where('academic_year_id', $cur->academic_year_id)
                            ->where('grade_id', $cur->grade_id)
                            ->where('semester_id', $cur->semester_id)
                            ->where('subject_id', $cur->subject_id)
                            ->count()
                    );

                    return $cur;
                });
            }
        }

        return Inertia::render('Library/Index', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'stages' => $stages,
            'selectedStage' => $selectedStage,
            'grades' => $grades,
            'tracks' => $tracks,
            'selectedGrade' => $selectedGrade,
            'selectedTrack' => $selectedTrack,
            'curricula' => $curricula,
            'selectedCurriculum' => $selectedCurriculum,
            'contentItems' => $contentItems,
            'contentTypes' => ContentType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'bookmarkedIds' => $user->bookmarkedContents()->pluck('content_items.id')->all(),
            'hasActiveSubscription' => $this->canDownloadAttachments($user),
            'accessSummary' => $this->access->summaryForUser($user),
            'search' => $search,
        ]);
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
            'unit:id,title_ar,title_en',
            'lesson.objectives',
            'contentType:id,name_ar,name_en',
            'questionType:id,name_ar,name_en',
            'difficultyLevel:id,name_ar,name_en',
            'attachments:id,content_item_id,original_name,extension,file_size,mime_type',
        ]);

        return Inertia::render('Library/Show', [
            'item' => $contentItem,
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
            $msg = app()->getLocale() === 'ar' ? 'تمت الإزالة من المحفوظات.' : 'Removed from bookmarks.';
        } else {
            $user->bookmarkedContents()->syncWithoutDetaching([$contentItem->id]);
            $msg = app()->getLocale() === 'ar' ? 'تم الحفظ في محفوظاتك.' : 'Saved to your bookmarks.';
        }

        return back()->with('success', $msg);
    }

    public function downloadAttachment(Request $request, ContentAttachment $attachment): BinaryFileResponse|RedirectResponse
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

        $fullPath = public_path(ltrim($attachment->file_path, '/'));
        if (! is_file($fullPath)) {
            abort(404);
        }

        $this->access->recordDownload($user, $attachment);

        return response()->download($fullPath, $attachment->original_name);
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
