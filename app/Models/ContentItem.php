<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentItem extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'academic_year_id',
        'educational_stage_id',
        'grade_id',
        'academic_track_id',
        'semester_id',
        'subject_id',
        'curriculum_unit_id',
        'curriculum_lesson_id',
        'content_type_id',
        'question_type_id',
        'difficulty_level_id',
        'title',
        'description',
        'status',
        'review_note',
        'created_by',
        'reviewed_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function stage(): BelongsTo { return $this->belongsTo(EducationalStage::class, 'educational_stage_id'); }
    public function grade(): BelongsTo { return $this->belongsTo(Grade::class); }
    public function track(): BelongsTo { return $this->belongsTo(AcademicTrack::class, 'academic_track_id'); }
    public function semester(): BelongsTo { return $this->belongsTo(Semester::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function unit(): BelongsTo { return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id'); }
    public function lesson(): BelongsTo { return $this->belongsTo(CurriculumLesson::class, 'curriculum_lesson_id'); }
    public function contentType(): BelongsTo { return $this->belongsTo(ContentType::class); }
    public function questionType(): BelongsTo { return $this->belongsTo(QuestionType::class); }
    public function difficultyLevel(): BelongsTo { return $this->belongsTo(DifficultyLevel::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function attachments(): HasMany
    {
        return $this->hasMany(ContentAttachment::class);
    }
}
