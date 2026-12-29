<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CourseLesson;
use App\Models\Curriculum;
use App\Models\Grade;
use App\Models\AcademicTrack;
use App\Models\NewsPost;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\StoreCategory;
use App\Models\StoreProduct;
use App\Models\Subject;
use App\Models\User;
use App\Models\WeeklyDistribution;
use Illuminate\Database\Seeder;

/**
 * The whole site, ready for the owner to replace files and add more: the years, stages, grades, tracks and
 * subjects, content in every subject, plans, the store, courses and news.
 * It adds no invented teachers, sales or reviews. An admin runs it from the site while there are no subjects.
 * Rows are written many at a time, because the host's database is far from the site.
 */
class FullSeeder extends Seeder
{
    private const MIME = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pdf' => 'application/pdf',
    ];

    private ?int $admin = null;

    /** @var list<array<string, mixed>> content waiting to be written, "file" is its file in resources/samples */
    private array $items = [];

    public static function canRun(): bool
    {
        return ! Curriculum::exists() && ! ContentItem::exists();
    }

    public function run(): void
    {
        if (! self::canRun()) {
            return;
        }

        $this->admin = User::where('role_id', Role::where('slug', Role::ADMIN)->value('id'))->orderBy('id')->value('id');
        $this->call([LandingSeeder::class, SubscriptionPlansSeeder::class], silent: true);
        $this->content($this->subjects());
        $this->licence();
        $this->courses();
        $this->news();
        $this->store();
    }

    /** @return array<int, array{Curriculum, array<int, mixed>}> every subject in the order of computer_curricula.php, with its row there */
    private function subjects(): array
    {
        [$year, $semesters] = app(EducationalSystemSeeder::class)->lists();
        // The site opens on one year. The next one is ready and hidden until the owner turns it on.
        AcademicYear::where('id', '!=', $year->id)->update(['is_current' => false]);
        $next = AcademicYear::firstOrCreate(['name_ar' => '1449–1450 هـ'], ['name_en' => '2027–2028', 'is_current' => false, 'is_active' => false]);
        foreach ([['الفصل الدراسي الأول', 'First Semester'], ['الفصل الدراسي الثاني', 'Second Semester']] as $i => [$ar, $en]) {
            $next->semesters()->firstOrCreate(['name_ar' => $ar], ['name_en' => $en, 'sort_order' => $i + 1, 'is_current' => $i === 0]);
        }

        $grades = Grade::get()->keyBy('name_ar');
        $tracks = AcademicTrack::pluck('id', 'name_ar');
        $names = Subject::pluck('id', 'code');
        $now = ['created_at' => now(), 'updated_at' => now()];
        $rows = require database_path('data/computer_curricula.php');

        Curriculum::insert(array_map(fn ($row) => [
            'academic_year_id' => $year->id, 'semester_id' => $semesters[$row[2]],
            'educational_stage_id' => $grades[$row[0]]->educational_stage_id, 'grade_id' => $grades[$row[0]]->id,
            'academic_track_id' => $row[1] ? $tracks[$row[1]] : null, 'subject_id' => $names[$row[3]], ...$now,
        ], $rows));
        $key = fn ($grade, $track, $semester, $subject) => "{$grade}-{$track}-{$semester}-{$subject}";
        $here = Curriculum::get()->keyBy(fn ($c) => $key($c->grade_id, $c->academic_track_id, $c->semester_id, $c->subject_id));
        $subjects = array_map(fn ($row) => [
            $here[$key($grades[$row[0]]->id, $row[1] ? $tracks[$row[1]] : null, $semesters[$row[2]], $names[$row[3]])], $row,
        ], $rows);

        $weeks = [];
        foreach ($subjects as [$curriculum, $row]) {
            foreach (['التهيئة والاختبار التشخيصي', ...array_merge(...array_values($row[4])), 'المراجعة العامة'] as $i => $title) {
                $weeks[] = ['curriculum_id' => $curriculum->id, 'week_number' => $i + 1, 'title_ar' => $title, ...$now];
            }
        }
        WeeklyDistribution::insert($weeks);

        return $subjects;
    }

    /** @param  array<int, array{Curriculum, array<int, mixed>}>  $subjects */
    private function content(array $subjects): void
    {
        $examples = require database_path('data/example_files.php');
        $lessons = collect(require database_path('data/computer_lessons.php'))
            ->groupBy(fn ($l) => "{$l['grade']}-{$l['semester']}-{$l['subject']}");
        $shown = null;

        foreach ($subjects as $i => [$place, $row]) {
            $this->forEverySubject($place, sprintf('subject-%02d', $i + 1), $examples);
            foreach ($lessons->get("{$row[0]}-{$row[2]}-{$row[3]}", []) as $n => $lesson) {
                $this->lesson($place, $lesson, $n === 0);
            }
            if ($row[0] === 'الأول المتوسط' && $row[2] === 1) {
                $shown = $place;
            }
        }
        $this->everyService($shown, $examples);
        $this->write();
    }

    /** Plans written for the subject itself, and forms any computer teacher needs */
    private function forEverySubject(Curriculum $place, string $file, array $examples): void
    {
        $edit = 'الموضوعات مقترحة. راجعها مع كتاب هذا العام ثم عدّلها.';
        $this->add($place, 'curriculum-plan', 'توزيع المنهج', $edit, "{$file}-curriculum-plan.docx");
        $this->add($place, 'content-plan', 'خطوط المحتوى', $edit, "{$file}-content-plan.docx");
        $this->add($place, 'weekly-plan', 'الخطة الأسبوعية للفصل كله', $edit, "{$file}-weekly-plan.docx");
        $this->add($place, 'basic-skills', 'قائمة المهارات الأساسية', $edit, "{$file}-basic-skills.docx");
        $this->add($place, 'final-exam', 'جدول مواصفات الاختبار النهائي', 'وزّع عليه أسئلتك قبل كتابة الاختبار.', "{$file}-final-exam.docx");
        $this->add($place, 'results-analysis', 'تحليل نتائج الاختبار', 'اكتب الدرجات، ويحسب الملف المتوسط والفئات.', 'tool-results-analysis.xlsx');
        $this->add($place, 'item-analysis', 'تحليل فقرات الاختبار', 'يحسب سهولة كل سؤال وتمييزه.', 'tool-item-analysis.xlsx');
        $this->add($place, 'active-learning-record', 'سجل التعلم النشط', 'سجل لأربعين طالبًا وثمانية أنشطة.', 'tool-active-record.xlsx');
        $this->add($place, 'online-portfolio', 'ملف الإنجاز الإلكتروني: قالب', 'عرض تقديمي تكتب فيه أعمالك.', 'tool-portfolio.pptx');
        foreach ($examples as $key => $example) {
            if ($example[1] === 'general') {
                $this->add($place, $example[0], $example[2], 'قالب جاهز للتعديل.', "example-{$key}.docx", isset($example[4]) ? true : null);
            }
        }
    }

    /** The files and texts of one lesson. As in the owner's list, the first lesson of a subject is free. */
    private function lesson(Curriculum $place, array $l, bool $first): void
    {
        $free = $first ? true : null;
        $name = $l['lesson'];
        $this->add($place, 'preparation', "تحضير: {$name}", 'الأهداف والتهيئة والعرض والتقويم.', "{$l['slug']}-plan.docx", $free);
        $this->add($place, 'presentation', "عرض: {$name}", 'عرض الدرس مع نشاط وسؤال تحقق.', "{$l['slug']}-slides.pptx", $free);
        $this->add($place, 'worksheet', "ورقة عمل: {$name}", 'جاهزة للطباعة مع الحل.', "{$l['slug']}-worksheet.pdf", $free, students: $first);
        $this->add($place, 'paper-assessment', "تقويم: {$name}", 'أسئلة قصيرة مع نموذج الإجابة.', "{$l['slug']}-quiz.pdf", $free);

        $letters = ['أ', 'ب', 'ج', 'د'];
        $questions = [
            ...array_map(fn ($q) => [$q[0]."\n".implode("\n", array_map(fn ($c, $n) => "{$letters[$n]}) {$c}", $q[1], array_keys($q[1]))), $letters[$q[2]].') '.$q[1][$q[2]]], $l['mcq']),
            ...array_map(fn ($q) => ["صواب أم خطأ: {$q[0]}", $q[1] ? 'صواب' : 'خطأ'], $l['tf']),
            $l['essay'],
        ];
        $numbered = fn (array $lines) => implode("\n", array_map(fn ($line, $n) => ($n + 1).'. '.$line, $lines, array_keys($lines)));
        $this->add($place, 'question-bank', "أسئلة: {$name}", 'أسئلة مع إجاباتها، تنسخها إلى اختبارك.', null, $free,
            text: implode("\n\n", array_map(fn ($q, $n) => ($n + 1).". {$q[0]}\nالإجابة: {$q[1]}", $questions, array_keys($questions))));

        // The lesson that shows every service has a file for each of these
        if ($l['slug'] === 'data-units') {
            return;
        }
        $this->add($place, 'goals', "أهداف درس {$name}", 'أهداف يمكن قياسها.', null, text: $numbered($l['goals']));
        $this->add($place, 'summary', "ملخص: {$name}", 'أهم أفكار الدرس.', null, $free, students: $first,
            text: implode("\n\n", array_map(fn ($idea) => "{$idea[0]}\n{$idea[1]}", $l['ideas'])));
        $this->add($place, 'class-activities', "نشاط: {$name}", $l['activity'][0], null, $free, text: $numbered($l['activity'][1]));
    }

    /** One subject has something in every service, so the owner sees where each one appears */
    private function everyService(Curriculum $place, array $examples): void
    {
        foreach ($examples as $key => [$type, $where, $title]) {
            if ($where !== 'general') {
                // The first unit is free, as in the owner's list
                $this->add($place, $type, $title, 'ملف قصير تعدّله أو تستبدله.', "example-{$key}.docx", $where === 'subject' ? null : true);
            }
        }

        $data = collect(require database_path('data/computer_lessons.php'))->keyBy('slug');
        $form = 'انسخ الأسئلة إلى النموذج الإلكتروني الذي تستخدمه.';
        foreach ([
            ['online-homework', 'واجب إلكتروني: وحدات قياس البيانات', 'data-units', true],
            ['online-assessment', 'تقويم إلكتروني: مقدمة في لغة بايثون', 'python-intro', null],
            ['homework-repeat', 'واجب يُعاد: المتغيرات والإدخال', 'python-input', null],
            ['learning-loss-online', 'فاقد تعليمي: مكونات جهاز الحاسب', 'computer-parts', true],
        ] as [$type, $title, $slug, $free]) {
            $this->add($place, $type, $title, $form, null, $free, text: implode("\n\n", array_map(
                fn ($q, $n) => ($n + 1).". {$q[0]}\n- ".implode("\n- ", $q[1])."\nالإجابة: {$q[1][$q[2]]}", $data[$slug]['mcq'], array_keys($data[$slug]['mcq'])
            )));
        }

        // Only the owner has these: drafts that no teacher sees
        foreach ([
            ['student-book', 'كتاب الطالب'], ['teacher-guide', 'دليل المعلم'], ['book-solutions', 'حلول كتاب الطالب'],
            ['book-attachments', 'مرفقات المنهج'], ['lab-backup', 'نسخة احتياطية للمعمل'],
        ] as [$type, $title]) {
            $this->add($place, $type, "{$title}: أضف ملفك", 'مسودة لا يراها المعلم. أضف الملف ثم انشرها.', null, draft: true);
        }
        foreach ([['story-video', 'فيديو قصة'], ['intro-video', 'فيديو مدخل الحصة'], ['explain-video', 'فيديو شرح محتوى الكتاب'], ['enrichment-video', 'فيديو إثرائي']] as [$type, $title]) {
            $this->add($place, $type, "{$title}: أضف الرابط", 'مسودة لا يراها المعلم. اكتب رابط الفيديو في النص ثم انشرها.', null, draft: true);
        }
    }

    private function add(Curriculum $place, string $service, string $title, string $about, ?string $file, ?bool $free = null, bool $students = false, ?string $text = null, bool $draft = false): void
    {
        $this->items[] = compact('place', 'service', 'title', 'about', 'file', 'free', 'students', 'text', 'draft');
    }

    private function write(): void
    {
        $services = ContentType::pluck('id', 'slug');
        $columns = ['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id'];
        $now = now();
        $stamps = ['created_at' => $now, 'updated_at' => $now];
        foreach (array_chunk($this->items, 100) as $c => $chunk) {
            ContentItem::insert(array_map(fn ($item, $i) => [
                ...$item['place']->only($columns), 'content_type_id' => $services[$item['service']],
                'title' => $item['title'], 'description' => $item['about'], 'body' => $item['text'],
                'free_access' => $item['free'], 'for_students' => $item['students'] ? true : null,
                'status' => $item['draft'] ? ContentItem::STATUS_DRAFT : ContentItem::STATUS_PUBLISHED,
                'created_by' => $this->admin, 'reviewed_by' => $item['draft'] ? null : $this->admin,
                'published_at' => $item['draft'] ? null : $now->copy()->subSeconds($c * 100 + $i), ...$stamps,
            ], $chunk, array_keys($chunk)));
        }

        // The numbers the database gave them, by place and title
        $key = fn ($row) => implode('|', [$row->grade_id, $row->academic_track_id, $row->semester_id, $row->subject_id]);
        $ids = ContentItem::toBase()->get(['id', 'title', ...$columns])->mapWithKeys(fn ($row) => [$key($row).'|'.$row->title => $row->id]);
        $sizes = [];
        $files = [];
        foreach ($this->items as $item) {
            if ($file = $item['file']) {
                $extension = pathinfo($file, PATHINFO_EXTENSION);
                $files[] = [
                    'content_item_id' => $ids[$key($item['place']).'|'.$item['title']],
                    'original_name' => str_replace([':', '؟'], [' -', ''], $item['title']).'.'.$extension, 'file_path' => 'sample:'.$file,
                    'extension' => $extension, 'mime_type' => self::MIME[$extension],
                    'file_size' => $sizes[$file] ??= filesize(resource_path('samples/'.$file)), 'uploaded_by' => $this->admin, ...$stamps,
                ];
            }
        }
        foreach (array_chunk($files, 200) as $chunk) {
            ContentAttachment::insert($chunk);
        }
        $this->items = [];
    }

    /** The professional licence: the book (hidden until the owner uploads it) and the first standard are free */
    private function licence(): void
    {
        $course = ProfessionalCourse::create([
            'title_ar' => 'الرخصة المهنية: النسخة الرابعة', 'title_en' => 'Professional Licence, Version 4', 'instructor_name' => 'فريق معلم الحاسب',
            'description_ar' => 'شرح معايير الاختبار التربوي العام مع أسئلة تحاكي الاختبار وإجاباتها. المعيار الأول مجانًا.',
            'is_published' => true, 'sort_order' => 0, 'created_by' => $this->admin,
        ]);
        $list = require database_path('data/license_course.php');
        $now = ['created_at' => now(), 'updated_at' => now()];
        $course->standards()->insert(array_map(fn ($row, $i) => [
            'professional_course_id' => $course->id, 'title_ar' => 'المعيار '.($i + 1).": {$row[0]}", 'is_free' => $i === 0, 'sort_order' => $i + 1, ...$now,
        ], $list, array_keys($list)));
        $standards = $course->standards()->pluck('id', 'sort_order');

        $lesson = fn (?int $standard, string $title, string $text, bool $free, bool $published, int $order) => [
            'professional_course_id' => $course->id, 'course_standard_id' => $standard, 'title_ar' => $title, 'description' => $text,
            'is_free' => $free, 'is_published' => $published, 'sort_order' => $order, ...$now,
        ];
        $rows = [$lesson(null, 'كتاب الرخصة المهنية', 'ارفع هنا كتاب النسخة الرابعة، ثم انشر الدرس.', true, false, 1)];
        foreach ($list as $i => [$standard, $about, $questions]) {
            $rows[] = $lesson($standards[$i + 1], "شرح: {$standard}", $about, $i === 0, true, 1);
            $rows[] = $lesson($standards[$i + 1], "أسئلة: {$standard}", implode("\n\n", array_map(
                fn ($q, $n) => 'س'.($n + 1).": {$q[0]}\nالإجابة: {$q[1]}", $questions, array_keys($questions)
            )), $i === 0, true, 2);
        }
        CourseLesson::insert($rows);
    }

    private function courses(): void
    {
        $courses = [
            ['الذكاء الاصطناعي في تحضير الدروس', 'AI for Lesson Planning', 'كيف تستخدم أدوات الذكاء الاصطناعي في التحضير وبناء الأنشطة، مع مراجعة النتائج وحماية بيانات الطلاب.', [
                ['ما الذي يفيدك فيه الذكاء الاصطناعي؟', 'ابدأ بالمهام المتكررة: صياغة نواتج التعلم، واقتراح أنشطة، وتنويع الأسئلة. لا تعتمد عليه في الحقائق دون مراجعة.', null],
                ['كتابة أمر واضح', "اذكر أربعة أشياء في كل أمر: الصف، والمادة، والمطلوب، وشكل النتيجة.\nمثال: «أنا معلم مهارات رقمية للأول المتوسط. اقترح نشاطًا مدته 10 دقائق عن المتغيرات في بايثون، في ثلاث خطوات».", null],
                ['راجع قبل أن تستخدم', "تحقق من ثلاثة أمور: صحة المعلومة، ومناسبتها للعمر، واتفاقها مع الكتاب.\nجرّب كل كود بنفسك قبل عرضه على الطلاب.", null],
                ['حماية بيانات الطلاب', 'لا تكتب أسماء الطلاب أو درجاتهم أو أرقامهم في أي أداة. استخدم رموزًا مثل «طالب 1» عند الحاجة.', ['ai-intro-plan.docx', 'مثال تحضير - ما الذكاء الاصطناعي.docx']],
            ]],
            ['تدريس بايثون للمبتدئين', 'Teaching Python to Beginners', 'خطة عملية لأول أربع حصص في بايثون، مع الأخطاء الشائعة عند الطلاب وطرق علاجها.', [
                ['الحصة الأولى: أول برنامج', 'ابدأ بنتيجة يراها الطالب خلال خمس دقائق: طباعة اسمه. أخّر شرح التفاصيل حتى يشعر بالنجاح.', ['python-intro-plan.docx', 'تحضير - مقدمة في لغة بايثون.docx']],
                ['المتغيرات دون تعقيد', 'شبّه المتغير بصندوق عليه اسم. اطلب من الطلاب توقع الناتج قبل تشغيل البرنامج، ثم قارنوا.', ['python-input-worksheet.pdf', 'ورقة عمل - المتغيرات والإدخال.pdf']],
                ['علاج أخطاء الكتابة', "أكثر الأخطاء: نسيان علامة التنصيص، وكتابة Print بحرف كبير، ونسيان المسافة البادئة.\nعلّم الطالب قراءة رقم السطر في رسالة الخطأ أولًا.", null],
                ['التقويم بالمشروع الصغير', 'كلّف كل طالبين بمشروع من 10 إلى 15 سطرًا، وقيّم: هل يعمل؟ وهل يستطيعان شرح كل سطر؟', ['python-if-quiz.pdf', 'اختبار قصير - الجملة الشرطية.pdf']],
            ]],
            ['إدارة معمل الحاسب', 'Managing the Computer Lab', 'تنظيم الحصة في المعمل، وتوزيع الأجهزة، والسلامة، والتصرف عند تعطل الشبكة.', [
                ['قواعد الدقائق الخمس الأولى', 'الدخول بهدوء، والجلوس في المكان المحدد، وعدم تشغيل الجهاز قبل الإشارة. اكتب القواعد في لوحة ظاهرة.', null],
                ['عندما تقل الأجهزة عن الطلاب', 'وزّع الطلاب أزواجًا: «سائق» يكتب و«ملاح» يوجّه، وبدّل الأدوار كل عشر دقائق.', null],
                ['خطة بديلة لانقطاع الإنترنت', 'احتفظ بنسخة من الملفات على ذاكرة USB، وجهّز نشاطًا ورقيًا عن الخوارزميات لا يحتاج إلى جهاز.', ['scratch-loops-worksheet.pdf', 'ورقة عمل - التكرار.pdf']],
            ]],
        ];

        foreach ($courses as $c => [$ar, $en, $about, $lessons]) {
            $course = ProfessionalCourse::firstOrCreate(['title_ar' => $ar], [
                'title_en' => $en, 'description_ar' => $about, 'instructor_name' => 'فريق معلم الحاسب',
                'is_published' => true, 'sort_order' => $c + 1, 'created_by' => $this->admin,
            ]);
            foreach ($lessons as $i => [$title, $text, $file]) {
                CourseLesson::firstOrCreate(['professional_course_id' => $course->id, 'title_ar' => $title], [
                    'description' => $text,
                    'attachment_path' => $file ? 'sample:'.$file[0] : null,
                    'attachment_name' => $file[1] ?? null,
                    'sort_order' => $i + 1,
                    'is_published' => true,
                ]);
            }
        }
    }

    private function news(): void
    {
        $now = now();
        NewsPost::insert(array_map(fn ($post, $i) => [
            'slug' => $post[0], 'author_id' => $this->admin, 'title_ar' => $post[1], 'excerpt_ar' => $post[2], 'body_ar' => $post[3],
            'is_published' => true, 'is_pinned' => $i === 0, 'published_at' => $now->copy()->subHours($i + 1), 'created_at' => $now, 'updated_at' => $now,
        ], $posts = [
            ['subjects-for-computer-teachers', 'مواد الحاسب في مكان واحد', 'المهارات الرقمية والتقنية الرقمية ومواد مسار علوم الحاسب والهندسة، مرتبة بالصف والفصل والخدمة.', "رتّبنا مواد الحاسب من الرابع الابتدائي إلى الثالث الثانوي.\n\nاختر موادك مرة واحدة، ثم افتح المادة واختر الخدمة: تحضير، أو عرض، أو ورقة عمل، أو اختبار."],
            ['python-files-ready', 'ملفات بايثون للمرحلة المتوسطة', 'تحضير وعروض وأوراق عمل وأسئلة مع الإجابات لدروس بايثون الأساسية.', "أضفنا ملفات دروس: مقدمة في بايثون، والمتغيرات والإدخال، والجملة الشرطية، والقوائم.\n\nكل تقويم معه نموذج إجابة في صفحة مستقلة."],
            ['excel-tools', 'ملفات Excel تحلل نتائج طلابك', 'اكتب الدرجات فقط، ويحسب الملف المتوسط والفئات وسهولة الأسئلة.', "تجد في كل مادة ملفين: تحليل نتائج الاختبار، وتحليل فقراته.\n\nافتح الملف، واكتب الأسماء والدرجات، وستظهر النتائج وحدها."],
            ['courses-section', 'دورات قصيرة لمعلمي الحاسب', 'الذكاء الاصطناعي في التحضير، وتدريس بايثون، وإدارة المعمل.', "كل دورة من ثلاثة أو أربعة دروس قصيرة، ويمكنك متابعة تقدمك فيها.\n\nوتجد الرخصة المهنية في القسم نفسه، والمعيار الأول منها مجاني."],
        ], array_keys($posts)));
    }

    /** Every product holds the real files its text names */
    private function store(): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        StoreCategory::insert(array_map(fn ($c, $i) => ['slug' => $c[0], 'name_ar' => $c[1], 'name_en' => $c[2], 'sort_order' => $i + 1, 'is_active' => true, ...$now], $list = [
            ['computer-lessons', 'حقائب دروس الحاسب', 'Computer Lesson Packs'],
            ['exams-and-analysis', 'التقويم والتحليل', 'Assessment and Analysis'],
            ['teacher-forms', 'ملف الإنجاز والشهادات', 'Portfolio and Certificates'],
        ], array_keys($list)));
        $categories = StoreCategory::pluck('id', 'slug');
        $lesson = "\n\nلكل درس أربعة ملفات: تحضير، وعرض تقديمي، وورقة عمل، وتقويم قصير مع نموذج الإجابة.";
        $products = [
            ['computer-lessons', 'python-pack', 'store-python', 'حقيبة بايثون للمرحلة المتوسطة', 'Python Pack', 39, '16 ملفًا بصيغ Word وPowerPoint وPDF.', 'أربعة دروس: مقدمة في بايثون، والمتغيرات والإدخال، والجملة الشرطية، والقوائم.'.$lesson],
            ['computer-lessons', 'primary-pack', 'store-primary', 'حقيبة المهارات الرقمية للابتدائي', 'Primary Digital Skills Pack', 45, '20 ملفًا بصيغ Word وPowerPoint وPDF.', 'خمسة دروس: مكونات الحاسب، والسلامة على الإنترنت، والتكرار والمتغيرات في سكراتش، والتخزين السحابي.'.$lesson],
            ['computer-lessons', 'high-pack', 'store-high', 'حقيبة التقنية الرقمية للثانوي', 'High School Pack', 39, '16 ملفًا بصيغ Word وPowerPoint وPDF.', 'أربعة دروس: تمثيل البيانات، وأنظمة التشغيل، وبنية المحتوى في HTML، وتنظيف البيانات.'.$lesson],
            ['computer-lessons', 'ai-cyber-pack', 'store-ai-cyber', 'حقيبة الذكاء الاصطناعي والأمن السيبراني', 'AI and Cybersecurity Pack', 45, '20 ملفًا بصيغ Word وPowerPoint وPDF.', 'خمسة دروس: مقدمة الذكاء الاصطناعي، والتعلم الموجه، وتنظيف البيانات، والتصيد الاحتيالي، ومثلث الأمن السيبراني.'.$lesson],
            ['exams-and-analysis', 'quizzes-pack', 'store-exams', 'تقويمات قصيرة لدروس الحاسب', 'Short Quizzes Pack', 29, '18 تقويمًا بصيغة PDF مع نماذج الإجابة.', 'تقويم قصير لكل درس من 18 درسًا، من الرابع الابتدائي إلى الثالث الثانوي. الإجابات في صفحة مستقلة.'],
            ['exams-and-analysis', 'records-pack', 'store-records', 'سجلات المعلم وتحليل النتائج', 'Records and Analysis', 25, 'ثلاثة ملفات Excel وملفا Word.', 'تحليل النتائج، وتحليل الفقرات، وسجل التعلم النشط بصيغة Excel تحسب وحدها. ومعها سجل متابعة الطلاب وتوزيع الدرجات بصيغة Word.'],
            ['teacher-forms', 'portfolio-pack', 'store-portfolio', 'ملف الإنجاز لمعلم الحاسب', 'Teacher Portfolio', 25, 'خمسة قوالب بصيغتي PowerPoint وWord.', 'ملف إنجاز إلكتروني، وملف إنجاز ورقي، واستمارة شواهد، وسيرة ذاتية، وتقرير تنفيذ برنامج. كلها قابلة للتعديل.'],
            ['teacher-forms', 'certificates-pack', 'store-certificates', 'شهادات شكر لطلاب الحاسب', 'Thank-you Certificates', 15, 'عشرة نماذج بصيغة Word.', 'عشرة نصوص جاهزة، مثل: مبرمج الشهر، وحارس الأمان الرقمي، وأفضل مشروع. اكتب الاسم واطبع.'],
        ];
        StoreProduct::insert(array_map(fn ($p, $i) => [
            'category_id' => $categories[$p[0]], 'slug' => $p[1], 'title_ar' => $p[3], 'title_en' => $p[4], 'summary_ar' => $p[6], 'description_ar' => $p[7],
            'price' => $p[5], 'currency' => 'SAR', 'file_source' => StoreProduct::SOURCE_UPLOAD, 'file_disk' => 'samples', 'file_path' => "{$p[2]}.zip",
            'file_name' => "{$p[3]}.zip", 'file_format' => 'ZIP', 'is_active' => true, 'is_featured' => $i === 0, 'sort_order' => $i + 1, ...$now,
        ], $products, array_keys($products)));
    }
}
