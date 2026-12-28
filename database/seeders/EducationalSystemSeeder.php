<?php

namespace Database\Seeders;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use App\Models\DifficultyLevel;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\QuestionType;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\WeeklyDistribution;
use Illuminate\Database\Seeder;

class EducationalSystemSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Stages & Grades
        $elementary = EducationalStage::firstOrCreate(
            ['name_ar' => 'الابتدائية'],
            ['name_en' => 'Elementary', 'has_tracks' => false, 'sort_order' => 1]
        );
        $middle = EducationalStage::firstOrCreate(
            ['name_ar' => 'المتوسطة'],
            ['name_en' => 'Middle School', 'has_tracks' => false, 'sort_order' => 2]
        );
        $high = EducationalStage::firstOrCreate(
            ['name_ar' => 'الثانوية'],
            ['name_en' => 'High School', 'has_tracks' => true, 'sort_order' => 3]
        );

        $elemGrades = [
            ['الأول الابتدائي', 'Grade 1', 1],
            ['الثاني الابتدائي', 'Grade 2', 2],
            ['الثالث الابتدائي', 'Grade 3', 3],
            ['الرابع الابتدائي', 'Grade 4', 4],
            ['الخامس الابتدائي', 'Grade 5', 5],
            ['السادس الابتدائي', 'Grade 6', 6],
        ];
        foreach ($elemGrades as [$ar, $en, $order]) {
            Grade::firstOrCreate(
                ['educational_stage_id' => $elementary->id, 'name_ar' => $ar],
                ['name_en' => $en, 'sort_order' => $order]
            );
        }

        foreach ([['الأول المتوسط', 'Grade 7', 1], ['الثاني المتوسط', 'Grade 8', 2], ['الثالث المتوسط', 'Grade 9', 3]] as [$ar, $en, $order]) {
            Grade::firstOrCreate(
                ['educational_stage_id' => $middle->id, 'name_ar' => $ar],
                ['name_en' => $en, 'sort_order' => $order]
            );
        }

        foreach ([['الأول الثانوي', 'Grade 10', 1], ['الثاني الثانوي', 'Grade 11', 2], ['الثالث الثانوي', 'Grade 12', 3]] as [$ar, $en, $order]) {
            Grade::firstOrCreate(
                ['educational_stage_id' => $high->id, 'name_ar' => $ar],
                ['name_en' => $en, 'sort_order' => $order]
            );
        }

        // 2. Secondary Tracks
        foreach ([
            ['المسار العام', 'General Track', 1],
            ['المسار الشرعي', 'Sharia Track', 2],
            ['مسار إدارة الأعمال', 'Business Administration', 3],
            ['مسار علوم الحاسب والهندسة', 'Computer Science & Engineering', 4],
            ['مسار الصحة والحياة', 'Health & Life', 5],
        ] as [$ar, $en, $order]) {
            AcademicTrack::firstOrCreate(
                ['educational_stage_id' => $high->id, 'name_ar' => $ar],
                ['name_en' => $en, 'sort_order' => $order]
            );
        }

        // 3. Subjects
        $subjectsData = [
            ['DIG', 'المهارات الرقمية', 'Digital Skills'],
            ['CS', 'التقنية الرقمية', 'Digital Technology'],
            ['DATA', 'علم البيانات', 'Data Science'],
            ['IOT', 'إنترنت الأشياء', 'Internet of Things'],
            ['AI', 'الذكاء الاصطناعي', 'Artificial Intelligence'],
            ['CYB', 'الأمن السيبراني', 'Cybersecurity'],
            ['SWE', 'هندسة البرمجيات', 'Software Engineering'],
        ];
        foreach ($subjectsData as [$code, $ar, $en]) {
            Subject::firstOrCreate(['code' => $code], ['name_ar' => $ar, 'name_en' => $en]);
        }

        // 4. File types: the owner's list of services
        $known = ContentType::pluck('slug')->all();
        $types = [];
        $order = 0;
        foreach (require database_path('data/services.php') as $category => $services) {
            foreach ($services as $service) {
                [, $slug, $ar, $en, $free] = $service;
                $types[] = [
                    'slug' => $slug, 'name_ar' => $ar, 'name_en' => $en, 'free_scope' => $free, 'category' => $category, 'sort_order' => ++$order,
                    'free_note_ar' => $service[5] ?? null, 'paid_note_ar' => $service[6] ?? null, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        // In one query: the host's database is far from the site
        ContentType::insert(array_filter($types, fn ($type) => ! in_array($type['slug'], $known, true)));

        // 5. Question Types
        foreach ([
            ['mcq', 'اختيار متعدد', 'Multiple Choice'],
            ['true_false', 'صواب وخطأ', 'True / False'],
            ['essay', 'مقالي', 'Essay'],
        ] as [$slug, $ar, $en]) {
            QuestionType::firstOrCreate(['slug' => $slug], ['name_ar' => $ar, 'name_en' => $en]);
        }

        // 6. Difficulty Levels
        foreach ([
            ['easy', 'سهل', 'Easy', 1],
            ['medium', 'متوسط', 'Medium', 2],
            ['hard', 'صعب', 'Hard', 3],
        ] as [$slug, $ar, $en, $order]) {
            DifficultyLevel::firstOrCreate(['slug' => $slug], ['name_ar' => $ar, 'name_en' => $en, 'sort_order' => $order]);
        }

        // 7. Academic year and its two semesters
        $year = AcademicYear::firstOrCreate(
            ['name_ar' => '1448–1449 هـ'],
            ['name_en' => '2026–2027', 'is_current' => true, 'is_active' => true]
        );

        $sem1 = Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name_ar' => 'الفصل الدراسي الأول'],
            ['name_en' => 'First Semester', 'sort_order' => 1, 'is_current' => true]
        );
        $sem2 = Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name_ar' => 'الفصل الدراسي الثاني'],
            ['name_en' => 'Second Semester', 'sort_order' => 2]
        );

        $this->curricula($year, [1 => $sem1->id, 2 => $sem2->id]);
    }

    /**
     * The computing subjects of every grade with their units, lessons and weekly plan.
     *
     * @param  array<int, int>  $semesters
     */
    private function curricula(AcademicYear $year, array $semesters): void
    {
        $grades = Grade::get()->keyBy('name_ar');
        $tracks = AcademicTrack::pluck('id', 'name_ar');
        $subjects = Subject::pluck('id', 'code');
        $now = ['created_at' => now(), 'updated_at' => now()];

        foreach (require database_path('data/computer_curricula.php') as [$grade, $track, $semester, $subject, $units]) {
            $curriculum = Curriculum::firstOrCreate([
                'academic_year_id' => $year->id,
                'educational_stage_id' => $grades[$grade]->educational_stage_id,
                'grade_id' => $grades[$grade]->id,
                'academic_track_id' => $track ? $tracks[$track] : null,
                'semester_id' => $semesters[$semester],
                'subject_id' => $subjects[$subject],
            ]);

            if (! $curriculum->wasRecentlyCreated) {
                continue;
            }

            $weeks = [];
            foreach (array_keys($units) as $u => $title) {
                $unit = CurriculumUnit::create(['curriculum_id' => $curriculum->id, 'title_ar' => $title, 'sort_order' => $u + 1]);
                CurriculumLesson::insert(array_map(fn ($lesson, $l) => [
                    'curriculum_unit_id' => $unit->id, 'title_ar' => $lesson, 'sort_order' => $l + 1, ...$now,
                ], $units[$title], array_keys($units[$title])));

                foreach ($unit->lessons()->get() as $lesson) {
                    $weeks[] = [$lesson->title_ar, $lesson->id];
                }
                $weeks[] = ["مراجعة وحدة {$title}", null];
            }
            $weeks[] = ['المراجعة العامة', null];
            $weeks[] = ['الاختبار النهائي', null];

            WeeklyDistribution::insert(array_map(fn ($week, $i) => [
                'curriculum_id' => $curriculum->id, 'week_number' => $i + 1, 'title_ar' => $week[0], 'curriculum_lesson_id' => $week[1], ...$now,
            ], $weeks, array_keys($weeks)));
        }
    }
}
