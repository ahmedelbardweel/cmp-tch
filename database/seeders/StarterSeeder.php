<?php

namespace Database\Seeders;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\Role;
use App\Models\Subject;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\WeeklyDistribution;
use Illuminate\Database\Seeder;

/**
 * A very small example that explains the site: one road from the year down to a published file, in the
 * order the owner follows. The description of every item says what it is an example of.
 * An admin adds it from the site while the site has no subjects. Lists that are already there are used.
 */
class StarterSeeder extends Seeder
{
    private const MIME = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'pdf' => 'application/pdf',
    ];

    public static function canRun(): bool
    {
        return ! Curriculum::exists() && ! ContentItem::exists();
    }

    public function run(): void
    {
        if (! self::canRun()) {
            return;
        }

        // 1. The year and its semesters. The site opens on the current ones.
        $year = AcademicYear::where('is_current', true)->first() ?? AcademicYear::latest('id')->first()
            ?? AcademicYear::create(['name_ar' => '2026–2027', 'name_en' => '2026–2027', 'is_active' => true]);
        $year->update(['is_current' => true]);
        if (! $year->semesters()->exists()) {
            foreach ([['الفصل الأول', 'First semester'], ['الفصل الثاني', 'Second semester']] as $i => [$ar, $en]) {
                $year->semesters()->create(['name_ar' => $ar, 'name_en' => $en, 'sort_order' => $i + 1, 'is_active' => true]);
            }
        }
        $semester = $year->semesters()->where('is_current', true)->first() ?? $year->semesters()->first();
        $semester->update(['is_current' => true]);

        // 2 to 4. Stages, grades, a track for high school only, and subjects
        $primary = $this->place('الابتدائية', 'Elementary', 1, 'السادس الابتدائي', 'Grade 6');
        $middle = $this->place('المتوسطة', 'Middle', 2, 'الأول المتوسط', 'Grade 7');
        $high = $this->place('الثانوية', 'High', 3, 'الثاني الثانوي', 'Grade 11');
        $high['stage']->update(['has_tracks' => true]);
        $track = AcademicTrack::firstOrCreate(
            ['educational_stage_id' => $high['stage']->id, 'name_ar' => 'مسار علوم الحاسب والهندسة'],
            ['name_en' => 'Computer science and engineering', 'sort_order' => 1, 'is_active' => true],
        );
        $skills = $this->subject('المهارات الرقمية', 'Digital Skills', 'DIG');
        $data = $this->subject('علم البيانات', 'Data Science', 'DATA');

        $link = fn (array $place, Subject $subject, ?AcademicTrack $track = null) => Curriculum::create([
            'academic_year_id' => $year->id, 'semester_id' => $semester->id,
            'educational_stage_id' => $place['stage']->id, 'grade_id' => $place['grade']->id,
            'academic_track_id' => $track?->id, 'subject_id' => $subject->id,
        ]);
        $first = $link($middle, $skills);
        $sixth = $link($primary, $skills);
        $second = $link($high, $data, $track);

        // 5. Services: one of them is free for everyone and open to students
        $plan = $this->service('preparation', 'تحضير الدرس', 'Lesson plans', 1);
        $slides = $this->service('presentation', 'العرض التقديمي', 'Presentations', 2);
        $sheet = $this->service('worksheet', 'أوراق العمل', 'Worksheets', 3, free: true);
        $exam = $this->service('exam', 'الاختبارات والأسئلة', 'Exams and questions', 4);

        // 6. Content. The middle school subject shows every case, the other two only show the place.
        $this->item($first, $plan, 'تحضير: مقدمة في لغة بايثون', 'مثال على ملف Word. للمشتركين فقط.', 'python-intro-plan.docx');
        $this->item($first, $slides, 'عرض: مقدمة في لغة بايثون', 'مثال على ملف PowerPoint للمشتركين.', 'python-intro-slides.pptx');
        $this->item($first, $slides, 'عرض: المتغيرات والإدخال', 'الخدمة للمشتركين، وهذا الملف وحده مجاني.', 'python-input-slides.pptx', ['free_access' => true]);
        $this->item($first, $sheet, 'ورقة عمل: مقدمة في لغة بايثون', 'ملف PDF. هذه الخدمة مجانية وتظهر للطلاب.', 'python-intro-worksheet.pdf');
        $this->item($first, $exam, 'أسئلة عن لغة بايثون', 'مثال على أسئلة مكتوبة داخل الموقع بلا ملف. وهي مجانية.', null, [
            'free_access' => true,
            'body' => "1. ما ناتج print(4 + 6)؟\nالإجابة: 10\n\n2. ما ناتج print(\"4 + 6\")؟\nالإجابة: 4 + 6، لأن ما بين علامتي التنصيص نص.\n\n3. ماذا يفعل السطر الذي يبدأ بالرمز #؟\nالإجابة: هو ملاحظة للمبرمج ولا يُنفّذ.",
        ]);
        $this->item($first, $exam, 'اختبار قصير: مقدمة في لغة بايثون', 'مثال على مسودة: لا يراها المعلم حتى تضغط «اعتماد ونشر».', 'python-intro-quiz.pdf', ['status' => ContentItem::STATUS_DRAFT]);

        $this->item($sixth, $plan, 'تحضير: التخزين السحابي', 'مثال على مادة في مرحلة أخرى.', 'cloud-storage-plan.docx');
        $this->item($sixth, $sheet, 'ورقة عمل: التخزين السحابي', 'مجانية، لأن خدمة أوراق العمل كلها مجانية.', 'cloud-storage-worksheet.pdf');
        $this->item($second, $plan, 'تحضير: تنظيف البيانات', 'مثال على مادة ثانوية مرتبطة بمسار.', 'data-cleaning-plan.docx');

        foreach (['مقدمة في لغة بايثون', 'المتغيرات والإدخال', 'مراجعة واختبار قصير'] as $i => $title) {
            WeeklyDistribution::create(['curriculum_id' => $first->id, 'week_number' => $i + 1, 'title_ar' => $title]);
        }

        // 7. Hidden until the owner sets the price, because buyers pay real money
        SubscriptionPlan::firstOrCreate(['slug' => 'starter-example'], [
            'name_ar' => 'باقة شهرية (مثال)', 'name_en' => 'Monthly plan (example)',
            'description_ar' => 'عدّل الاسم والسعر، ثم فعّل الباقة لتظهر للمعلمين.',
            'description_en' => 'Edit the name and price, then turn it on for teachers to see.',
            'price' => 49, 'currency' => 'SAR', 'duration_days' => 30, 'max_devices' => 2,
            'features_ar' => ['كل ملفات المواد', 'جهازان'], 'features_en' => ['Every subject file', '2 devices'],
            'is_active' => false, 'sort_order' => 1,
        ]);
    }

    /** @return array{stage: EducationalStage, grade: \App\Models\Grade} */
    private function place(string $stage, string $stageEn, int $order, string $grade, string $gradeEn): array
    {
        $row = EducationalStage::firstOrCreate(['name_ar' => $stage], ['name_en' => $stageEn, 'sort_order' => $order, 'is_active' => true]);

        return ['stage' => $row, 'grade' => $row->grades()->firstOrCreate(['name_ar' => $grade], ['name_en' => $gradeEn, 'sort_order' => 1, 'is_active' => true])];
    }

    private function subject(string $ar, string $en, string $code): Subject
    {
        return Subject::where('name_ar', $ar)->orWhere('code', $code)->first()
            ?? Subject::create(['name_ar' => $ar, 'name_en' => $en, 'code' => $code, 'is_active' => true]);
    }

    private function service(string $slug, string $ar, string $en, int $order, bool $free = false): ContentType
    {
        // One the owner already added keeps its own settings
        return ContentType::where('slug', $slug)->orWhere('name_ar', $ar)->first()
            ?? ContentType::create([
                'slug' => $slug, 'name_ar' => $ar, 'name_en' => $en, 'sort_order' => $order, 'is_active' => true,
                'free_scope' => $free ? ContentType::FREE_ALL : ContentType::FREE_NONE, 'for_students' => $free,
            ]);
    }

    private function item(Curriculum $place, ContentType $service, string $title, string $about, ?string $file, array $extra = []): void
    {
        $admin = User::where('role_id', Role::where('slug', Role::ADMIN)->value('id'))->orderBy('id')->value('id');
        $published = ($extra['status'] ?? ContentItem::STATUS_PUBLISHED) === ContentItem::STATUS_PUBLISHED;
        $item = ContentItem::create([
            ...$place->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id']),
            'content_type_id' => $service->id, 'title' => $title, 'description' => $about,
            'status' => ContentItem::STATUS_PUBLISHED, 'created_by' => $admin,
            'reviewed_by' => $published ? $admin : null, 'published_at' => $published ? now() : null,
            ...$extra,
        ]);
        if ($file) {
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            $item->attachments()->create([
                'original_name' => str_replace(':', ' -', $title).'.'.$extension, 'file_path' => 'sample:'.$file,
                'extension' => $extension, 'mime_type' => self::MIME[$extension],
                'file_size' => filesize(resource_path('samples/'.$file)), 'uploaded_by' => $admin,
            ]);
        }
    }
}
