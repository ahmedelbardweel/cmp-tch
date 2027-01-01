<?php

namespace App\Http\Controllers;

use App\Models\CourseLesson;
use App\Models\CourseLessonProgress;
use App\Models\CourseStandard;
use App\Models\CourseStandardItem;
use App\Models\ProfessionalCourse;
use App\Services\ActivityLogger;
use App\Services\FileFacts;
use App\Services\PrivateFileStorage;
use App\Services\R2StorageService;
use App\Services\SubscriptionAccessService;
use App\Support\Reorder;
use App\Support\SchemaReady;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfessionalCourseController extends Controller
{
    /** Largest piece sent per range request, so one viewer never holds a PHP worker for a whole video. */
    private const STREAM_CHUNK_BYTES = 4 * 1024 * 1024;

    private const COVER_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    public function __construct(
        private readonly R2StorageService $r2,
        private readonly PrivateFileStorage $files,
        private readonly SubscriptionAccessService $access,
    ) {}

    /**
     * Teacher: List all published professional courses with user progress.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $completedIds = CourseLessonProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->pluck('course_lesson_id')
            ->all();

        $canOpen = $this->access->courseCheck($user);
        $freeStandards = CourseStandard::ready() ? CourseStandard::where('is_free', true)->pluck('id')->all() : [];
        $courses = ProfessionalCourse::where('is_published', true)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->map(function (ProfessionalCourse $course) use ($completedIds, $canOpen, $freeStandards) {
                $totalLessons = $course->lessons->count();
                $completedCount = $course->lessons->whereIn('id', $completedIds)->count();
                $totalMinutes = (int) $course->lessons->sum('duration_minutes');
                $progressPercent = $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0;

                return [
                    'id' => $course->id,
                    'title_ar' => $course->title_ar,
                    'title_en' => $course->title_en,
                    'description_ar' => $course->description_ar,
                    'description_en' => $course->description_en,
                    'instructor_name' => $course->instructor_name,
                    'cover_url' => $course->cover_url,
                    'total_lessons' => $totalLessons,
                    'completed_lessons' => $completedCount,
                    'total_minutes' => $totalMinutes,
                    'progress_percent' => $progressPercent,
                    'open' => $canOpen($course),
                    'free_lessons' => $course->lessons->filter(fn (CourseLesson $l) => $l->is_free || in_array($l->course_standard_id, $freeStandards, true))->count(),
                ];
            });

        return Inertia::render('Courses/Index', [
            'courses' => $courses,
        ]);
    }

    /**
     * Teacher: Course Player & Lesson Navigation Workspace.
     */
    public function show(Request $request, ProfessionalCourse $course): Response|RedirectResponse
    {
        if (! $course->is_published && ! $request->user()->hasPermission('content.view')) {
            abort(404);
        }

        $user = $request->user();
        $lessons = $course->lessons()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $standards = CourseStandard::ready() ? $course->standards()->with('items')->get() : collect();
        // Watched standard by standard; lessons without one come last
        $places = $standards->pluck('id')->flip();
        $lessons = $lessons->sortBy(fn (CourseLesson $l) => $places[$l->course_standard_id] ?? PHP_INT_MAX)->values();
        $freeStandards = $standards->where('is_free', true)->pluck('id')->all();

        $isOpen = $this->access->courseCheck($user)($course);
        $isLessonOpen = fn (CourseLesson $l) => $isOpen || $l->is_free || in_array($l->course_standard_id, $freeStandards, true);
        $openLessons = $lessons->filter($isLessonOpen)->values();
        $hasFreeItems = $standards->contains(fn (CourseStandard $s) => $s->is_free && $s->items->isNotEmpty());
        if (! $isOpen && $openLessons->isEmpty() && ! $hasFreeItems) {
            return $this->subscribeFirst();
        }

        $completedIds = CourseLessonProgress::where('user_id', $user->id)
            ->whereIn('course_lesson_id', $lessons->pluck('id'))
            ->where('is_completed', true)
            ->pluck('course_lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requestedLessonId = $request->integer('lesson') ?: null;
        $currentLesson = $requestedLessonId
            ? $openLessons->firstWhere('id', $requestedLessonId)
            : ($openLessons->first(fn ($l) => ! in_array((int) $l->id, $completedIds, true)) ?? $openLessons->first());
        if ($requestedLessonId && ! $currentLesson && $lessons->contains('id', $requestedLessonId)) {
            return $this->subscribeFirst();
        }

        $totalLessons = $lessons->count();
        $completedCount = count($completedIds);
        $progressPercent = $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0;

        $allCompletedIds = CourseLessonProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->pluck('course_lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $facts = app(FileFacts::class);
        $currentLesson?->setAttribute('attachment_size', $facts->size($currentLesson->attachment_path));

        return Inertia::render('Courses/Show', [
            'course' => $course,
            'isOpen' => $isOpen,
            // The list never carries the address of a video, only what it shows
            'lessons' => $lessons->map(fn (CourseLesson $l) => [
                ...$l->only(['id', 'title_ar', 'title_en']),
                'standard_id' => $places->has($l->course_standard_id) ? $l->course_standard_id : null,
                'seconds' => $l->seconds(),
                'locked' => ! $isLessonOpen($l),
            ]),
            'standards' => $standards->map(fn (CourseStandard $s) => [
                ...$s->only(['id', 'title_ar', 'title_en']),
                'locked' => ! $isOpen && ! $s->is_free,
                // Only names here too: opening one asks the server first
                'items' => $s->items->map(fn (CourseStandardItem $i) => [
                    ...$i->only(['id', 'kind', 'title']),
                    // A link is opened, not downloaded
                    'size' => $facts->size($i->file_path),
                    'downloads' => $i->file_path ? $i->downloads : null,
                ]),
            ]),
            'currentLesson' => $currentLesson,
            'videoSrc' => $currentLesson ? $this->directVideoUrl($currentLesson) : null,
            'completedLessonIds' => $allCompletedIds,
            'progress' => [
                'total' => $totalLessons,
                'completed' => $completedCount,
                'percent' => $progressPercent,
            ],
        ]);
    }

    private function subscribeFirst(): RedirectResponse
    {
        return redirect()->route('subscriptions.index')->with('error', app()->getLocale() === 'ar'
            ? 'هذه الدورة للمشتركين. اختر باقة تشمل الدورة للمتابعة.'
            : 'This course is for subscribers. Choose a plan that includes it.');
    }

    /** Signed R2 address, so playback and seeking go straight to storage instead of through PHP each time. */
    private function directVideoUrl(CourseLesson $lesson): ?string
    {
        return str_starts_with((string) $lesson->video_path, 'r2:') && $this->r2->isConfigured()
            ? $this->r2->presignedStreamUrl(substr($lesson->video_path, 3), 6 * 3600)
            : null;
    }

    public function downloadAttachment(Request $request, CourseLesson $lesson): SymfonyResponse
    {
        $lesson->loadMissing('course');
        if (! $lesson->attachment_path || (! $lesson->course?->is_published && ! $request->user()->hasPermission('content.view'))) {
            abort(404);
        }
        if (! $this->access->canOpenLesson($request->user(), $lesson)) {
            return $this->subscribeFirst();
        }

        app(FileFacts::class)->count($lesson, $request);

        return $this->files->response($lesson->attachment_path, $lesson->attachment_name ?: basename($lesson->attachment_path));
    }

    /**
     * Stream uploaded lesson video with proper HTTP 206 Range support (enables seeking & playback speed).
     */
    public function streamVideo(Request $request, CourseLesson $lesson): StreamedResponse|RedirectResponse
    {
        $lesson->loadMissing('course');
        if (! $lesson->video_path || (! $lesson->course?->is_published && ! $request->user()->hasPermission('content.view'))) {
            abort(404);
        }
        abort_unless($this->access->canOpenLesson($request->user(), $lesson), 403);

        if (str_starts_with($lesson->video_path, 'r2:') && $this->r2->isConfigured()) {
            $key = substr($lesson->video_path, 3);

            return redirect()->away($this->r2->presignedStreamUrl($key, 3600));
        }

        $fullPath = $this->files->localPath($lesson->video_path);
        abort_if($fullPath === null, 404);

        $fileSize = filesize($fullPath);
        $mime = mime_content_type($fullPath) ?: 'video/mp4';

        $start = 0;
        $end = $fileSize - 1;
        $status = 200;

        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=3600',
        ];

        if ($rangeHeader = $request->header('Range')) {
            if (preg_match('/bytes=(\d*)-(\d*)/', $rangeHeader, $matches)) {
                if ($matches[1] !== '') {
                    $start = (int) $matches[1];
                    if ($matches[2] !== '') {
                        $end = (int) $matches[2];
                    }
                } elseif ($matches[2] !== '') {
                    $start = max(0, $fileSize - (int) $matches[2]);
                }
                if ($start > $end || $start >= $fileSize) {
                    abort(416);
                }
                $end = min($end, $fileSize - 1, $start + self::STREAM_CHUNK_BYTES - 1);
                $status = 206;
                $headers['Content-Range'] = "bytes {$start}-{$end}/{$fileSize}";
            }
        }

        $length = $end - $start + 1;
        $headers['Content-Length'] = (string) $length;

        return response()->stream(function () use ($fullPath, $start, $length) {
            $stream = fopen($fullPath, 'rb');
            if (! $stream) {
                return;
            }
            fseek($stream, $start);
            $remaining = $length;
            $chunkSize = 1024 * 64;

            while ($remaining > 0 && ! feof($stream)) {
                $read = min($chunkSize, $remaining);
                $buffer = fread($stream, $read);
                if ($buffer === false) {
                    break;
                }
                echo $buffer;
                flush();
                $remaining -= strlen($buffer);
            }

            fclose($stream);
        }, $status, $headers);
    }

    /**
     * Teacher: Mark / Unmark a lesson as completed.
     */
    public function toggleComplete(Request $request, CourseLesson $lesson): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->canOpenLesson($user, $lesson->loadMissing('course')), 403);

        $record = CourseLessonProgress::where('user_id', $user->id)
            ->where('course_lesson_id', $lesson->id)
            ->first();

        if ($record && $record->is_completed) {
            $record->update(['is_completed' => false, 'completed_at' => null]);
            $msg = app()->getLocale() === 'ar' ? 'تم إلغاء تحديد الدرس كمنجز.' : 'Lesson marked as incomplete.';
        } else {
            CourseLessonProgress::updateOrCreate(
                ['user_id' => $user->id, 'course_lesson_id' => $lesson->id],
                ['is_completed' => true, 'completed_at' => now()]
            );
            $msg = app()->getLocale() === 'ar' ? 'أحسنت! تم تحديد الدرس كمنجز.' : 'Great! Lesson marked as completed.';
        }

        return back()->with('success', $msg);
    }

    /**
     * Admin / Content Manager: Manage professional courses and upload lessons.
     */
    public function manage(): Response
    {
        $ready = CourseStandard::ready();
        $courses = ProfessionalCourse::with($ready ? ['lessons', 'standards.items'] : ['lessons'])
            ->withCount('lessons')
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        return Inertia::render('Courses/Manage', [
            'courses' => $courses,
            'canAddCover' => $this->coversReady(),
            'canUseStandards' => $ready,
        ]);
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'description_ar' => ['nullable', 'string', 'max:1500'],
            'description_en' => ['nullable', 'string', 'max:1500'],
            'instructor_name' => ['nullable', 'string', 'max:140'],
            'is_published' => ['boolean'],
            'cover_file' => ['nullable', ...self::COVER_RULES],
        ]);
        $cover = $request->hasFile('cover_file') && $this->coversReady()
            ? ['cover_path' => $this->files->store($request->file('cover_file'), 'public-media', 'cover_file')]
            : [];

        $course = ProfessionalCourse::create([
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description_ar' => ($data['description_ar'] ?? null) ?: null,
            'description_en' => ($data['description_en'] ?? null) ?: null,
            'instructor_name' => ($data['instructor_name'] ?? null) ?: null,
            'is_published' => (bool) ($data['is_published'] ?? true),
            'created_by' => $request->user()->id,
            ...$cover,
        ]);

        ActivityLogger::log('content', 'course.created', "Created professional course: {$course->title_ar}", $request->user(), $course, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الدورة.' : 'Professional course created.');
    }

    public function updateCover(Request $request, ProfessionalCourse $course): RedirectResponse
    {
        if (! $this->coversReady()) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'الصور تعمل بعد تحديث قاعدة البيانات. اطلب من مدير الموقع تشغيل «تحديث الموقع».'
                : 'Cover images work after the database update. Ask an admin to run it.');
        }
        $request->validate(['cover_file' => ['required', ...self::COVER_RULES]]);

        $old = $course->cover_path;
        $course->update(['cover_path' => $this->files->store($request->file('cover_file'), 'public-media', 'cover_file')]);
        $this->files->delete($old);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حفظ صورة الغلاف.' : 'Cover image saved.');
    }

    public function destroyCover(ProfessionalCourse $course): RedirectResponse
    {
        if ($old = $course->cover_path) {
            $course->update(['cover_path' => null]);
            $this->files->delete($old);
        }

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف صورة الغلاف.' : 'Cover image removed.');
    }

    /** The column arrives with a database update that an admin runs after a new version is published */
    private function coversReady(): bool
    {
        return SchemaReady::column('professional_courses', 'cover_path');
    }

    public function togglePublish(Request $request, ProfessionalCourse $course): RedirectResponse
    {
        $course->update(['is_published' => ! $course->is_published]);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة نشر الدورة.' : 'Course publish status updated.');
    }

    public function toggleFree(ProfessionalCourse $course): RedirectResponse
    {
        $course->update(['is_free' => ! $course->is_free]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? ($course->is_free ? 'الدورة مفتوحة الآن لجميع المعلمين.' : 'الدورة الآن للمشتركين فقط.')
            : ($course->is_free ? 'The course is open to all teachers.' : 'The course is for subscribers only.'));
    }

    public function toggleLessonFree(CourseLesson $lesson): RedirectResponse
    {
        $lesson->update(['is_free' => ! $lesson->is_free]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? ($lesson->is_free ? 'الدرس مجاني الآن للجميع.' : 'الدرس الآن للمشتركين فقط.')
            : ($lesson->is_free ? 'The lesson is free now.' : 'The lesson is for subscribers only.'));
    }

    public function destroyCourse(ProfessionalCourse $course): RedirectResponse
    {
        $cover = $course->cover_path;
        $items = CourseStandard::ready()
            ? CourseStandardItem::whereIn('course_standard_id', $course->standards()->select('id'))->pluck('file_path')
            : collect();
        $course->delete();
        $items->push($cover)->each(fn ($path) => $this->files->delete($path));

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الدورة.' : 'Course deleted.');
    }

    public function storeLesson(Request $request, ProfessionalCourse $course): RedirectResponse
    {
        $data = $this->lessonData($request, $course);
        $sent = $this->lessonFiles($request, $data);
        $nextOrder = $data['sort_order'] ?? (($course->lessons()->max('sort_order') ?? 0) + 1);

        $lesson = CourseLesson::create([
            'professional_course_id' => $course->id,
            ...$this->lessonTexts($data),
            ...$sent,
            'sort_order' => $nextOrder,
            'is_published' => true,
        ]);

        ActivityLogger::log('content', 'course.lesson_added', "Added lesson '{$lesson->title_ar}' to course '{$course->title_ar}'", $request->user(), $lesson, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم رفع الدرس وإضافته للدورة بنجاح.' : 'Lesson added to course.');
    }

    /** Files that are not sent again stay as they are */
    public function updateLesson(Request $request, CourseLesson $lesson): RedirectResponse
    {
        $data = $this->lessonData($request, $lesson->course);
        $sent = $this->lessonFiles($request, $data);
        $texts = $this->lessonTexts($data);

        // A new link takes the place of the uploaded video, which would otherwise keep playing
        if ($texts['video_url'] && $texts['video_url'] !== $lesson->video_url && ! isset($sent['video_path'])) {
            $sent['video_path'] = null;
        } elseif (isset($sent['video_path'])) {
            $texts['video_url'] = null;
        }
        $old = array_intersect_key($lesson->only(['video_path', 'attachment_path']), $sent);
        if (isset($texts['course_standard_id']) && $texts['course_standard_id'] !== $lesson->course_standard_id) {
            $texts['sort_order'] = (int) $lesson->course->lessons()->max('sort_order') + 1;
        }

        $lesson->update([...$texts, ...$sent]);
        foreach ($old as $path) {
            $this->files->delete($path);
        }

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حفظ الدرس.' : 'Lesson saved.');
    }

    /** One place up or down among the lessons of the same standard */
    public function moveLesson(Request $request, CourseLesson $lesson): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $rows = $lesson->course->lessons()
            ->when(CourseStandard::ready(), fn ($q) => $q->where('course_standard_id', $lesson->course_standard_id))
            ->get();
        Reorder::move($rows, $lesson, $data['direction']);

        return back();
    }

    private function lessonData(Request $request, ProfessionalCourse $course): array
    {
        if ($request->filled('duration')) {
            $request->merge(['duration' => strtr(trim((string) $request->input('duration')), array_combine(
                ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], array_map('strval', range(0, 9))
            ))]);
        }

        return $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'video_url' => ['nullable', 'string', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimes:mp4,webm,mov', 'max:102400'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,zip', 'max:25600'],
            'r2_video_key' => ['nullable', 'string', 'max:500'],
            'r2_attachment_key' => ['nullable', 'string', 'max:500'],
            'r2_attachment_name' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            // 10:27, 1:05:00, or minutes alone
            'duration' => ['nullable', 'string', 'regex:/\A\d{1,3}(:[0-5]\d){0,2}\z/'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            ...(CourseStandard::ready() ? ['course_standard_id' => [
                'nullable', 'integer', Rule::exists('course_standards', 'id')->where('professional_course_id', $course->id),
            ]] : []),
        ], [
            'duration.regex' => app()->getLocale() === 'ar' ? 'اكتب المدة مثل 10:27.' : 'Write the length like 10:27.',
        ]);
    }

    private function lessonTexts(array $data): array
    {
        $minutes = ($data['duration_minutes'] ?? null) ?: null;
        $seconds = $minutes ? $minutes * 60 : null;
        if (($data['duration'] ?? null) !== null) {
            $parts = array_map('intval', explode(':', $data['duration']));
            $seconds = count($parts) === 1 ? $parts[0] * 60 : array_reduce($parts, fn ($sum, $part) => $sum * 60 + $part, 0);
            $minutes = $seconds ? max(1, (int) round($seconds / 60)) : null;
        }

        return [
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description' => ($data['description'] ?? null) ?: null,
            'video_url' => ($data['video_url'] ?? null) ?: null,
            'duration_minutes' => $minutes,
            ...(CourseStandard::ready() ? [
                'duration_seconds' => $seconds ?: null,
                'course_standard_id' => isset($data['course_standard_id']) ? (int) $data['course_standard_id'] : null,
            ] : []),
        ];
    }

    /** @return array<string, string> only the files that were sent with this request */
    private function lessonFiles(Request $request, array $data): array
    {
        $videoPath = null;
        if (! empty($data['r2_video_key'])) {
            $videoPath = $this->files->fromDirectUpload($data['r2_video_key'], 'course-videos', 'video_file');
        } elseif ($request->hasFile('video_file')) {
            $videoPath = $this->files->store($request->file('video_file'), 'course-videos', 'video_file');
        }

        $attachmentPath = null;
        $attachmentName = null;
        if (! empty($data['r2_attachment_key'])) {
            $attachmentPath = $this->files->fromDirectUpload($data['r2_attachment_key'], 'course-attachments', 'attachment_file');
            $attachmentName = ($data['r2_attachment_name'] ?? null) ?: basename($data['r2_attachment_key']);
        } elseif ($request->hasFile('attachment_file')) {
            $attachmentPath = $this->files->store($request->file('attachment_file'), 'course-attachments', 'attachment_file');
            $attachmentName = $request->file('attachment_file')->getClientOriginalName();
        }

        return [
            ...($videoPath ? ['video_path' => $videoPath] : []),
            ...($attachmentPath ? ['attachment_path' => $attachmentPath, 'attachment_name' => $attachmentName] : []),
        ];
    }

    public function destroyLesson(CourseLesson $lesson): RedirectResponse
    {
        $this->files->delete($lesson->video_path);
        $this->files->delete($lesson->attachment_path);

        $lesson->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الدرس.' : 'Lesson deleted.');
    }
}
