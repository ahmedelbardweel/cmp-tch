<?php

namespace App\Services;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentItem;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\Semester;
use Illuminate\Http\Request;

/**
 * Builds the year > semester > stage > grade > curriculum card navigation of the content page.
 */
class ContentCardBrowser
{
    public function __construct(private readonly ContentCounter $counter) {}

    /**
     * @return array<string, mixed>
     */
    public function browse(Request $request, bool $withCards): array
    {
        $years = AcademicYear::withCount('semesters')
            ->orderByDesc('is_current')
            ->latest('id')
            ->get(['id', 'name_ar', 'name_en', 'is_current']);
        $counts = ['items_count' => 'total', 'pending_count' => 'pending'];
        $this->counter->annotate($years, 'academic_year_id', [], $counts);

        $search = trim((string) $request->input('search', ''));
        $yearId = $request->integer('year_id') ?: null;
        $semesterId = $request->integer('semester_id') ?: null;
        $stageId = $request->integer('stage_id') ?: null;
        $gradeId = $request->integer('grade_id') ?: null;
        $trackId = $request->integer('track_id') ?: null;
        $curriculumId = $request->integer('curriculum_id') ?: null;

        $selectedYear = null;
        $semesters = collect();
        $selectedSemester = null;
        $cardStages = collect();
        $selectedStage = null;
        $grades = collect();
        $tracks = collect();
        $selectedGrade = null;
        $selectedTrack = null;
        $curricula = collect();
        $selectedCurriculum = null;
        $cardItems = collect();

        if ($withCards) {
            if ($search !== '') {
                $cardItems = ContentItem::query()
                    ->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"))
                    ->with([
                        'academicYear:id,name_ar,name_en',
                        'stage:id,name_ar,name_en',
                        'grade:id,name_ar,name_en',
                        'semester:id,name_ar,name_en',
                        'subject:id,name_ar,name_en',
                        'unit:id,title_ar,title_en',
                        'lesson:id,title_ar,title_en',
                        'contentType:id,name_ar,name_en',
                        'creator:id,name',
                    ])
                    ->withCount('attachments')
                    ->latest()
                    ->limit(40)
                    ->get();
            } else {
                if ($curriculumId) {
                    $selectedCurriculum = Curriculum::with([
                        'academicYear:id,name_ar,name_en',
                        'stage:id,name_ar,name_en,has_tracks',
                        'grade:id,name_ar,name_en',
                        'track:id,name_ar,name_en',
                        'semester:id,name_ar,name_en',
                        'subject:id,name_ar,name_en,code',
                        'units.lessons.objectives',
                        'weeklyDistributions.lesson',
                    ])->find($curriculumId);

                    if ($selectedCurriculum) {
                        $yearId = $selectedCurriculum->academic_year_id;
                        $semesterId = $selectedCurriculum->semester_id;
                        $stageId = $selectedCurriculum->educational_stage_id;
                        $gradeId = $selectedCurriculum->grade_id;
                        $trackId = $selectedCurriculum->academic_track_id;

                        $q = ContentItem::query()
                            ->where('academic_year_id', $selectedCurriculum->academic_year_id)
                            ->where('educational_stage_id', $selectedCurriculum->educational_stage_id)
                            ->where('grade_id', $selectedCurriculum->grade_id)
                            ->where('semester_id', $selectedCurriculum->semester_id)
                            ->where('subject_id', $selectedCurriculum->subject_id)
                            ->with([
                                'unit:id,title_ar,title_en',
                                'lesson:id,title_ar,title_en',
                                'contentType:id,name_ar,name_en',
                                'creator:id,name',
                            ])
                            ->withCount('attachments')
                            ->latest();

                        if ($selectedCurriculum->academic_track_id) {
                            $q->where(fn ($sq) => $sq->where('academic_track_id', $selectedCurriculum->academic_track_id)->orWhereNull('academic_track_id'));
                        }

                        $cardItems = $q->get();
                    }
                }

                if ($yearId) {
                    $selectedYear = $years->firstWhere('id', $yearId) ?? AcademicYear::find($yearId);
                }

                if ($selectedYear) {
                    $semesters = Semester::where('academic_year_id', $selectedYear->id)
                        ->orderBy('sort_order')
                        ->get(['id', 'academic_year_id', 'name_ar', 'name_en']);
                    $this->counter->annotate($semesters, 'semester_id', ['academic_year_id' => $selectedYear->id], $counts);
                }

                if ($semesterId && $selectedYear) {
                    $selectedSemester = $semesters->firstWhere('id', $semesterId);
                }

                $period = ['academic_year_id' => $selectedYear?->id, 'semester_id' => $selectedSemester?->id];

                if ($selectedYear && $selectedSemester) {
                    $cardStages = EducationalStage::withCount('grades')
                        ->orderBy('sort_order')
                        ->get();
                    $this->counter->annotate($cardStages, 'educational_stage_id', $period, $counts);
                }

                if ($stageId && $selectedYear && $selectedSemester) {
                    $selectedStage = EducationalStage::with(['grades', 'tracks'])->find($stageId);
                    if ($selectedStage) {
                        $grades = $this->counter->annotate($selectedStage->grades, 'grade_id', $period, $counts);
                        $tracks = $selectedStage->tracks;
                    }
                }

                if ($gradeId) {
                    $selectedGrade = Grade::find($gradeId);
                }

                if ($trackId) {
                    $selectedTrack = AcademicTrack::find($trackId);
                }

                if ($selectedYear && $selectedSemester && $stageId && $gradeId && ! $selectedCurriculum) {
                    $curQuery = Curriculum::query()
                        ->where('academic_year_id', $selectedYear->id)
                        ->where('semester_id', $selectedSemester->id)
                        ->where('educational_stage_id', $stageId)
                        ->where('grade_id', $gradeId)
                        ->with(['subject:id,name_ar,name_en,code', 'track:id,name_ar,name_en'])
                        ->withCount('units');

                    if ($trackId) {
                        $curQuery->where(fn ($q) => $q->where('academic_track_id', $trackId)->orWhereNull('academic_track_id'));
                    }

                    $curricula = $this->counter->annotate($curQuery->get(), 'subject_id', [...$period, 'grade_id' => $gradeId], $counts, 'subject_id');
                }
            }
        }

        return [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'cardStages' => $cardStages,
            'selectedStage' => $selectedStage,
            'grades' => $grades,
            'tracks' => $tracks,
            'selectedGrade' => $selectedGrade,
            'selectedTrack' => $selectedTrack,
            'curricula' => $curricula,
            'selectedCurriculum' => $selectedCurriculum,
            'cardItems' => $cardItems,
        ];
    }
}
