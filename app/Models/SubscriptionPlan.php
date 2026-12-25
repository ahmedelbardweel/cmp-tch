<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'slug',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'price',
        'currency',
        'duration_days',
        'max_devices',
        'allowed_stage_ids',
        'allowed_subject_ids',
        'allowed_content_type_ids',
        'daily_download_limit',
        'monthly_download_limit',
        'allow_weekly_distribution',
        'features_ar',
        'features_en',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_days' => 'integer',
            'max_devices' => 'integer',
            'allowed_stage_ids' => 'array',
            'allowed_subject_ids' => 'array',
            'allowed_content_type_ids' => 'array',
            'daily_download_limit' => 'integer',
            'monthly_download_limit' => 'integer',
            'allow_weekly_distribution' => 'boolean',
            'features_ar' => 'array',
            'features_en' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function allowsStage(int $stageId): bool
    {
        if (empty($this->allowed_stage_ids)) {
            return true;
        }

        return in_array($stageId, array_map('intval', $this->allowed_stage_ids), true);
    }

    public function allowsSubject(int $subjectId): bool
    {
        if (empty($this->allowed_subject_ids)) {
            return true;
        }

        return in_array($subjectId, array_map('intval', $this->allowed_subject_ids), true);
    }

    public function allowsContentType(int $contentTypeId): bool
    {
        if (empty($this->allowed_content_type_ids)) {
            return true;
        }

        return in_array($contentTypeId, array_map('intval', $this->allowed_content_type_ids), true);
    }

    public function allowsContentItem(ContentItem $item): bool
    {
        return $this->allowsStage((int) $item->educational_stage_id)
            && $this->allowsSubject((int) $item->subject_id)
            && $this->allowsContentType((int) $item->content_type_id);
    }
}
