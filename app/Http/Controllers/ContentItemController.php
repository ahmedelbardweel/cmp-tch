<?php

namespace App\Http\Controllers;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\DifficultyLevel;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\QuestionType;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ContentItemController extends Controller
{
    public function index(Request $request): Response
    {
        $view = $request->input('view', 'cards');
        if (! in_array($view, ['cards', 'queue'], true)) {
            $view = 'cards';
        }

        $pendingCount = ContentItem::whereIn('status', [
            ContentItem::STATUS_DRAFT,
            ContentItem::STATUS_IN_REVIEW,
        ])->count();

        // Queue / Table view data (always ready when view === 'queue')
        $tableItems = null;
        if ($view === 'queue') {
            $query = ContentItem::query()->with([
                'academicYear:id,name_ar,name_en',
                'stage:id,name_ar,name_en',
                'grade:id,name_ar,name_en',
                'semester:id,name_ar,name_en',
                'subject:id,name_ar,name_en',
                'unit:id,title_ar,title_en',
                'lesson:id,title_ar,title_en',
                'contentType:id,name_ar,name_en',
                'creator:id,name',
            ])->withCount('attachments');

            if ($status = $request->input('status')) {
                $query->where('status', $status);
            }

            if ($stageId = $request->integer('stage_id')) {
                $query->where('educational_stage_id', $stageId);
            }

            if ($typeId = $request->integer('content_type_id')) {
                $query->where('content_type_id', $typeId);
            }

            if ($search = trim((string) $request->input('search'))) {
                $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
            }

            $tableItems = $query->latest()->paginate(12)->withQueryString();
        }

        // Card-based Drill-Down data
        $years = AcademicYear::withCount('semesters')
            ->orderByDesc('is_current')
            ->latest('id')
            ->get(['id', 'name_ar', 'name_en', 'is_current'])
            ->map(function (AcademicYear $year) {
                $year->setAttribute('items_count', ContentItem::where('academic_year_id', $year->id)->count());
                $year->setAttribute('pending_count', ContentItem::where('academic_year_id', $year->id)->whereIn('status', [ContentItem::STATUS_DRAFT, ContentItem::STATUS_IN_REVIEW])->count());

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
        $cardStages = collect();
        $selectedStage = null;
        $grades = collect();
        $tracks = collect();
        $selectedGrade = null;
        $selectedTrack = null;
        $curricula = collect();
        $selectedCurriculum = null;
        $cardItems = collect();

        if ($view === 'cards') {
            if ($search !== '') {
                $cardItems = ContentItem::query()
                    ->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"))
                    ->with([
                        'academicYear:id,name_ar,name_en',
                        'stage:id,name_ar,name_en',
                        'grade:id,name_ar,name_en',
                        'semester:id,name_ar,name_en',
                        'subject:id,name_ar,name_en',
                        'unit:id,title_ar,title_en',
                        'lesson:id,title_ar,title_en',
                        'contentType:id,name_ar,name_en',
                        'creator:id,name',
                    ])
                    ->withCount('attachments')
                    ->latest()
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

                        $q = ContentItem::query()
                            ->where('academic_year_id', $selectedCurriculum->academic_year_id)
                            ->where('educational_stage_id', $selectedCurriculum->educational_stage_id)
                            ->where('grade_id', $selectedCurriculum->grade_id)
                            ->where('semester_id', $selectedCurriculum->semester_id)
                            ->where('subject_id', $selectedCurriculum->subject_id)
                            ->with([
                                'unit:id,title_ar,title_en',
                                'lesson:id,title_ar,title_en',
                                'contentType:id,name_ar,name_en',
                                'creator:id,name',
                            ])
                            ->withCount('attachments')
                            ->latest();

                        if ($selectedCurriculum->academic_track_id) {
                            $q->where(fn ($sq) => $sq->where('academic_track_id', $selectedCurriculum->academic_track_id)->orWhereNull('academic_track_id'));
                        }

                        $cardItems = $q->get();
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
                            $sem->setAttribute('items_count', ContentItem::where('academic_year_id', $selectedYear->id)->where('semester_id', $sem->id)->count());
                            $sem->setAttribute('pending_count', ContentItem::where('academic_year_id', $selectedYear->id)->where('semester_id', $sem->id)->whereIn('status', [ContentItem::STATUS_DRAFT, ContentItem::STATUS_IN_REVIEW])->count());

                            return $sem;
                        });
                }

                if ($semesterId && $selectedYear) {
                    $selectedSemester = $semesters->firstWhere('id', $semesterId);
                }

                if ($selectedYear && $selectedSemester) {
                    $cardStages = EducationalStage::withCount('grades')
                        ->orderBy('sort_order')
                        ->get()
                        ->map(function (EducationalStage $stage) use ($selectedYear, $selectedSemester) {
                            $stage->setAttribute('items_count', ContentItem::where('educational_stage_id', $stage->id)->where('academic_year_id', $selectedYear->id)->where('semester_id', $selectedSemester->id)->count());
                            $stage->setAttribute('pending_count', ContentItem::where('educational_stage_id', $stage->id)->where('academic_year_id', $selectedYear->id)->where('semester_id', $selectedSemester->id)->whereIn('status', [ContentItem::STATUS_DRAFT, ContentItem::STATUS_IN_REVIEW])->count());

                            return $stage;
                        });
                }

                if ($stageId && $selectedYear && $selectedSemester) {
                    $selectedStage = EducationalStage::with(['grades', 'tracks'])->find($stageId);
                    if ($selectedStage) {
                        $grades = $selectedStage->grades->map(function (Grade $grade) use ($selectedYear, $selectedSemester) {
                            $grade->setAttribute('items_count', ContentItem::where('grade_id', $grade->id)->where('academic_year_id', $selectedYear->id)->where('semester_id', $selectedSemester->id)->count());
                            $grade->setAttribute('pending_count', ContentItem::where('grade_id', $grade->id)->where('academic_year_id', $selectedYear->id)->where('semester_id', $selectedSemester->id)->whereIn('status', [ContentItem::STATUS_DRAFT, ContentItem::STATUS_IN_REVIEW])->count());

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
                        ->with(['subject:id,name_ar,name_en,code', 'track:id,name_ar,name_en'])
                        ->withCount('units');

                    if ($trackId) {
                        $curQuery->where(fn ($q) => $q->where('academic_track_id', $trackId)->orWhereNull('academic_track_id'));
                    }

                    $curricula = $curQuery->get()->map(function (Curriculum $cur) {
                        $cur->setAttribute('items_count', ContentItem::where('academic_year_id', $cur->academic_year_id)->where('grade_id', $cur->grade_id)->where('semester_id', $cur->semester_id)->where('subject_id', $cur->subject_id)->count());
                        $cur->setAttribute('pending_count', ContentItem::where('academic_year_id', $cur->academic_year_id)->where('grade_id', $cur->grade_id)->where('semester_id', $cur->semester_id)->where('subject_id', $cur->subject_id)->whereIn('status', [ContentItem::STATUS_DRAFT, ContentItem::STATUS_IN_REVIEW])->count());

                        return $cur;
                    });
                }
            }
        }

        return Inertia::render('Content/Index', [
            'view' => $view,
            'pendingCount' => $pendingCount,
            'items' => $tableItems,
            'stages' => EducationalStage::orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'contentTypes' => ContentType::orderBy('id')->get(['id', 'name_ar', 'name_en']),
            'filters' => $request->only(['search', 'status', 'stage_id', 'content_type_id']),
            'years' => $years,
            'selectedYear' => $selectedYear,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'cardStages' => $cardStages,
            'selectedStage' => $selectedStage,
            'grades' => $grades,
            'tracks' => $tracks,
            'selectedGrade' => $selectedGrade,
            'selectedTrack' => $selectedTrack,
            'curricula' => $curricula,
            'selectedCurriculum' => $selectedCurriculum,
            'cardItems' => $cardItems,
            'allSubjects' => Subject::where('is_active', true)->orderBy('name_ar')->get(['id', 'code', 'name_ar', 'name_en']),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Content/Form', [
            'item' => null,
            'prefill' => $request->only([
                'academic_year_id',
                'semester_id',
                'educational_stage_id',
                'grade_id',
                'academic_track_id',
                'subject_id',
                'curriculum_unit_id',
                'curriculum_lesson_id',
                'content_type_id',
            ]),
            'years' => AcademicYear::where('is_active', true)->orderByDesc('is_current')->latest('id')->get(['id', 'name_ar', 'name_en', 'is_current']),
            'stages' => EducationalStage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en', 'has_tracks']),
            'contentTypes' => ContentType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'questionTypes' => QuestionType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'difficultyLevels' => DifficultyLevel::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'educational_stage_id' => ['required', 'exists:educational_stages,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'academic_track_id' => ['nullable', 'exists:academic_tracks,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'curriculum_unit_id' => ['nullable', 'exists:curriculum_units,id'],
            'curriculum_lesson_id' => ['nullable', 'exists:curriculum_lessons,id'],
            'content_type_id' => ['required', 'exists:content_types,id'],
            'question_type_id' => ['nullable', 'exists:question_types,id'],
            'difficulty_level_id' => ['nullable', 'exists:difficulty_levels,id'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,in_review,published'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,png,jpg,jpeg', 'max:25600'],
        ]);

        $status = $data['status'] ?? ContentItem::STATUS_DRAFT;
        if ($status === ContentItem::STATUS_PUBLISHED && ! $request->user()->hasPermission('content.review')) {
            $status = ContentItem::STATUS_IN_REVIEW;
        }

        $item = ContentItem::create([
            'academic_year_id' => $data['academic_year_id'],
            'educational_stage_id' => $data['educational_stage_id'],
            'grade_id' => $data['grade_id'],
            'academic_track_id' => ($data['academic_track_id'] ?? null) ?: null,
            'semester_id' => $data['semester_id'],
            'subject_id' => $data['subject_id'],
            'curriculum_unit_id' => ($data['curriculum_unit_id'] ?? null) ?: null,
            'curriculum_lesson_id' => ($data['curriculum_lesson_id'] ?? null) ?: null,
            'content_type_id' => $data['content_type_id'],
            'question_type_id' => ($data['question_type_id'] ?? null) ?: null,
            'difficulty_level_id' => ($data['difficulty_level_id'] ?? null) ?: null,
            'title' => $data['title'],
            'description' => ($data['description'] ?? null) ?: null,
            'status' => $status,
            'created_by' => $request->user()->id,
            'reviewed_by' => $status === ContentItem::STATUS_PUBLISHED ? $request->user()->id : null,
            'published_at' => $status === ContentItem::STATUS_PUBLISHED ? now() : null,
        ]);

        $this->storeAttachments($request, $item);

        ActivityLogger::log('content', 'content.created', "Created content item: {$item->title}", $request->user(), $item, [], $request);

        return redirect()->route('content.index')->with('success', app()->getLocale() === 'ar' ? 'تم حفظ المحتوى بنجاح.' : 'Content saved successfully.');
    }

    public function edit(ContentItem $contentItem): Response
    {
        $contentItem->load('attachments');

        return Inertia::render('Content/Form', [
            'item' => $contentItem,
            'prefill' => [],
            'years' => AcademicYear::where('is_active', true)->orderByDesc('is_current')->latest('id')->get(['id', 'name_ar', 'name_en', 'is_current']),
            'stages' => EducationalStage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en', 'has_tracks']),
            'contentTypes' => ContentType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'questionTypes' => QuestionType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'difficultyLevels' => DifficultyLevel::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
        ]);
    }

    public function update(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'educational_stage_id' => ['required', 'exists:educational_stages,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'academic_track_id' => ['nullable', 'exists:academic_tracks,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'curriculum_unit_id' => ['nullable', 'exists:curriculum_units,id'],
            'curriculum_lesson_id' => ['nullable', 'exists:curriculum_lessons,id'],
            'content_type_id' => ['required', 'exists:content_types,id'],
            'question_type_id' => ['nullable', 'exists:question_types,id'],
            'difficulty_level_id' => ['nullable', 'exists:difficulty_levels,id'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,png,jpg,jpeg', 'max:25600'],
        ]);

        $contentItem->update([
            'academic_year_id' => $data['academic_year_id'],
            'educational_stage_id' => $data['educational_stage_id'],
            'grade_id' => $data['grade_id'],
            'academic_track_id' => ($data['academic_track_id'] ?? null) ?: null,
            'semester_id' => $data['semester_id'],
            'subject_id' => $data['subject_id'],
            'curriculum_unit_id' => ($data['curriculum_unit_id'] ?? null) ?: null,
            'curriculum_lesson_id' => ($data['curriculum_lesson_id'] ?? null) ?: null,
            'content_type_id' => $data['content_type_id'],
            'question_type_id' => ($data['question_type_id'] ?? null) ?: null,
            'difficulty_level_id' => ($data['difficulty_level_id'] ?? null) ?: null,
            'title' => $data['title'],
            'description' => ($data['description'] ?? null) ?: null,
        ]);

        $this->storeAttachments($request, $contentItem);

        return redirect()->route('content.index')->with('success', app()->getLocale() === 'ar' ? 'تم تحديث المحتوى.' : 'Content updated.');
    }

    public function updateStatus(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:draft,in_review,published,archived'],
        ]);

        $contentItem->update([
            'status' => $data['status'],
            'reviewed_by' => $data['status'] === ContentItem::STATUS_PUBLISHED ? $request->user()->id : $contentItem->reviewed_by,
            'published_at' => $data['status'] === ContentItem::STATUS_PUBLISHED ? now() : $contentItem->published_at,
        ]);

        ActivityLogger::log('content', 'content.status_changed', "Changed content '{$contentItem->title}' status to {$data['status']}", $request->user(), $contentItem, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة المحتوى.' : 'Content status updated.');
    }

    public function destroy(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $contentItem->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف المحتوى.' : 'Content deleted.');
    }

    public function attachments(Request $request): Response
    {
        $query = ContentAttachment::query()->with(['contentItem:id,title', 'uploader:id,name']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where('original_name', 'like', "%{$search}%");
        }

        if ($ext = $request->input('ext')) {
            $query->where('extension', $ext);
        }

        return Inertia::render('Content/Attachments', [
            'attachments' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['search', 'ext']),
        ]);
    }

    public function destroyAttachment(ContentAttachment $attachment): RedirectResponse
    {
        $fullPath = public_path(ltrim($attachment->file_path, '/'));
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
        $attachment->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف المرفق.' : 'Attachment deleted.');
    }

    private function storeAttachments(Request $request, ContentItem $item): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        $dir = public_path('uploads/content');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach ($request->file('attachments') as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $original = $file->getClientOriginalName();
            $mime = $file->getClientMimeType();
            $size = $file->getSize();
            $storedName = 'cnt-'.$item->id.'-'.time().'-'.Str::lower(Str::random(5)).'.'.$ext;
            $file->move($dir, $storedName);

            ContentAttachment::create([
                'content_item_id' => $item->id,
                'original_name' => $original,
                'file_path' => '/uploads/content/'.$storedName,
                'extension' => $ext,
                'mime_type' => $mime,
                'file_size' => $size ?: 0,
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }
}
