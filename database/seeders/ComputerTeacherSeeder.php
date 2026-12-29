<?php

namespace Database\Seeders;

use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CourseLesson;
use App\Models\Curriculum;
use App\Models\CurriculumLesson;
use App\Models\DifficultyLevel;
use App\Models\LessonObjective;
use App\Models\NewsPost;
use App\Models\ProfessionalCourse;
use App\Models\QuestionType;
use App\Models\Role;
use App\Models\StoreCategory;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A working example of the site for computer teachers: every computing subject with its lessons,
 * real files for some of them, courses, news and store products.
 * It adds no invented customers, sales or teacher reviews.
 */
class ComputerTeacherSeeder extends Seeder
{
    private const MIME = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'pdf' => 'application/pdf',
        'zip' => 'application/zip',
    ];

    public function run(): void
    {
        $this->call(EducationalSystemSeeder::class);

        $adminId = User::where('role_id', Role::where('slug', Role::ADMIN)->value('id'))->orderBy('id')->value('id');

        $this->files($adminId);
        $this->examples($adminId);
        $this->licence($adminId);
        $this->courses($adminId);
        $this->news($adminId);
        $this->store();
    }

    private function files(?int $adminId): void
    {
        $kinds = [
            // [content type, title, file, question type]
            ['preparation', 'تحضير درس', 'plan.docx', null],
            ['presentation', 'عرض درس', 'slides.pptx', null],
            ['worksheet', 'ورقة عمل', 'worksheet.pdf', null],
            ['paper-assessment', 'تقويم الدرس', 'quiz.pdf', 'mcq'],
        ];
        // A few files wait at each step of the approval so the page can be tried
        $states = [
            'supervised-learning-quiz.pdf' => [ContentItem::STATUS_IN_REVIEW, null],
            'cia-triad-worksheet.pdf' => [ContentItem::STATUS_IN_REVIEW, null],
            'html-structure-quiz.pdf' => [ContentItem::STATUS_DRAFT, 'أضف سؤالًا عن وسم الجداول، ثم أعد الإرسال.'],
            'data-cleaning-slides.pptx' => [ContentItem::STATUS_DRAFT, null],
        ];
        $types = ContentType::pluck('id', 'slug');
        $mcq = QuestionType::where('slug', 'mcq')->value('id');
        $medium = DifficultyLevel::where('slug', 'medium')->value('id');
        $minutes = 0;

        foreach (require database_path('data/computer_lessons.php') as $data) {
            $lesson = CurriculumLesson::where('title_ar', $data['lesson'])
                ->whereHas('unit.curriculum', fn ($q) => $q
                    ->whereHas('grade', fn ($g) => $g->where('name_ar', $data['grade']))
                    ->whereHas('subject', fn ($s) => $s->where('code', $data['subject']))
                    ->whereHas('semester', fn ($s) => $s->where('sort_order', $data['semester'])))
                ->with('unit.curriculum')
                ->firstOrFail();
            $curriculum = $lesson->unit->curriculum;

            if (! $lesson->objectives()->exists()) {
                LessonObjective::insert(collect($data['goals'])->map(fn ($goal, $i) => [
                    'curriculum_lesson_id' => $lesson->id, 'objective_ar' => $goal, 'sort_order' => $i + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ])->all());
            }

            foreach ($kinds as [$type, $label, $file, $question]) {
                $name = "{$data['slug']}-{$file}";
                [$status, $note] = $states[$name] ?? [ContentItem::STATUS_PUBLISHED, null];
                $published = $status === ContentItem::STATUS_PUBLISHED;
                $item = ContentItem::firstOrCreate(
                    ['curriculum_lesson_id' => $lesson->id, 'title' => "{$label}: {$data['lesson']}"],
                    [
                        'academic_year_id' => $curriculum->academic_year_id,
                        'educational_stage_id' => $curriculum->educational_stage_id,
                        'grade_id' => $curriculum->grade_id,
                        'academic_track_id' => $curriculum->academic_track_id,
                        'semester_id' => $curriculum->semester_id,
                        'subject_id' => $curriculum->subject_id,
                        'curriculum_unit_id' => $lesson->curriculum_unit_id,
                        'content_type_id' => $types[$type],
                        'question_type_id' => $question ? $mcq : null,
                        'difficulty_level_id' => $question ? $medium : null,
                        // Two lessons show what a teacher without a subscription gets
                        'free_access' => in_array($data['slug'], ['computer-parts', 'data-units'], true) ? true : null,
                        'status' => $status,
                        'review_note' => $note,
                        'created_by' => $adminId,
                        'reviewed_by' => $published ? $adminId : null,
                        'published_at' => $published ? now()->subMinutes(++$minutes) : null,
                    ]
                );
                $this->attach($item, $name, "{$label} - {$data['lesson']}", $adminId);
            }
        }
    }

    /** One file of every type that can be a document, in one subject, so the owner sees where each type appears */
    private function examples(?int $adminId): void
    {
        $curriculum = Curriculum::whereHas('grade', fn ($q) => $q->where('name_ar', 'الأول المتوسط'))
            ->whereHas('semester', fn ($q) => $q->where('sort_order', 1))
            ->with('units.lessons')->firstOrFail();
        $unit = $curriculum->units->sortBy('sort_order')->first();
        $lesson = $unit->lessons->sortBy('sort_order')->first();
        $types = ContentType::pluck('id', 'slug');
        $minutes = 60;

        foreach (require database_path('data/example_files.php') as $key => $example) {
            [$type, $place, $title] = $example;
            $item = ContentItem::firstOrCreate(
                ['subject_id' => $curriculum->subject_id, 'grade_id' => $curriculum->grade_id, 'title' => $title],
                [
                    'academic_year_id' => $curriculum->academic_year_id,
                    'educational_stage_id' => $curriculum->educational_stage_id,
                    'semester_id' => $curriculum->semester_id,
                    'curriculum_unit_id' => $place === 'subject' ? null : $unit->id,
                    'curriculum_lesson_id' => $place === 'lesson' ? $lesson->id : null,
                    'content_type_id' => $types[$type],
                    'status' => ContentItem::STATUS_PUBLISHED,
                    // The first model is free even where the rest of its type is not
                    'free_access' => isset($example[4]) ? true : null,
                    'created_by' => $adminId,
                    'reviewed_by' => $adminId,
                    'published_at' => now()->subMinutes(++$minutes),
                ]
            );
            $this->attach($item, "example-{$key}.docx", str_replace(':', ' -', $title), $adminId);
        }
    }

    /** The professional licence: the book (hidden until the owner uploads it) and the first standard are free */
    private function licence(?int $adminId): void
    {
        $course = ProfessionalCourse::firstOrCreate(['title_ar' => 'الرخصة المهنية: النسخة الرابعة'], [
            'title_en' => 'Professional Licence, Version 4', 'instructor_name' => 'فريق معلم الحاسب',
            'description_ar' => 'شرح معايير الاختبار التربوي العام مع أسئلة تحاكي الاختبار وإجاباتها. المعيار الأول مجانًا.',
            'is_published' => true, 'sort_order' => 0, 'created_by' => $adminId,
        ]);
        $lessons = [['كتاب الرخصة المهنية', 'ارفع هنا كتاب النسخة الرابعة، ثم انشر الدرس.', true, false]];
        foreach (require database_path('data/license_course.php') as $i => [$standard, $about, $questions]) {
            $number = $i + 1;
            $lessons[] = ["المعيار {$number}: {$standard}", $about, $i === 0, true];
            $lessons[] = ["أسئلة المعيار {$number}: {$standard}", implode("\n\n", array_map(
                fn ($q, $n) => 'س'.($n + 1).": {$q[0]}\nالإجابة: {$q[1]}", $questions, array_keys($questions)
            )), $i === 0, true];
        }
        foreach ($lessons as $i => [$title, $text, $free, $published]) {
            CourseLesson::firstOrCreate(['professional_course_id' => $course->id, 'title_ar' => $title], [
                'description' => $text, 'is_free' => $free, 'is_published' => $published, 'sort_order' => $i + 1,
            ]);
        }
    }

    private function attach(ContentItem $item, string $file, string $name, ?int $adminId): void
    {
        $extension = pathinfo($file, PATHINFO_EXTENSION);

        ContentAttachment::firstOrCreate(
            ['content_item_id' => $item->id, 'file_path' => 'sample:'.$file],
            [
                'original_name' => str_replace(['؟', '/'], '', $name).'.'.$extension,
                'extension' => $extension,
                'mime_type' => self::MIME[$extension],
                'file_size' => filesize(resource_path('samples/'.$file)),
                'uploaded_by' => $adminId,
            ]
        );
    }

    private function courses(?int $adminId): void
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
                'is_published' => true, 'sort_order' => $c + 1, 'created_by' => $adminId,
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

    private function news(?int $adminId): void
    {
        $posts = [
            ['subjects-for-computer-teachers', true, 'كل مواد الحاسب في مكان واحد', 'المهارات الرقمية والتقنية الرقمية ومواد مسار علوم الحاسب والهندسة، مرتبة بالصف والفصل والدرس.', "رتّبنا مواد الحاسب من الرابع الابتدائي إلى الثالث الثانوي.\n\nاختر موادك مرة واحدة من صفحة «موادي»، ثم افتح الدرس لتجد التحضير والعرض وورقة العمل والاختبار."],
            ['python-files-ready', false, 'ملفات بايثون للمرحلة المتوسطة', 'تحضير وعروض وأوراق عمل واختبارات مع نماذج الإجابة لدروس بايثون الأساسية.', "أضفنا ملفات دروس: مقدمة في بايثون، والمتغيرات والإدخال، والجملة الشرطية، والقوائم.\n\nكل اختبار معه نموذج إجابة في صفحة مستقلة."],
            ['new-courses-section', false, 'دورات قصيرة لمعلمي الحاسب', 'ثلاث دورات عملية: الذكاء الاصطناعي في التحضير، وتدريس بايثون، وإدارة المعمل.', "تجد الدورات في قسم «التطوير المهني».\n\nكل دورة من ثلاثة أو أربعة دروس قصيرة، ويمكنك متابعة تقدمك فيها."],
        ];

        foreach ($posts as $i => [$slug, $pinned, $title, $excerpt, $body]) {
            NewsPost::firstOrCreate(['slug' => $slug], [
                'author_id' => $adminId, 'title_ar' => $title, 'excerpt_ar' => $excerpt, 'body_ar' => $body,
                'is_published' => true, 'is_pinned' => $pinned, 'published_at' => now()->subHours($i + 1),
            ]);
        }
    }

    private function store(): void
    {
        $category = StoreCategory::firstOrCreate(['slug' => 'computer-lessons'], [
            'name_ar' => 'حقائب دروس الحاسب', 'name_en' => 'Computer Lesson Packs', 'sort_order' => 1, 'is_active' => true,
        ]);
        $products = [
            ['python-pack', 'store-python.zip', 'حقيبة بايثون للمرحلة المتوسطة', 'Python Pack', 39, 'أربعة دروس: مقدمة في بايثون، والمتغيرات والإدخال، والجملة الشرطية، والقوائم.', 16],
            ['primary-pack', 'store-primary.zip', 'حقيبة المهارات الرقمية للابتدائي', 'Primary Digital Skills Pack', 45, 'خمسة دروس: مكونات الحاسب، والسلامة على الإنترنت، والتكرار والمتغيرات في سكراتش، والتخزين السحابي.', 20],
            ['ai-cyber-pack', 'store-ai-cyber.zip', 'حقيبة الذكاء الاصطناعي والأمن السيبراني', 'AI and Cybersecurity Pack', 45, 'خمسة دروس: مقدمة الذكاء الاصطناعي، والتعلم الموجه، وتنظيف البيانات، والتصيد الاحتيالي، ومثلث الأمن السيبراني.', 20],
        ];

        foreach ($products as $i => [$slug, $file, $ar, $en, $price, $about, $count]) {
            // Hidden until the owner checks the price and the files, because buyers pay real money
            StoreProduct::firstOrCreate(['slug' => $slug], [
                'category_id' => $category->id, 'title_ar' => $ar, 'title_en' => $en,
                'summary_ar' => "{$count} ملفًا بصيغ Word وPowerPoint وPDF.",
                'description_ar' => $about."\n\nلكل درس أربعة ملفات: تحضير، وعرض تقديمي، وورقة عمل، وتقويم قصير مع نموذج الإجابة.",
                'price' => $price, 'currency' => 'SAR',
                'file_source' => StoreProduct::SOURCE_UPLOAD, 'file_disk' => 'samples', 'file_path' => $file,
                'file_name' => $ar.'.zip', 'file_format' => 'ZIP', 'is_active' => false, 'is_featured' => $i === 0, 'sort_order' => $i + 1,
            ]);
        }
    }
}
