<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseLesson extends Model
{
    protected $fillable = [
        'professional_course_id',
        'title_ar',
        'title_en',
        'description',
        'video_url',
        'video_path',
        'attachment_path',
        'attachment_name',
        'duration_minutes',
        'sort_order',
        'is_published',
        'is_free',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
            'is_free' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(ProfessionalCourse::class, 'professional_course_id');
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(CourseLessonProgress::class);
    }
}
