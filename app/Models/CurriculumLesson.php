<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumLesson extends Model
{
    protected $fillable = ['curriculum_unit_id', 'title_ar', 'title_en', 'sort_order'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(LessonObjective::class)->orderBy('sort_order');
    }
}
