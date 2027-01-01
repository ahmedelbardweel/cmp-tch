<?php

namespace App\Http\Controllers;

use App\Models\CourseStandard;
use App\Models\CourseStandardItem;
use App\Models\ProfessionalCourse;
use App\Services\FileFacts;
use App\Services\PrivateFileStorage;
use App\Services\SubscriptionAccessService;
use App\Support\Reorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** The standards of a course, with their tests and files */
class CourseStandardController extends Controller
{
    /** The standards of the computer licence exam, in the order of the owner's book */
    public const COMPUTER = [
        ['الرياضيات', 'Mathematics'], ['التصميم المنطقي', 'Logic Design'], ['عمارة الحاسب', 'Computer Architecture'], ['الشبكات', 'Networks'],
        ['البرمجة', 'Programming'], ['قواعد البيانات', 'Databases'], ['الأمن السيبراني', 'Cybersecurity'], ['أنظمة التشغيل', 'Operating Systems'],
        ['البرامج', 'Software'], ['أخلاقيات المستخدم', 'User Ethics'], ['التعلم الإلكتروني', 'E-Learning'], ['الاستراتيجيات', 'Strategies'],
        ['المناهج الدراسية', 'Curricula'], ['الأبحاث الحديثة', 'Recent Research'], ['الخوارزميات', 'Algorithms'], ['تحليل البيانات', 'Data Analysis'],
    ];

    public function __construct(
        private readonly PrivateFileStorage $files,
        private readonly SubscriptionAccessService $access,
    ) {}

    public function store(Request $request, ProfessionalCourse $course): RedirectResponse
    {
        $course->standards()->create([
            ...$this->names($request),
            'sort_order' => (int) $course->standards()->max('sort_order') + 1,
        ]);

        return $this->done('تمت إضافة المعيار.', 'Standard added.');
    }

    /** Adds the sixteen computer standards to a course that has none */
    public function storeComputer(ProfessionalCourse $course): RedirectResponse
    {
        DB::transaction(function () use ($course) {
            ProfessionalCourse::whereKey($course->id)->lockForUpdate()->first();
            if ($course->standards()->exists()) {
                return;
            }
            foreach (self::COMPUTER as $i => [$ar, $en]) {
                $n = $i + 1;
                $course->standards()->create(['title_ar' => "المعيار {$n}: {$ar}", 'title_en' => "Standard {$n}: {$en}", 'sort_order' => $n]);
            }
        });

        return $this->done('تمت إضافة معايير الحاسب.', 'Computer standards added.');
    }

    public function update(Request $request, CourseStandard $standard): RedirectResponse
    {
        $standard->update($this->names($request));

        return $this->done('تم حفظ المعيار.', 'Standard saved.');
    }

    public function move(Request $request, CourseStandard $standard): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        Reorder::move($standard->course->standards()->get(), $standard, $data['direction']);

        return back();
    }

    public function toggleFree(CourseStandard $standard): RedirectResponse
    {
        $standard->update(['is_free' => ! $standard->is_free]);

        return $standard->is_free
            ? $this->done('المعيار مفتوح الآن لجميع المعلمين.', 'The standard is open to all teachers.')
            : $this->done('المعيار الآن للمشتركين فقط.', 'The standard is for subscribers only.');
    }

    /** Lessons stay in the course without a standard; tests and files go with it */
    public function destroy(CourseStandard $standard): RedirectResponse
    {
        $paths = $standard->items()->pluck('file_path');
        DB::transaction(function () use ($standard) {
            $standard->lessons()->update(['course_standard_id' => null]);
            $standard->items()->delete();
            $standard->delete();
        });
        $paths->each(fn ($path) => $this->files->delete($path));

        return $this->done('تم حذف المعيار، ودروسه باقية في الدورة.', 'Standard deleted. Its lessons stay in the course.');
    }

    public function storeItem(Request $request, CourseStandard $standard): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in([CourseStandardItem::TEST, CourseStandardItem::FILE])],
            'title' => ['required', 'string', 'max:200'],
            'url' => ['nullable', 'required_without_all:file,r2_key', 'url:http,https', 'max:500'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,zip', 'max:25600'],
            'r2_key' => ['nullable', 'string', 'max:500'],
            'r2_name' => ['nullable', 'string', 'max:255'],
        ], [
            'url.required_without_all' => app()->getLocale() === 'ar' ? 'ضع رابطًا أو اختر ملفًا.' : 'Add a link or choose a file.',
        ]);

        $path = $name = null;
        if (! empty($data['r2_key'])) {
            $path = $this->files->fromDirectUpload($data['r2_key'], 'course-attachments', 'file');
            $name = ($data['r2_name'] ?? null) ?: basename($data['r2_key']);
        } elseif ($request->hasFile('file')) {
            $path = $this->files->store($request->file('file'), 'course-attachments', 'file');
            $name = $request->file('file')->getClientOriginalName();
        }

        $standard->items()->create([
            'kind' => $data['kind'],
            'title' => $data['title'],
            'url' => $path ? null : $data['url'],
            'file_path' => $path,
            'file_name' => $name,
        ]);

        return $data['kind'] === CourseStandardItem::TEST
            ? $this->done('تمت إضافة الاختبار.', 'Test added.')
            : $this->done('تمت إضافة الملف.', 'File added.');
    }

    public function destroyItem(CourseStandardItem $item): RedirectResponse
    {
        $path = $item->file_path;
        $item->delete();
        $this->files->delete($path);

        return $this->done('تم الحذف.', 'Deleted.');
    }

    /** Teacher: open a test or a file. The address is only given after the access check. */
    public function openItem(Request $request, CourseStandardItem $item): SymfonyResponse
    {
        $standard = $item->standard()->with('course')->firstOrFail();
        $user = $request->user();
        abort_unless($standard->course->is_published || $user->hasPermission('content.view'), 404);

        if (! $standard->is_free && ! $this->access->courseCheck($user)($standard->course)) {
            return redirect()->route('subscriptions.index')->with('error', app()->getLocale() === 'ar'
                ? 'هذا المحتوى للمشتركين. اختر باقة تشمل الدورة للمتابعة.'
                : 'This is for subscribers. Choose a plan that includes the course.');
        }

        if ($item->file_path) {
            app(FileFacts::class)->count($item, $request);
        }

        return $item->file_path
            ? $this->files->response($item->file_path, $item->file_name ?: basename($item->file_path))
            : redirect()->away($item->url);
    }

    private function names(Request $request): array
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
        ]);

        return ['title_ar' => $data['title_ar'], 'title_en' => ($data['title_en'] ?? null) ?: null];
    }

    private function done(string $ar, string $en): RedirectResponse
    {
        return back()->with('success', app()->getLocale() === 'ar' ? $ar : $en);
    }
}
