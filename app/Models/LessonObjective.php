<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonObjective extends Model
{
    protected $fillable = ['curriculum_lesson_id', 'objective_ar', 'objective_en', 'sort_order'];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CurriculumLesson::class, 'curriculum_lesson_id');
    }
}
