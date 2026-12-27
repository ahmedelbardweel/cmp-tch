<?php

namespace App\Http\Controllers;

use App\Models\CourseLesson;
use App\Models\CourseLessonProgress;
use App\Models\ProfessionalCourse;
use App\Services\ActivityLogger;
use App\Services\R2StorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfessionalCourseController extends Controller
{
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

        $courses = ProfessionalCourse::where('is_published', true)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->map(function (ProfessionalCourse $course) use ($completedIds) {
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
                    'total_lessons' => $totalLessons,
                    'completed_lessons' => $completedCount,
                    'total_minutes' => $totalMinutes,
                    'progress_percent' => $progressPercent,
                ];
            });

        return Inertia::render('Courses/Index', [
            'courses' => $courses,
        ]);
    }

    /**
     * Teacher: Course Player & Lesson Navigation Workspace.
     */
    public function show(Request $request, ProfessionalCourse $course): Response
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

        $completedIds = CourseLessonProgress::where('user_id', $user->id)
            ->whereIn('course_lesson_id', $lessons->pluck('id'))
            ->where('is_completed', true)
            ->pluck('course_lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requestedLessonId = $request->integer('lesson') ?: null;
        $currentLesson = $requestedLessonId
            ? $lessons->firstWhere('id', $requestedLessonId)
            : ($lessons->first(fn ($l) => ! in_array((int) $l->id, $completedIds, true)) ?? $lessons->first());

        $totalLessons = $lessons->count();
        $completedCount = count($completedIds);
        $progressPercent = $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0;

        $allCourses = ProfessionalCourse::where('is_published', true)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        $allCompletedIds = CourseLessonProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->pluck('course_lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return Inertia::render('Courses/Show', [
            'course' => $course,
            'lessons' => $lessons,
            'allCourses' => $allCourses,
            'currentLesson' => $currentLesson,
            'completedLessonIds' => $allCompletedIds,
            'progress' => [
                'total' => $totalLessons,
                'completed' => $completedCount,
                'percent' => $progressPercent,
            ],
        ]);
    }

    public function __construct(private readonly R2StorageService $r2) {}

    /**
     * Stream uploaded lesson video with proper HTTP 206 Range support (enables seeking & playback speed).
     */
    public function streamVideo(Request $request, CourseLesson $lesson): StreamedResponse|RedirectResponse
    {
        $lesson->loadMissing('course');
        if (! $lesson->video_path || (! $lesson->course?->is_published && ! $request->user()->hasPermission('content.view'))) {
            abort(404);
        }

        if (str_starts_with($lesson->video_path, 'r2:') && $this->r2->isConfigured()) {
            $key = substr($lesson->video_path, 3);

            return redirect()->away($this->r2->presignedStreamUrl($key, 3600));
        }

        $fullPath = public_path(ltrim($lesson->video_path, '/'));
        if (! is_file($fullPath)) {
            abort(404);
        }

        $fileSize = filesize($fullPath);
        $mime = mime_content_type($fullPath) ?: 'video/mp4';

        $start = 0;
        $end = $fileSize - 1;
        $status = 200;

        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=3600',
        ];

        if ($rangeHeader = $request->header('Range')) {
            if (preg_match('/bytes=(\d*)-(\d*)/', $rangeHeader, $matches)) {
                if ($matches[1] !== '') {
                    $start = (int) $matches[1];
                }
                if ($matches[2] !== '') {
                    $end = (int) $matches[2];
                }
                if ($start > $end || $start >= $fileSize) {
                    abort(416);
                }
                $end = min($end, $fileSize - 1);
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
        $courses = ProfessionalCourse::with(['lessons'])
            ->withCount('lessons')
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        return Inertia::render('Courses/Manage', [
            'courses' => $courses,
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
        ]);

        $course = ProfessionalCourse::create([
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description_ar' => ($data['description_ar'] ?? null) ?: null,
            'description_en' => ($data['description_en'] ?? null) ?: null,
            'instructor_name' => ($data['instructor_name'] ?? null) ?: null,
            'is_published' => (bool) ($data['is_published'] ?? true),
            'created_by' => $request->user()->id,
        ]);

        ActivityLogger::log('content', 'course.created', "Created professional course: {$course->title_ar}", $request->user(), $course, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الدورة المهنية بنجاح.' : 'Professional course created.');
    }

    public function togglePublish(Request $request, ProfessionalCourse $course): RedirectResponse
    {
        $course->update(['is_published' => ! $course->is_published]);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة نشر الدورة.' : 'Course publish status updated.');
    }

    public function destroyCourse(ProfessionalCourse $course): RedirectResponse
    {
        $course->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الدورة المهنية.' : 'Course deleted.');
    }

    public function storeLesson(Request $request, ProfessionalCourse $course): RedirectResponse
    {
        $data = $request->validate([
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
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $videoPath = null;
        if (! empty($data['r2_video_key'])) {
            $videoPath = 'r2:'.$data['r2_video_key'];
        } elseif ($request->hasFile('video_file')) {
            $dir = public_path('uploads/courses/videos');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('video_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'mp4');
            $stored = 'course-'.$course->id.'-'.time().'-'.Str::lower(Str::random(5)).'.'.$ext;
            $file->move($dir, $stored);
            $videoPath = '/uploads/courses/videos/'.$stored;
        }

        $attachmentPath = null;
        $attachmentName = null;
        if (! empty($data['r2_attachment_key'])) {
            $attachmentPath = 'r2:'.$data['r2_attachment_key'];
            $attachmentName = ($data['r2_attachment_name'] ?? null) ?: basename($data['r2_attachment_key']);
        } elseif ($request->hasFile('attachment_file')) {
            $dir = public_path('uploads/courses/files');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('attachment_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
            $attachmentName = $file->getClientOriginalName();
            $stored = 'lesson-'.$course->id.'-'.time().'-'.Str::lower(Str::random(5)).'.'.$ext;
            $file->move($dir, $stored);
            $attachmentPath = '/uploads/courses/files/'.$stored;
        }

        $nextOrder = $data['sort_order'] ?? (($course->lessons()->max('sort_order') ?? 0) + 1);

        $lesson = CourseLesson::create([
            'professional_course_id' => $course->id,
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description' => ($data['description'] ?? null) ?: null,
            'video_url' => ($data['video_url'] ?? null) ?: null,
            'video_path' => $videoPath,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'duration_minutes' => ($data['duration_minutes'] ?? null) ?: null,
            'sort_order' => $nextOrder,
            'is_published' => true,
        ]);

        ActivityLogger::log('content', 'course.lesson_added', "Added lesson '{$lesson->title_ar}' to course '{$course->title_ar}'", $request->user(), $lesson, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم رفع الدرس وإضافته للدورة بنجاح.' : 'Lesson added to course.');
    }

    public function destroyLesson(CourseLesson $lesson): RedirectResponse
    {
        if ($lesson->video_path) {
            if (str_starts_with($lesson->video_path, 'r2:')) {
                try {
                    $this->r2->deleteObject(substr($lesson->video_path, 3));
                } catch (\Throwable) {
                }
            } elseif (is_file(public_path(ltrim($lesson->video_path, '/')))) {
                @unlink(public_path(ltrim($lesson->video_path, '/')));
            }
        }
        if ($lesson->attachment_path) {
            if (str_starts_with($lesson->attachment_path, 'r2:')) {
                try {
                    $this->r2->deleteObject(substr($lesson->attachment_path, 3));
                } catch (\Throwable) {
                }
            } elseif (is_file(public_path(ltrim($lesson->attachment_path, '/')))) {
                @unlink(public_path(ltrim($lesson->attachment_path, '/')));
            }
        }

        $lesson->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الدرس.' : 'Lesson deleted.');
    }
}
