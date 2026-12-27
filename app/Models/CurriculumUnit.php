<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumUnit extends Model
{
    protected $fillable = ['curriculum_id', 'title_ar', 'title_en', 'sort_order'];

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(CurriculumLesson::class)->orderBy('sort_order')->orderBy('id');
    }
}
