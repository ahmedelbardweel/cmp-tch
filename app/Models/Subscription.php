<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_PENDING = 'pending';

    protected $fillable = [
        'user_id',
        'plan_id',
        'coupon_id',
        'status',
        'original_price',
        'discount_amount',
        'final_price',
        'currency',
        'starts_at',
        'ends_at',
        'cancelled_at',
        'notes',
        'chosen_subjects',
        'includes_courses',
        'allowed_course_ids',
    ];

    protected function casts(): array
    {
        return [
            'chosen_subjects' => 'array',
            'includes_courses' => 'boolean',
            'allowed_course_ids' => 'array',
            'original_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'final_price' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** Whether the subjects the teacher picked, if the plan asks for them, include this one. */
    public function allowsSubject(int $gradeId, int $subjectId, ?int $trackId): bool
    {
        if (! $this->plan?->subjects_limit && ! $this->chosen_subjects) {
            return true;
        }

        return collect($this->chosen_subjects)->contains(fn ($row) => (int) $row['grade_id'] === $gradeId
            && (int) $row['subject_id'] === $subjectId
            && (! $trackId || empty($row['academic_track_id']) || (int) $row['academic_track_id'] === $trackId));
    }

    public function allowsContentItem(ContentItem $item): bool
    {
        return $this->plan !== null
            && $this->plan->allowsContentItem($item)
            && $this->allowsSubject((int) $item->grade_id, (int) $item->subject_id, $item->academic_track_id);
    }

    /** Uses what was bought, not what the plan includes today. */
    public function allowsCourse(int $courseId): bool
    {
        $bought = $this->includes_courses !== null;
        $included = $bought ? $this->includes_courses : ($this->plan?->includes_courses ?? true);
        $ids = $bought ? $this->allowed_course_ids : $this->plan?->allowed_course_ids;

        return $included && (empty($ids) || in_array($courseId, array_map('intval', $ids), true));
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->ends_at && $this->ends_at->isFuture();
    }
}
