<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\Semester;
use App\Support\AccessColumns;
use App\Support\Words;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Finds a subject by grade and semester and returns its files on one page.
 * Staff see every file; teachers only see published ones.
 */
class SubjectBrowser
{
    /**
     * @return array<string, mixed>
     */
    public function browse(Request $request, bool $publishedOnly, bool $forStudents = false): array
    {
        $curriculum = $this->requestedCurriculum($request);

        $years = AcademicYear::query()
            ->when($publishedOnly, fn ($q) => $q->where('is_active', true))
            ->orderByDesc('is_current')
            ->latest('id')
            ->get(['id', 'name_ar', 'name_en', 'is_current']);
        $year = $years->firstWhere('id', $curriculum?->academic_year_id ?? $request->integer('year_id')) ?? $years->first();

        $semesters = $year ? $this->semesters($year->id) : collect();
        $semester = $semesters->firstWhere('id', $curriculum?->semester_id ?? $request->integer('semester_id'))
            ?? $this->currentSemester($semesters);

        $stages = EducationalStage::query()
            ->when($publishedOnly, fn ($q) => $q->where('is_active', true))
            ->with(['grades:id,educational_stage_id,name_ar,name_en', 'tracks:id,educational_stage_id,name_ar,name_en'])
            ->orderBy('sort_order')
            ->get(['id', 'name_ar', 'name_en']);
        if ($forStudents) {
            // A grade without any subject would lead nowhere
            $taught = Curriculum::where('academic_year_id', $year?->id)->distinct()->pluck('grade_id');
            $stages->each(fn ($s) => $s->setRelation('grades', $s->grades->whereIn('id', $taught)->values()));
        }
        $gradeId = $curriculum?->grade_id ?? ($request->integer('grade_id') ?: null);
        $stage = $gradeId ? $stages->first(fn ($s) => $s->grades->contains('id', $gradeId)) : null;

        $subjects = collect();
        if ($year && $semester && $stage) {
            $subjects = Curriculum::query()
                ->where('academic_year_id', $year->id)
                ->where('semester_id', $semester->id)
                ->where('grade_id', $gradeId)
                ->with(['subject:id,name_ar,name_en', 'track:id,name_ar,name_en'])
                ->get()
                ->sortBy(fn ($c) => $c->subject?->name_ar)
                ->values();
            $this->countFiles($subjects, $publishedOnly, $forStudents);

            // A student only says the grade: its subject opens by itself, the first one that has files
            if ($forStudents && ! $curriculum) {
                $curriculum = ($subjects->firstWhere('files_count', '>', 0) ?? $subjects->first())
                    ?->loadMissing(['grade:id,name_ar,name_en', 'semester:id,name_ar,name_en']);
            }
        }

        return [
            'years' => $years,
            'semesters' => $semesters->values(),
            'stages' => $stages,
            'place' => [
                'year_id' => $year?->id,
                'semester_id' => $semester?->id,
                'stage_id' => $stage?->id,
                'grade_id' => $stage ? $gradeId : null,
            ],
            'subjects' => $subjects,
            'curriculum' => $curriculum,
            'files' => $curriculum ? $this->files($curriculum, $publishedOnly, $forStudents) : [],
        ];
    }

    /** Every subject of a semester with its number of files, for the staff page. */
    public function subjectsOf(?int $yearId, ?int $semesterId): Collection
    {
        $subjects = Curriculum::query()
            ->where('academic_year_id', $yearId)
            ->where('semester_id', $semesterId)
            ->with(['subject:id,name_ar,name_en', 'track:id,name_ar,name_en', 'grade:id,name_ar,name_en,sort_order'])
            ->get()
            ->sortBy([fn ($a, $b) => [$a->grade?->sort_order, $a->grade_id, $a->subject?->name_ar] <=> [$b->grade?->sort_order, $b->grade_id, $b->subject?->name_ar]])
            ->values();
        $this->countFiles($subjects, publishedOnly: false);

        return $subjects;
    }

    /** Files whose title or description holds the words, newest first. */
    public function search(string $words, bool $publishedOnly, int $limit = 40): Collection
    {
        return ContentItem::query()
            ->when($publishedOnly, fn ($q) => $q->where('status', ContentItem::STATUS_PUBLISHED))
            ->where(fn ($q) => $q
                ->where('title', 'like', Words::like($words))
                ->orWhere('description', 'like', Words::like($words))
                // Staff also know a file by the name it was uploaded with
                ->when(! $publishedOnly, fn ($w) => $w->orWhereHas('attachments', fn ($a) => $a->where('original_name', 'like', Words::like($words)))))
            ->with([
                'grade:id,name_ar,name_en',
                'semester:id,name_ar,name_en',
                'subject:id,name_ar,name_en',
                'contentType:id,slug,name_ar,name_en'.(AccessColumns::ready() ? ',free_scope' : ''),
                ContentAttachment::listed(),
            ])
            ->latest($publishedOnly ? 'published_at' : 'created_at')
            ->limit($limit)
            ->get();
    }

    public function currentYear(): ?AcademicYear
    {
        return AcademicYear::where('is_active', true)
            ->orderByDesc('is_current')
            ->latest('id')
            ->first(['id', 'name_ar', 'name_en', 'is_current']);
    }

    /** Every grade, subject and track taught in the current year, once each. */
    public function availableSubjects(): Collection
    {
        $year = $this->currentYear();

        return $year ? Curriculum::query()
            ->where('academic_year_id', $year->id)
            ->with(['subject:id,name_ar,name_en', 'track:id,name_ar,name_en'])
            ->get(['id', 'educational_stage_id', 'grade_id', 'subject_id', 'academic_track_id'])
            ->unique(fn ($c) => "{$c->grade_id}-{$c->subject_id}-{$c->academic_track_id}")
            ->sortBy(fn ($c) => $c->subject?->name_ar)
            ->values() : collect();
    }

