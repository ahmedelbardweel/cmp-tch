<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Curriculum extends Model
{
    protected $fillable = [
        'academic_year_id',
        'educational_stage_id',
        'grade_id',
        'academic_track_id',
        'semester_id',
        'subject_id',
        'service_ids',
    ];

    protected function casts(): array
    {
        return ['service_ids' => 'array'];
    }

    /** The column exists only after an admin updates the database from the site */
    public static function keepsServices(): bool
    {
        return Schema::hasColumn('curricula', 'service_ids');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class, 'educational_stage_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(AcademicTrack::class, 'academic_track_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(CurriculumUnit::class)->orderBy('sort_order')->orderBy('id');
    }

    public function weeklyDistributions(): HasMany
    {
        return $this->hasMany(WeeklyDistribution::class)->orderBy('week_number');
    }
}
