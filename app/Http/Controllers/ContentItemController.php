<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\DifficultyLevel;
use App\Models\EducationalStage;
use App\Models\QuestionType;
use App\Models\Subject;
use App\Services\ActivityLogger;
use App\Services\ContentCardBrowser;
use App\Services\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContentItemController extends Controller
{
    public function __construct(private readonly PrivateFileStorage $files) {}

    public function index(Request $request, ContentCardBrowser $browser): Response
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
        $cards = $browser->browse($request, $view === 'cards');

        return Inertia::render('Content/Index', [
            'view' => $view,
            'pendingCount' => $pendingCount,
            'items' => $tableItems,
            'stages' => EducationalStage::orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'contentTypes' => ContentType::orderBy('id')->get(['id', 'name_ar', 'name_en']),
            'filters' => $request->only(['search', 'status', 'stage_id', 'content_type_id']),
            ...$cards,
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
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'status' => ['nullable', 'in:draft,in_review,published'],
        ]);

        $status = $data['status'] ?? ContentItem::STATUS_DRAFT;
        if ($status === ContentItem::STATUS_PUBLISHED && ! $request->user()->hasPermission('content.review')) {
            $status = ContentItem::STATUS_IN_REVIEW;
        }

        $attachments = $this->collectAttachments($request, $data);

        $item = ContentItem::create([
            ...$this->attributes($data),
            'status' => $status,
            'created_by' => $request->user()->id,
            'reviewed_by' => $status === ContentItem::STATUS_PUBLISHED ? $request->user()->id : null,
            'published_at' => $status === ContentItem::STATUS_PUBLISHED ? now() : null,
        ]);

        $item->attachments()->createMany($attachments);

        ActivityLogger::log('content', 'content.created', "Created content item: {$item->title}", $request->user(), $item, [], $request);

        return redirect()->route('content.index')->with('success', app()->getLocale() === 'ar' ? 'تم حفظ المحتوى بنجاح.' : 'Content saved successfully.');
    }

    public function edit(ContentItem $contentItem): Response
    {
        $contentItem->load('attachments');

        return Inertia::render('Content/Form', [
            'item' => $contentItem,
            'prefill' => [],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
        ]);

        $attachments = $this->collectAttachments($request, $data);

        $contentItem->update([
            ...$this->attributes($data),
        ]);

        $contentItem->attachments()->createMany($attachments);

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

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'years' => AcademicYear::where('is_active', true)->orderByDesc('is_current')->latest('id')->get(['id', 'name_ar', 'name_en', 'is_current']),
            'stages' => EducationalStage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en', 'has_tracks']),
            'contentTypes' => ContentType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'questionTypes' => QuestionType::where('is_active', true)->get(['id', 'name_ar', 'name_en']),
            'difficultyLevels' => DifficultyLevel::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
        ];
    }

    /** @return array<string, list<string>> */
    private function rules(): array
    {
        return [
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
            // Files the browser already uploaded straight to R2
            'r2_attachments' => ['nullable', 'array', 'max:20'],
            'r2_attachments.*.key' => ['required', 'string', 'max:500'],
            'r2_attachments.*.name' => ['required', 'string', 'max:255'],
            'r2_attachments.*.size' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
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
        ];
    }

    /**
     * Store the files before the content row is saved, so a failed upload leaves nothing half-created.
     *
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function collectAttachments(Request $request, array $data): array
    {
        $collected = [];

        foreach ($data['r2_attachments'] ?? [] as $file) {
            $collected[] = [
                'original_name' => $file['name'],
                'file_path' => $this->files->fromDirectUpload($file['key'], 'content-attachments', 'attachments'),
                'extension' => pathinfo($file['key'], PATHINFO_EXTENSION),
                'mime_type' => null,
                'file_size' => (int) ($file['size'] ?? 0),
                'uploaded_by' => $request->user()->id,
            ];
        }

        foreach ($request->file('attachments') ?? [] as $file) {
            $collected[] = [
                'original_name' => $file->getClientOriginalName(),
                'extension' => strtolower($file->getClientOriginalExtension()),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize() ?: 0,
                'file_path' => $this->files->store($file, 'content-attachments', 'attachments'),
                'uploaded_by' => $request->user()->id,
            ];
        }

        return $collected;
    }
}
