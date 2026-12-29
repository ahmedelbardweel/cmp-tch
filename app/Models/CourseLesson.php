<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseLesson extends Model
{
    protected $fillable = [
        'professional_course_id',
        'course_standard_id',
        'title_ar',
        'title_en',
        'description',
        'video_url',
        'video_path',
        'attachment_path',
        'attachment_name',
        'duration_minutes',
        'duration_seconds',
        'sort_order',
        'is_published',
        'is_free',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'duration_seconds' => 'integer',
            'course_standard_id' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(ProfessionalCourse::class, 'professional_course_id');
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(CourseStandard::class, 'course_standard_id');
    }

    /** Length in seconds. Older lessons only know their minutes. */
    public function seconds(): int
    {
        return (int) ($this->duration_seconds ?? ($this->duration_minutes ?? 0) * 60);
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(CourseLessonProgress::class);
    }
}
