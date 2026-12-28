<?php

namespace App\Services;

use App\Models\ContentItem;
use App\Models\Curriculum;
use App\Models\Subscription;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Support\Collection;

/** The subjects a teacher chose, ready to show as cards, and what is new in them. */
class TeacherSubjectList
{
    public function __construct(
        private readonly SubjectBrowser $browser,
        private readonly SubscriptionAccessService $access,
    ) {}

    /** @return Collection<int, array<string, mixed>> each subject with its page and number of files in one semester */
    public function cards(User $user, ?int $yearId, ?int $semesterId): Collection
    {
        $mine = $user->teacherSubjects()
            ->with(['grade:id,educational_stage_id,name_ar,name_en', 'subject:id,name_ar,name_en', 'track:id,name_ar,name_en'])
            ->get();
        if ($mine->isEmpty()) {
            return collect();
        }

        $isStaff = $this->access->isStaff($user);
        $subscriptions = $isStaff ? collect() : $this->access->contentSubscriptions($user);
        $curricula = ! $semesterId ? collect() : Curriculum::query()
            ->where('academic_year_id', $yearId)
            ->where('semester_id', $semesterId)
            ->whereIn('grade_id', $mine->pluck('grade_id')->unique()->all())
            ->whereIn('subject_id', $mine->pluck('subject_id')->unique()->all())
            ->get();
        $this->browser->countFiles($curricula, publishedOnly: true);

        return $mine
            ->map(function (TeacherSubject $row) use ($curricula, $isStaff, $subscriptions) {
                $curriculum = $curricula->first(fn ($c) => $c->grade_id === $row->grade_id
                    && $c->subject_id === $row->subject_id
                    && $c->academic_track_id === $row->academic_track_id);

                return [
                    ...$row->only(['id', 'grade_id', 'subject_id', 'academic_track_id', 'grade', 'subject', 'track']),
                    'curriculum_id' => $curriculum?->id,
                    'files_count' => $curriculum?->files_count ?? 0,
                    'subscribed' => $isStaff || $subscriptions->contains(fn (Subscription $s) => $s->plan->allowsStage((int) $row->grade->educational_stage_id)
                        && $s->plan->allowsGrade($row->grade_id)
                        && $s->plan->allowsSubject($row->subject_id)
                        && $s->allowsSubject($row->grade_id, $row->subject_id, $row->academic_track_id)),
                ];
            })
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $mine  what cards() returned
     * @return Collection<int, ContentItem> the newest published files of these subjects
     */
    public function newest(User $user, Collection $mine, int $limit = 5): Collection
    {
        if ($mine->isEmpty()) {
            return collect();
        }

        $items = ContentItem::query()
            ->where('status', ContentItem::STATUS_PUBLISHED)
            ->where(function ($query) use ($mine) {
                foreach ($mine as $row) {
                    $query->orWhere(fn ($q) => $q
                        ->where('grade_id', $row['grade_id'])
                        ->where('subject_id', $row['subject_id'])
                        ->when($row['academic_track_id'], fn ($w, $track) => $w
                            ->where(fn ($t) => $t->where('academic_track_id', $track)->orWhereNull('academic_track_id'))));
                }
            })
            ->with([
                'grade:id,name_ar,name_en',
                'subject:id,name_ar,name_en',
                'lesson:id,title_ar,title_en',
                'contentType:id,slug,name_ar,name_en',
                'attachments:id,content_item_id,original_name,extension,file_size',
            ])
            ->latest('published_at')
            ->latest('id')
            ->limit($limit)
            ->get();

        return $this->access->markDownloadable($user, $items);
    }
}
