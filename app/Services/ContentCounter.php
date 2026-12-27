<?php

namespace App\Services;

use App\Models\ContentItem;
use Illuminate\Support\Collection;

/**
 * Adds content totals to a list of models with one grouped query instead of one query per model.
 */
class ContentCounter
{
    /**
     * @param  array<string, int>  $where
     * @param  array<string, string>  $attributes  attribute to set => total | pending | published
     */
    public function annotate(Collection $models, string $column, array $where, array $attributes, string $key = 'id'): Collection
    {
        if ($models->isEmpty()) {
            return $models;
        }

        $rows = ContentItem::query()
            ->where($where)
            ->whereIn($column, $models->pluck($key)->unique()->all())
            ->groupBy($column)
            ->selectRaw(
                "{$column} as group_key, count(*) as total, "
                .'sum(case when status in (?, ?) then 1 else 0 end) as pending, '
                .'sum(case when status = ? then 1 else 0 end) as published',
                [ContentItem::STATUS_DRAFT, ContentItem::STATUS_IN_REVIEW, ContentItem::STATUS_PUBLISHED]
            )
            ->toBase()
            ->get()
            ->keyBy('group_key');

        return $models->each(function ($model) use ($rows, $attributes, $key) {
            $row = $rows->get($model->getAttribute($key));
            foreach ($attributes as $attribute => $field) {
                $model->setAttribute($attribute, (int) ($row->{$field} ?? 0));
            }
        });
    }
}
