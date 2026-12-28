<?php

namespace App\Http\Controllers;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentItem;
use App\Models\Curriculum;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\LessonObjective;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\WeeklyDistribution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    public function years(): Response
    {
        return Inertia::render('Curriculum/Years', [
            'years' => AcademicYear::with('semesters')->withCount('curricula')->latest('id')->get(),
        ]);
    }

    public function storeYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'is_current' => ['boolean'],
        ]);

        if (! empty($data['is_current'])) {
            AcademicYear::query()->update(['is_current' => false]);
        }

        $added = AcademicYear::create([
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: null,
            'is_current' => (bool) ($data['is_current'] ?? false),
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تم إنشاء العام الدراسي.' : 'Academic year created.');
    }

    public function setCurrentYear(AcademicYear $year): RedirectResponse
    {
        AcademicYear::query()->update(['is_current' => false]);
        $year->update(['is_current' => true]);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تعيين العام الدراسي الحالي.' : 'Current academic year updated.');
    }

    public function cloneYear(Request $request, AcademicYear $year): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($year, $data) {
            $newYear = AcademicYear::create([
                'name_ar' => $data['name_ar'],
                'name_en' => ($data['name_en'] ?? null) ?: null,
                'is_current' => false,
                'is_active' => true,
            ]);

            $semesterMap = [];
            foreach ($year->semesters as $sem) {
                $clonedSem = Semester::create([
                    'academic_year_id' => $newYear->id,
                    'name_ar' => $sem->name_ar,
                    'name_en' => $sem->name_en,
                    'sort_order' => $sem->sort_order,
                ]);
                $semesterMap[$sem->id] = $clonedSem->id;
            }

            $sourceCurricula = $year->curricula()->with(['units.lessons.objectives', 'weeklyDistributions'])->get();

            foreach ($sourceCurricula as $cur) {
                $newSemesterId = $semesterMap[$cur->semester_id] ?? null;
                if (! $newSemesterId) {
                    continue;
                }

                $newCur = Curriculum::create([
                    'academic_year_id' => $newYear->id,
                    'educational_stage_id' => $cur->educational_stage_id,
                    'grade_id' => $cur->grade_id,
                    'academic_track_id' => $cur->academic_track_id,
                    'semester_id' => $newSemesterId,
                    'subject_id' => $cur->subject_id,
                ]);

                $lessonMap = [];
                foreach ($cur->units as $unit) {
                    $newUnit = CurriculumUnit::create([
                        'curriculum_id' => $newCur->id,
                        'title_ar' => $unit->title_ar,
                        'title_en' => $unit->title_en,
                        'sort_order' => $unit->sort_order,
                    ]);

                    foreach ($unit->lessons as $lesson) {
                        $newLesson = CurriculumLesson::create([
                            'curriculum_unit_id' => $newUnit->id,
                            'title_ar' => $lesson->title_ar,
                            'title_en' => $lesson->title_en,
                            'sort_order' => $lesson->sort_order,
                        ]);
                        $lessonMap[$lesson->id] = $newLesson->id;

                        foreach ($lesson->objectives as $obj) {
                            LessonObjective::create([
                                'curriculum_lesson_id' => $newLesson->id,
                                'objective_ar' => $obj->objective_ar,
                                'objective_en' => $obj->objective_en,
                                'sort_order' => $obj->sort_order,
                            ]);
                        }
                    }
                }

                foreach ($cur->weeklyDistributions as $dist) {
                    WeeklyDistribution::create([
                        'curriculum_id' => $newCur->id,
                        'week_number' => $dist->week_number,
                        'title_ar' => $dist->title_ar,
                        'curriculum_lesson_id' => $dist->curriculum_lesson_id ? ($lessonMap[$dist->curriculum_lesson_id] ?? null) : null,
                        'notes' => $dist->notes,
                    ]);
                }
            }
        });

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تجهيز العام الدراسي الجديد بفصوله ومواده ووحداته ودروسه وتوزيع المنهج. الملفات لا تُنسخ.'
            : 'Academic year cloned with all semesters, curricula, units, lessons, and weekly plans.');
    }

    public function storeSemester(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $added = Semester::create([
            'academic_year_id' => $data['academic_year_id'],
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: null,
            'sort_order' => $data['sort_order'] ?? Semester::where('academic_year_id', $data['academic_year_id'])->max('sort_order') + 1,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الفصل الدراسي.' : 'Semester added.');
    }

    /** Pages open on this semester until another one is chosen. */
    public function setCurrentSemester(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester) {
            AcademicYear::query()->update(['is_current' => false]);
            AcademicYear::whereKey($semester->academic_year_id)->update(['is_current' => true]);
            Semester::query()->update(['is_current' => false]);
            $semester->update(['is_current' => true]);
        });

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تعيين الفصل الدراسي الحالي.' : 'Current semester updated.');
    }

    public function destroySemester(Semester $semester): RedirectResponse
    {
        // Deleting a semester takes its subjects, units and lessons with it
        $inUse = Curriculum::where('semester_id', $semester->id)->exists()
            || ContentItem::where('semester_id', $semester->id)->exists();

        if ($inUse) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا يمكن حذف هذا الفصل لأن فيه مواد أو ملفات.'
                : 'This semester has subjects or files, so it cannot be deleted.');
        }

        $semester->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الفصل الدراسي.' : 'Semester deleted.');
    }

    public function builder(Request $request): Response
    {
        $curricula = Curriculum::with([
            'academicYear:id,name_ar,name_en',
            'stage:id,name_ar,name_en',
            'grade:id,name_ar,name_en',
            'track:id,name_ar,name_en',
            'semester:id,name_ar,name_en',
            'subject:id,name_ar,name_en,code',
            'units.lessons.objectives',
        ])->latest('id')->get();

        return Inertia::render('Curriculum/Builder', [
            'years' => AcademicYear::with('semesters')->latest('id')->get(),
            'stages' => EducationalStage::with(['grades', 'tracks'])->orderBy('sort_order')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name_ar')->get(),
            'curricula' => $curricula,
        ]);
    }

    public function storeCurriculum(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'educational_stage_id' => ['required', 'exists:educational_stages,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'academic_track_id' => ['nullable', 'exists:academic_tracks,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'subject_id' => ['required_without:subject_name', 'nullable', 'exists:subjects,id'],
            // A name typed inside a list of subjects: an existing subject, or a new one
            'subject_name' => ['nullable', 'string', 'max:140'],
        ]);

        $data['subject_id'] ??= $this->subjectNamed($request, $data['subject_name']);

        Curriculum::firstOrCreate([
            'academic_year_id' => $data['academic_year_id'],
            'educational_stage_id' => $data['educational_stage_id'],
            'grade_id' => $data['grade_id'],
            'academic_track_id' => ($data['academic_track_id'] ?? null) ?: null,
            'semester_id' => $data['semester_id'],
            'subject_id' => $data['subject_id'],
        ]);

        return back()->with('added', (int) $data['subject_id'])->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة المادة للصف.' : 'Subject added to the grade.');
    }

    private function subjectNamed(Request $request, string $name): int
    {
        $subject = Subject::where('name_ar', $name)->orWhere('name_en', $name)->first();
        if (! $subject) {
            abort_unless($request->user()->hasPermission('edu_settings.manage'), 403);
            $subject = Subject::create(['name_ar' => $name]);
        }

        return $subject->id;
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'curriculum_id' => ['required', 'exists:curricula,id'],
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $added = CurriculumUnit::create([
            'curriculum_id' => $data['curriculum_id'],
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'sort_order' => $data['sort_order'] ?? CurriculumUnit::where('curriculum_id', $data['curriculum_id'])->max('sort_order') + 1,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الوحدة الدراسية.' : 'Unit added.');
    }

    public function updateUnit(Request $request, CurriculumUnit $unit): RedirectResponse
    {
        $unit->update($this->validatedTitles($request));

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تعديل الوحدة.' : 'Unit updated.');
    }

    public function destroyUnit(CurriculumUnit $unit): RedirectResponse
    {
        $hasFiles = ContentItem::where('curriculum_unit_id', $unit->id)
            ->orWhereIn('curriculum_lesson_id', $unit->lessons()->pluck('id'))
            ->exists();

        if ($hasFiles) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا يمكن حذف الوحدة وفيها ملفات. احذف ملفاتها أو انقلها إلى درس آخر أولاً.'
                : 'This unit has files. Delete them or move them to another lesson first.');
        }

        $unit->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الوحدة.' : 'Unit deleted.');
    }

    public function storeLesson(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'curriculum_unit_id' => ['required', 'exists:curriculum_units,id'],
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ]);

        $added = CurriculumLesson::create([
            'curriculum_unit_id' => $data['curriculum_unit_id'],
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'sort_order' => $data['sort_order'] ?? CurriculumLesson::where('curriculum_unit_id', $data['curriculum_unit_id'])->max('sort_order') + 1,
        ]);

        return back()->with('added', $added->id)->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الدرس.' : 'Lesson added.');
    }

    public function updateLesson(Request $request, CurriculumLesson $lesson): RedirectResponse
    {
        $lesson->update($this->validatedTitles($request));

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تعديل الدرس.' : 'Lesson updated.');
    }

    public function destroyLesson(CurriculumLesson $lesson): RedirectResponse
    {
        if (ContentItem::where('curriculum_lesson_id', $lesson->id)->exists()) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا يمكن حذف الدرس وفيه ملفات. احذف ملفاته أو انقلها إلى درس آخر أولاً.'
                : 'This lesson has files. Delete them or move them to another lesson first.');
        }

        $lesson->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الدرس.' : 'Lesson deleted.');
    }

    public function storeObjective(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'curriculum_lesson_id' => ['required', 'exists:curriculum_lessons,id'],
            'objective_ar' => ['required', 'string', 'max:350'],
            'objective_en' => ['nullable', 'string', 'max:350'],
        ]);

        LessonObjective::create([
            'curriculum_lesson_id' => $data['curriculum_lesson_id'],
            'objective_ar' => $data['objective_ar'],
            'objective_en' => ($data['objective_en'] ?? null) ?: null,
        ]);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الهدف التعليمي.' : 'Learning objective added.');
    }

    public function distribution(): Response
    {
        return Inertia::render('Curriculum/Distribution', [
            'curricula' => Curriculum::with([
                'academicYear:id,name_ar,name_en',
                'stage:id,name_ar,name_en',
                'grade:id,name_ar,name_en',
                'semester:id,name_ar,name_en',
                'subject:id,name_ar,name_en',
                'units.lessons',
                'weeklyDistributions.lesson',
            ])->latest('id')->get(),
        ]);
    }

    public function storeDistribution(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'curriculum_id' => ['required', 'exists:curricula,id'],
            'week_number' => ['required', 'integer', 'min:1', 'max:30'],
            'title_ar' => ['required', 'string', 'max:200'],
            'curriculum_lesson_id' => ['nullable', 'exists:curriculum_lessons,id'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        WeeklyDistribution::create([
            'curriculum_id' => $data['curriculum_id'],
            'week_number' => $data['week_number'],
            'title_ar' => $data['title_ar'],
            'curriculum_lesson_id' => ($data['curriculum_lesson_id'] ?? null) ?: null,
            'notes' => ($data['notes'] ?? null) ?: null,
        ]);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة الأسبوع للتوزيع الدراسي.' : 'Weekly item added.');
    }

    public function destroyDistribution(WeeklyDistribution $distribution): RedirectResponse
    {
        $distribution->delete();

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الأسبوع.' : 'Weekly item deleted.');
    }

    /**
     * English is only touched when it is sent, so renaming in Arabic keeps it.
     *
     * @return array<string, ?string>
     */
    private function validatedTitles(Request $request): array
    {
        return $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:200'],
        ]);
    }

    /**
     * Smart Cascading Linking API:
     * Stage -> Grades & Tracks; Year -> Semesters; Combination -> Subjects -> Units -> Lessons.
     */
    public function cascadeOptions(Request $request): JsonResponse
    {
        $yearId = $request->integer('academic_year_id') ?: null;
        $stageId = $request->integer('educational_stage_id') ?: null;
        $gradeId = $request->integer('grade_id') ?: null;
        $trackId = $request->integer('academic_track_id') ?: null;
        $semesterId = $request->integer('semester_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $unitId = $request->integer('curriculum_unit_id') ?: null;

        $semesters = $yearId
            ? Semester::where('academic_year_id', $yearId)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en'])
            : collect();

        $grades = $stageId
            ? Grade::where('educational_stage_id', $stageId)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en'])
            : collect();

        $tracks = $stageId
            ? AcademicTrack::where('educational_stage_id', $stageId)->orderBy('sort_order')->get(['id', 'name_ar', 'name_en'])
            : collect();

        $subjects = collect();
        $units = collect();
        $curriculum = null;

        if ($yearId && $stageId && $gradeId && $semesterId) {
            $curQuery = Curriculum::with('subject:id,name_ar,name_en,code')
                ->where('academic_year_id', $yearId)
                ->where('educational_stage_id', $stageId)
                ->where('grade_id', $gradeId)
                ->where('semester_id', $semesterId);

            if ($trackId) {
                $curQuery->where(fn ($q) => $q->where('academic_track_id', $trackId)->orWhereNull('academic_track_id'));
            }

            // A track's own copy of a subject comes first when a track is chosen, the shared copy otherwise
            $matchedCurricula = $curQuery->get()
                ->sortBy(fn ($c) => $trackId ? (int) ($c->academic_track_id === null) : (int) ($c->academic_track_id !== null))
                ->values();
            $subjects = $matchedCurricula->pluck('subject')->filter()->unique('id')->values();

            if ($subjectId) {
                $curriculum = $matchedCurricula->firstWhere('subject_id', $subjectId);
                if ($curriculum) {
                    $units = CurriculumUnit::where('curriculum_id', $curriculum->id)
                        ->orderBy('sort_order')
                        ->get(['id', 'title_ar', 'title_en']);
                }
            }
        }

        $lessons = $unitId
            ? CurriculumLesson::where('curriculum_unit_id', $unitId)->orderBy('sort_order')->get(['id', 'title_ar', 'title_en'])
            : collect();

        return response()->json([
            'curriculum_id' => $curriculum?->id,
            'semesters' => $semesters,
            'grades' => $grades,
            'tracks' => $tracks,
            'subjects' => $subjects,
            'units' => $units,
            'lessons' => $lessons,
        ]);
    }
}
