<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/** One part of a course, such as "Standard 1: Mathematics" */
class CourseStandard extends Model
{
    protected $fillable = ['professional_course_id', 'title_ar', 'title_en', 'is_free', 'sort_order'];

    protected function casts(): array
    {
        return ['is_free' => 'boolean', 'sort_order' => 'integer'];
    }

    /** The tables arrive with a database update that an admin runs after a new version is published */
    public static function ready(): bool
    {
        return Schema::hasTable('course_standard_items');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(ProfessionalCourse::class, 'professional_course_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class)->orderBy('sort_order')->orderBy('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CourseStandardItem::class)->orderBy('id');
    }
}
