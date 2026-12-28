<?php

namespace App\Services;

use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use Illuminate\Support\Collection;

/** Decides which files a teacher can download without a subscription. */
class FreeContent
{
    public function isFree(ContentItem $item): bool
    {
        return in_array($item->id, $this->freeIds(collect([$item])), true);
    }

    /**
     * A choice made on the file itself wins over the rule of its type.
     *
     * @param  Collection<int, ContentItem>  $items
     * @return list<int>
     */
    public function freeIds(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        $scopes = ContentType::all()->pluck('free_scope', 'id');
        $needsPlace = $items->filter(fn ($item) => $item->free_access === null
            && $item->curriculum_unit_id
            && in_array($scopes[$item->content_type_id] ?? null, [ContentType::FREE_LESSON, ContentType::FREE_UNIT], true));
        [$firstUnits, $firstLessons] = $this->firsts($needsPlace->pluck('curriculum_unit_id')->unique());

        return $items->filter(fn ($item) => $item->free_access ?? match ($scopes[$item->content_type_id] ?? null) {
            ContentType::FREE_ALL => true,
            ContentType::FREE_UNIT => in_array($item->curriculum_unit_id, $firstUnits, true),
            ContentType::FREE_LESSON => $item->curriculum_lesson_id !== null && in_array($item->curriculum_lesson_id, $firstLessons, true),
            default => false,
        })->pluck('id')->values()->all();
    }

    /**
     * The first unit of each subject these units belong to, and the first lesson of that unit.
     *
     * @return array{0: list<int>, 1: list<int>}
     */
    private function firsts(Collection $unitIds): array
    {
        if ($unitIds->isEmpty()) {
            return [[], []];
        }

        $units = CurriculumUnit::query()
            ->whereIn('curriculum_id', CurriculumUnit::whereIn('id', $unitIds)->select('curriculum_id'))
            ->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'curriculum_id'])
            ->unique('curriculum_id')->pluck('id');
        $lessons = CurriculumLesson::query()
            ->whereIn('curriculum_unit_id', $units)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'curriculum_unit_id'])
            ->unique('curriculum_unit_id')->pluck('id');

        return [$units->all(), $lessons->all()];
    }
}
