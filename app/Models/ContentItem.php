<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ContentItem extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    /** The text for both, or the man's wording when there are two versions; then the woman's */
    public const TEXTS = ['body', 'body_female'];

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
        'body',
        'status',
        'review_note',
        'created_by',
        'reviewed_by',
        'published_at',
        'free_access',
        'for_students',
        'two_versions',
        'body_female',
        'section',
    ];

    /** The text is part of what a subscriber pays for: lists only say that there is one */
    protected $hidden = self::TEXTS;

    protected $appends = ['has_text'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'free_access' => 'boolean',
            'for_students' => 'boolean',
            'two_versions' => 'boolean',
        ];
    }

    public function getHasTextAttribute(): bool
    {
        return filled($this->attributes['body'] ?? null) || filled($this->attributes['body_female'] ?? null);
    }

    /** The column exists only after an admin updates the database from the site */
    public static function hasBody(): bool
    {
        return Schema::hasColumn('content_items', 'body');
    }

    /** One wording for men and another for women; also after an update from the site */
    public static function hasVersions(): bool
    {
        return Schema::hasColumn('content_items', 'two_versions');
    }

    /** Named sections inside a service; also after an update from the site */
    public static function hasSections(): bool
    {
        return Schema::hasColumn('content_items', 'section');
    }

    /** Published files on the students' page: chosen on the file, or through its type.
     *  A file kept for subscribers needs the choice on the file itself. */
    public function scopeForStudents(Builder $query): void
    {
        $query->where('content_items.status', self::STATUS_PUBLISHED)
            ->where(fn (Builder $q) => $q
                ->where('content_items.for_students', true)
                ->orWhere(fn (Builder $w) => $w
                    ->whereNull('content_items.for_students')
                    ->where(fn (Builder $open) => $open->whereNull('content_items.free_access')->orWhere('content_items.free_access', true))
                    ->whereIn('content_items.content_type_id', ContentType::where('for_students', true)->select('id'))));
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
