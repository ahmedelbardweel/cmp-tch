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
use App\Models\LessonObjective;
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
        ] as [$ar, $en, $order]) {
            AcademicTrack::firstOrCreate(
                ['educational_stage_id' => $high->id, 'name_ar' => $ar],
                ['name_en' => $en, 'sort_order' => $order]
            );
        }

        // 3. Subjects
        $subjectsData = [
            ['MATH', 'الرياضيات', 'Mathematics'],
            ['SCI', 'العلوم', 'Science'],
            ['ARB', 'اللغة العربية', 'Arabic Language'],
            ['DIG', 'المهارات الرقمية', 'Digital Skills'],
            ['CS', 'التقنية الرقمية', 'Digital Technology'],
        ];
        foreach ($subjectsData as [$code, $ar, $en]) {
            Subject::firstOrCreate(['code' => $code], ['name_ar' => $ar, 'name_en' => $en]);
        }

        // 4. Content Types
        foreach ([
            ['preparation', 'تحضير', 'Lesson Preparation'],
            ['exam', 'اختبار', 'Exam / Quiz'],
            ['worksheet', 'ورقة عمل', 'Worksheet'],
            ['presentation', 'عرض تقديمي', 'Presentation'],
        ] as [$slug, $ar, $en]) {
            ContentType::firstOrCreate(['slug' => $slug], ['name_ar' => $ar, 'name_en' => $en]);
        }

        // 5. Question Types
        foreach ([
            ['mcq', 'اختيار متعدد', 'Multiple Choice'],
            ['true_false', 'صح وخطأ', 'True / False'],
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

        // 7. Sample Academic Year & Semesters + Sample Curriculum (Grade 6 Math -> Fractions -> Adding Fractions)
        $year = AcademicYear::firstOrCreate(
            ['name_ar' => '1448–1449 هـ'],
            ['name_en' => '2026–2027', 'is_current' => true, 'is_active' => true]
        );

        $sem1 = Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name_ar' => 'الفصل الدراسي الأول'],
            ['name_en' => 'First Semester', 'sort_order' => 1]
        );
        Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name_ar' => 'الفصل الدراسي الثاني'],
            ['name_en' => 'Second Semester', 'sort_order' => 2]
        );
        Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name_ar' => 'الفصل الدراسي الثالث'],
            ['name_en' => 'Third Semester', 'sort_order' => 3]
        );

        $grade6 = Grade::where('educational_stage_id', $elementary->id)->where('name_ar', 'السادس الابتدائي')->first();
        $math = Subject::where('code', 'MATH')->first();

        if ($grade6 && $math) {
            $curriculum = Curriculum::firstOrCreate([
                'academic_year_id' => $year->id,
                'educational_stage_id' => $elementary->id,
                'grade_id' => $grade6->id,
                'academic_track_id' => null,
                'semester_id' => $sem1->id,
                'subject_id' => $math->id,
            ]);

            $unit = CurriculumUnit::firstOrCreate(
                ['curriculum_id' => $curriculum->id, 'title_ar' => 'الكسور'],
                ['title_en' => 'Fractions', 'sort_order' => 1]
            );

            $lesson = CurriculumLesson::firstOrCreate(
                ['curriculum_unit_id' => $unit->id, 'title_ar' => 'جمع الكسور'],
                ['title_en' => 'Adding Fractions', 'sort_order' => 1]
            );

            LessonObjective::firstOrCreate(
                ['curriculum_lesson_id' => $lesson->id, 'objective_ar' => 'أن يجمع الطالب الكسور المتشابهة وغير المتشابهة بدقة'],
                ['objective_en' => 'Add like and unlike fractions accurately', 'sort_order' => 1]
            );

            WeeklyDistribution::firstOrCreate(
                ['curriculum_id' => $curriculum->id, 'week_number' => 1],
                ['title_ar' => 'الأسبوع الأول: مقدمة في جمع الكسور', 'curriculum_lesson_id' => $lesson->id]
            );
        }
    }
}
