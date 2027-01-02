<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\DifficultyLevel;
use App\Models\EducationalStage;
use App\Models\InAppNotification;
use App\Models\QuestionType;
use App\Models\Subject;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\PrivateFileStorage;
use App\Services\SubjectBrowser;
use App\Support\AccessColumns;
use App\Support\Words;
use Database\Seeders\FullSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContentItemController extends Controller
{
    public function __construct(
        private readonly PrivateFileStorage $files,
        private readonly SubjectBrowser $browser,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        // Address used by older links and bookmarks
        if ($request->input('view') === 'queue') {
            return redirect()->route('content.review');
        }

        $search = trim((string) $request->input('search'));

        $browse = $this->browser->browse($request, publishedOnly: false);

        return Inertia::render('Content/Index', [
            ...$browse,
            'search' => $search,
            'results' => $search !== '' ? $this->browser->search($search, publishedOnly: false) : [],
            'subjectCards' => fn () => $search === '' && ! $browse['curriculum']
                ? $this->browser->subjectsOf($browse['place']['year_id'], $browse['place']['semester_id'])
                : [],
            'canFill' => fn () => $request->user()->isAdmin() && FullSeeder::canRun(),
            'contentTypes' => ContentType::ordered(),
            'serviceFolders' => $request->user()->serviceFolders(),
            'allSubjects' => Subject::where('is_active', true)->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
        ]);
    }

    /** Files by status, opening on the ones waiting for approval. */
    public function review(Request $request): Response
    {
        $tab = $request->input('tab', 'waiting');
        $tabs = ['waiting', 'returned', 'draft', 'published', 'hidden'];
        if (! in_array($tab, $tabs, true)) {
            $tab = 'waiting';
        }

        $query = $this->inTab(ContentItem::query(), $tab)->with([
            'grade:id,name_ar,name_en',
            'semester:id,name_ar,name_en',
            'subject:id,name_ar,name_en',
            'contentType:id,slug,name_ar,name_en',
            'creator:id,name',
            ContentAttachment::listed(),
        ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('title', 'like', Words::like($search))->orWhere('description', 'like', Words::like($search)));
        }

        if ($stageId = $request->integer('stage_id')) {
            $query->where('educational_stage_id', $stageId);
        }

        return Inertia::render('Content/Review', [
            'tab' => $tab,
            'counts' => collect($tabs)->mapWithKeys(fn ($name) => [$name => $this->inTab(ContentItem::query(), $name)->count()]),
            'items' => $query->latest()->paginate(12)->withQueryString(),
            'stages' => EducationalStage::orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'filters' => $request->only(['search', 'stage_id']),
        ]);
    }

    /** Puts a service in a subject and opens it: its content is added from inside */
    public function addService(Request $request, Curriculum $curriculum): RedirectResponse
    {
        $service = ContentType::where('is_active', true)->findOrFail($request->validate(['content_type_id' => ['required', 'integer']])['content_type_id']);
        if (Curriculum::keepsServices()) {
            $curriculum->update(['service_ids' => array_values(array_unique([...($curriculum->service_ids ?? []), $service->id]))]);
        }

        return redirect($this->subjectUrl($curriculum->id, $service))
            ->with('success', app()->getLocale() === 'ar' ? 'أُضيفت الخدمة. أضف محتواها الآن.' : 'The service is added. Now add its content.');
    }

    /** Takes an empty service out of a subject. A service with content stays until its content is deleted. */
    public function removeService(Curriculum $curriculum, ContentType $contentType): RedirectResponse
    {
        if (Curriculum::keepsServices()) {
            $curriculum->update(['service_ids' => array_values(array_diff($curriculum->service_ids ?? [], [$contentType->id])) ?: null]);
        }

        return redirect($this->subjectUrl($curriculum->id, null))
            ->with('success', app()->getLocale() === 'ar' ? 'أُزيلت الخدمة من هذه المادة.' : 'The service is removed from this subject.');
    }

    /** The names already used inside this service, offered while typing. */
    public function sections(Request $request): JsonResponse
    {
        $place = $request->validate(array_fill_keys(['semester_id', 'grade_id', 'subject_id', 'content_type_id'], ['required', 'integer']));

        return response()->json(ContentItem::hasSections()
            ? ContentItem::where($place)->whereNotNull('section')->groupBy('section')->orderByRaw('min(id)')->pluck('section')
            : []);
    }

    /** Gives a section a new name. An empty name takes its files out of the section. */
    public function renameSection(Request $request, Curriculum $curriculum, ContentType $contentType): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'string', 'max:120'],
            'title_ar' => ['nullable', 'string', 'max:120'],
        ]);

        if (ContentItem::hasSections()) {
            $this->browser->itemsOf($curriculum)
                ->where('content_type_id', $contentType->id)
                ->where('section', $data['from'])
                ->update(['section' => trim($data['title_ar'] ?? '') ?: null]);
        }

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حفظ اسم القسم.' : 'The section name was saved.');
    }

    public function create(Request $request): Response
    {
        $prefill = $request->only([
            'academic_year_id',
            'semester_id',
            'educational_stage_id',
            'grade_id',
            'academic_track_id',
            'subject_id',
            'content_type_id',
            'section',
        ]);

        // Opened from a subject page: the place of the file is already known
        if ($curriculum = Curriculum::find($request->integer('curriculum_id'))) {
            $prefill = [...$prefill, ...$curriculum->only([
                'academic_year_id',
                'semester_id',
                'educational_stage_id',
                'grade_id',
                'academic_track_id',
                'subject_id',
            ])];
        }

        return Inertia::render('Content/Form', [
            'item' => null,
            'prefill' => $prefill,
            'backUrl' => $curriculum
                ? $this->subjectUrl($curriculum->id, ContentType::find($request->integer('content_type_id')))
                : route('content.index'),
            'from' => null,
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

        $isAr = app()->getLocale() === 'ar';
        $message = match ($status) {
            ContentItem::STATUS_PUBLISHED => $isAr ? 'تم نشر المحتوى، وهو ظاهر للمعلمين الآن.' : 'The file is published and teachers can see it.',
            ContentItem::STATUS_IN_REVIEW => $isAr ? 'تم إرسال المحتوى للاعتماد.' : 'The file was sent for approval.',
            default => $isAr ? 'تم حفظ المحتوى كمسودة.' : 'The file was saved as a draft.',
        };

        return redirect($this->itemUrl($item))->with('success', $message);
    }

    public function edit(Request $request, ContentItem $contentItem): Response
    {
        $contentItem->load('attachments')->makeVisible(ContentItem::TEXTS);

        return Inertia::render('Content/Form', [
            'item' => $contentItem,
            'prefill' => [],
            'backUrl' => $request->input('from') === 'review' ? route('content.review') : $this->itemUrl($contentItem),
            'from' => $request->input('from') === 'review' ? 'review' : null,
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'status' => ['nullable', 'in:in_review,published'],
        ]);

        $attachments = $this->collectAttachments($request, $data);

        $contentItem->fill($this->attributes($data));
        // Units and lessons are not shown any more; an older file keeps its own until it moves to another subject
        if ($contentItem->isDirty(['academic_year_id', 'semester_id', 'grade_id', 'academic_track_id', 'subject_id'])) {
            $contentItem->fill(['curriculum_unit_id' => null, 'curriculum_lesson_id' => null]);
        }

        // Sent back to approval, or approved in the same step, after the changes
        $status = $data['status'] ?? null;
        if ($status === ContentItem::STATUS_PUBLISHED && ! $request->user()->hasPermission('content.review')) {
            $status = ContentItem::STATUS_IN_REVIEW;
        }
        if ($status) {
            $contentItem->fill($this->statusChange($status, $request->user()->id));
        }

        $contentItem->save();
        $this->saveAudiences($contentItem, $data['audiences'] ?? []);

        $contentItem->attachments()->createMany($attachments);

        $url = $request->input('from') === 'review' ? route('content.review') : $this->itemUrl($contentItem->refresh());

        return redirect($url)->with('success', app()->getLocale() === 'ar' ? 'تم حفظ التعديلات.' : 'Changes saved.');
    }

    public function updateStatus(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:draft,in_review,published,archived'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $contentItem->update($this->statusChange($data['status'], $request->user()->id, $data['note'] ?? null));

        if ($contentItem->status === ContentItem::STATUS_DRAFT && $contentItem->review_note) {
            $this->tellCreator($contentItem, $request->user());
        }

        ActivityLogger::log('content', 'content.status_changed', "Changed content '{$contentItem->title}' status to {$data['status']}", $request->user(), $contentItem, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? match ($data['status']) {
            ContentItem::STATUS_PUBLISHED => 'تم اعتماد الملف ونشره.',
            ContentItem::STATUS_ARCHIVED => 'تم إخفاء الملف عن المعلمين.',
            ContentItem::STATUS_DRAFT => 'تمت إعادة الملف للتعديل.',
            default => 'تم إرسال الملف للاعتماد.',
        } : 'File status updated.');
    }

    public function destroy(Request $request, ContentItem $contentItem): RedirectResponse
    {
        $contentItem->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الملف.' : 'File deleted.');
    }

    private function inTab(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'returned' => $query->where('status', ContentItem::STATUS_DRAFT)->whereNotNull('review_note'),
            'draft' => $query->where('status', ContentItem::STATUS_DRAFT)->whereNull('review_note'),
            'published' => $query->where('status', ContentItem::STATUS_PUBLISHED),
            'hidden' => $query->where('status', ContentItem::STATUS_ARCHIVED),
            default => $query->where('status', ContentItem::STATUS_IN_REVIEW),
        };
    }

    /**
     * Values that go with a new status. The reviewer's note only stays while the file is sent back.
     *
     * @return array<string, mixed>
     */
    private function statusChange(string $status, int $userId, ?string $note = null): array
    {
        return [
            'status' => $status,
            'review_note' => $status === ContentItem::STATUS_DRAFT ? (trim((string) $note) ?: null) : null,
            ...($status === ContentItem::STATUS_PUBLISHED ? ['reviewed_by' => $userId, 'published_at' => now()] : []),
        ];
    }

    private function tellCreator(ContentItem $item, User $reviewer): void
    {
        if (! $item->created_by || $item->created_by === $reviewer->id) {
            return;
        }

        $isAr = (User::find($item->created_by)?->mailLocale() ?? 'ar') === 'ar';
        InAppNotification::create([
            'user_id' => $item->created_by,
            'sent_by' => $reviewer->id,
            'title' => $isAr ? 'ملف أُعيد إليك للتعديل' : 'A file was sent back for changes',
            'body' => "{$item->title}: {$item->review_note}",
            'type' => 'warning',
            'action_url' => "/content/{$item->id}/edit",
        ]);
    }

    /** Subject page opened on the service of this file. */
    private function itemUrl(ContentItem $item): string
    {
        $curriculumId = $this->browser->curriculumIdFor($item);

        return $curriculumId
            ? $this->subjectUrl($curriculumId, $item->contentType)
            : route('content.index');
    }

    private function subjectUrl(int $curriculumId, ?ContentType $type): string
    {
        return route('content.index', array_filter([
            'curriculum_id' => $curriculumId,
            'type' => $type?->slug,
        ]));
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'canWrite' => ContentItem::hasBody(),
            'canSplit' => ContentItem::hasVersions(),
            'canSection' => ContentItem::hasSections(),
            'years' => AcademicYear::where('is_active', true)->orderByDesc('is_current')->latest('id')->get(['id', 'name_ar', 'name_en', 'is_current']),
            'stages' => EducationalStage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en', 'has_tracks']),
            'allSubjects' => Subject::where('is_active', true)->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'contentTypes' => ContentType::ordered(activeOnly: true),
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
            'content_type_id' => ['required', 'exists:content_types,id'],
            'question_type_id' => ['nullable', 'exists:question_types,id'],
            'difficulty_level_id' => ['nullable', 'exists:difficulty_levels,id'],
            'free_access' => ['nullable', 'boolean'],
            'for_students' => ['nullable', 'boolean'],
            'title' => ['required', 'string', 'max:220'],
            'section' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'body' => ['nullable', 'string', 'max:100000'],
            'two_versions' => ['nullable', 'boolean'],
            'body_female' => ['nullable', 'string', 'max:100000'],
            // Who each new file is worded for, in the order of the files; then the files already here, by id
            'attachment_audiences' => ['nullable', 'array'],
            'attachment_audiences.*' => ['nullable', 'in:male,female'],
            'audiences' => ['nullable', 'array'],
            'audiences.*' => ['nullable', 'in:male,female'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,png,jpg,jpeg', 'max:25600'],
            // Files the browser already uploaded straight to R2
            'r2_attachments' => ['nullable', 'array', 'max:20'],
            'r2_attachments.*.key' => ['required', 'string', 'max:500'],
            'r2_attachments.*.name' => ['required', 'string', 'max:255'],
            'r2_attachments.*.size' => ['nullable', 'integer', 'min:0'],
            'r2_attachments.*.audience' => ['nullable', 'in:male,female'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            ...(ContentItem::hasBody() ? ['body' => trim($data['body'] ?? '') ?: null] : []),
            ...(ContentItem::hasVersions() ? [
                'two_versions' => (bool) ($data['two_versions'] ?? false),
                'body_female' => ($data['two_versions'] ?? false) ? (trim($data['body_female'] ?? '') ?: null) : null,
            ] : []),
            ...(ContentItem::hasSections() ? ['section' => trim($data['section'] ?? '') ?: null] : []),
            ...(AccessColumns::ready() ? [
                'free_access' => $data['free_access'] ?? null,
                'for_students' => $data['for_students'] ?? null,
            ] : []),
            'academic_year_id' => $data['academic_year_id'],
            'educational_stage_id' => $data['educational_stage_id'],
            'grade_id' => $data['grade_id'],
            'academic_track_id' => ($data['academic_track_id'] ?? null) ?: null,
            'semester_id' => $data['semester_id'],
            'subject_id' => $data['subject_id'],
            'content_type_id' => $data['content_type_id'],
            'question_type_id' => ($data['question_type_id'] ?? null) ?: null,
            'difficulty_level_id' => ($data['difficulty_level_id'] ?? null) ?: null,
            'title' => $data['title'],
            'description' => ($data['description'] ?? null) ?: null,
        ];
    }

    /** @param  array<int, ?string>  $audiences  by the id of a file already here */
    private function saveAudiences(ContentItem $item, array $audiences): void
    {
        if (! ContentItem::hasVersions()) {
            return;
        }
        if (! $item->two_versions) {
            $item->attachments()->whereNotNull('audience')->update(['audience' => null]);

            return;
        }
        foreach ($audiences as $id => $audience) {
            $item->attachments()->whereKey($id)->update(['audience' => $audience]);
        }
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
        // A file is for both unless the content has two versions
        $audience = fn (?string $value) => ContentItem::hasVersions() ? ['audience' => ($data['two_versions'] ?? false) ? $value : null] : [];

        foreach ($data['r2_attachments'] ?? [] as $file) {
            $collected[] = [
                'original_name' => $file['name'],
                'file_path' => $this->files->fromDirectUpload($file['key'], 'content-attachments', 'attachments'),
                'extension' => pathinfo($file['key'], PATHINFO_EXTENSION),
                'mime_type' => null,
                'file_size' => (int) ($file['size'] ?? 0),
                'uploaded_by' => $request->user()->id,
                ...$audience($file['audience'] ?? null),
            ];
        }

        foreach ($request->file('attachments') ?? [] as $i => $file) {
            $collected[] = [
                'original_name' => $file->getClientOriginalName(),
                'extension' => strtolower($file->getClientOriginalExtension()),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize() ?: 0,
                'file_path' => $this->files->store($file, 'content-attachments', 'attachments'),
                'uploaded_by' => $request->user()->id,
                ...$audience($data['attachment_audiences'][$i] ?? null),
            ];
        }

        return $collected;
    }
}