    /** @return Collection<int, Semester> */
    public function semesters(int $yearId): Collection
    {
        return Semester::where('academic_year_id', $yearId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'academic_year_id', 'name_ar', 'name_en', 'is_current']);
    }

    /** @param  Collection<int, Semester>  $semesters */
    public function currentSemester(Collection $semesters): ?Semester
    {
        return $semesters->firstWhere('is_current', true) ?? $semesters->first();
    }

    /**
     * Sets files_count and pending_count on curricula of the same year and semester with one query.
     *
     * @param  Collection<int, Curriculum>  $curricula
     */
    public function countFiles(Collection $curricula, bool $publishedOnly, bool $forStudents = false): void
    {
        if ($curricula->isEmpty()) {
            return;
        }

        $rows = ContentItem::query()
            ->leftJoin('curriculum_units', 'curriculum_units.id', '=', 'content_items.curriculum_unit_id')
            ->where('content_items.academic_year_id', $curricula->first()->academic_year_id)
            ->where('content_items.semester_id', $curricula->first()->semester_id)
            ->whereIn('content_items.grade_id', $curricula->pluck('grade_id')->unique()->all())
            ->when($publishedOnly, fn ($q) => $q->where('content_items.status', ContentItem::STATUS_PUBLISHED))
            ->when($forStudents, fn ($q) => $q->forStudents())
            ->groupBy('content_items.grade_id', 'content_items.subject_id', 'content_items.academic_track_id', 'curriculum_units.curriculum_id')
            ->selectRaw(
                'content_items.grade_id, content_items.subject_id, content_items.academic_track_id, curriculum_units.curriculum_id, '
                .'count(*) as total, sum(case when content_items.status = ? then 1 else 0 end) as pending',
                [ContentItem::STATUS_IN_REVIEW]
            )
            ->toBase()
            ->get();

        foreach ($curricula as $curriculum) {
            $own = $rows->filter(fn ($row) => (int) $row->grade_id === (int) $curriculum->grade_id
                && (int) $row->subject_id === (int) $curriculum->subject_id
                && ($row->curriculum_id === null || (int) $row->curriculum_id === (int) $curriculum->id)
                && (! $curriculum->academic_track_id || ! $row->academic_track_id || (int) $row->academic_track_id === (int) $curriculum->academic_track_id));

            $curriculum->setAttribute('files_count', (int) $own->sum('total'));
            $curriculum->setAttribute('pending_count', (int) $own->sum('pending'));
        }
    }

    /** The subject page that shows this file, or null when its subject is not set up. */
    public function curriculumIdFor(ContentItem $item): ?int
    {
        if ($item->curriculum_unit_id && $item->unit) {
            return $item->unit->curriculum_id;
        }

        return Curriculum::query()
            ->where('academic_year_id', $item->academic_year_id)
            ->where('semester_id', $item->semester_id)
            ->where('grade_id', $item->grade_id)
            ->where('subject_id', $item->subject_id)
            ->when($item->academic_track_id, fn ($q, $trackId) => $q
                ->where(fn ($w) => $w->where('academic_track_id', $trackId)->orWhereNull('academic_track_id'))
                ->orderByRaw('case when academic_track_id is null then 1 else 0 end'))
            ->value('id');
    }

    private function requestedCurriculum(Request $request): ?Curriculum
    {
        $query = Curriculum::with([
            'grade:id,name_ar,name_en',
            'track:id,name_ar,name_en',
            'semester:id,name_ar,name_en',
            'subject:id,name_ar,name_en',
        ]);

        if ($id = $request->integer('curriculum_id')) {
            return $query->find($id);
        }

        // Same subject after switching the year or semester
        if (($subjectId = $request->integer('subject_id')) && $request->integer('semester_id') && $request->integer('grade_id')) {
            return $query
                ->where('semester_id', $request->integer('semester_id'))
                ->where('grade_id', $request->integer('grade_id'))
                ->where('subject_id', $subjectId)
                ->where('academic_track_id', $request->integer('track_id') ?: null)
                ->first();
        }

        return null;
    }

    private function files(Curriculum $curriculum, bool $publishedOnly, bool $forStudents): Collection
    {
        return $this->itemsOf($curriculum)
            ->when($publishedOnly, fn ($q) => $q->where('status', ContentItem::STATUS_PUBLISHED))
            ->when($forStudents, fn ($q) => $q->forStudents())
            ->with([
                'contentType:id,slug,name_ar,name_en'.(AccessColumns::ready() ? ',free_scope' : ''),
                ContentAttachment::listed(),
                ...($publishedOnly ? [] : ['creator:id,name']),
            ])
            ->latest($publishedOnly ? 'published_at' : 'created_at')
            ->get();
    }

    /** Everything that belongs to a subject page. */
    public function itemsOf(Curriculum $curriculum): Builder
    {
        return ContentItem::query()
            ->where('academic_year_id', $curriculum->academic_year_id)
            ->where('semester_id', $curriculum->semester_id)
            ->where('grade_id', $curriculum->grade_id)
            ->where('subject_id', $curriculum->subject_id)
            ->when($curriculum->academic_track_id, fn ($q, $trackId) => $q
                ->where(fn ($w) => $w->where('academic_track_id', $trackId)->orWhereNull('academic_track_id')))
            // A file placed in a unit of another track's copy of the subject belongs there
            ->where(fn ($q) => $q
                ->whereNull('curriculum_unit_id')
                ->orWhereHas('unit', fn (Builder $unit) => $unit->where('curriculum_id', $curriculum->id)));
    }
}
