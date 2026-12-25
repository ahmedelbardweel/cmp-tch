<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'code',
        'type',
        'value',
        'max_uses',
        'used_count',
        'min_amount',
        'allowed_plan_ids',
        'starts_at',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'min_amount' => 'decimal:2',
            'allowed_plan_ids' => 'array',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->type === self::TYPE_PERCENT) {
            $discount = round($amount * ((float) $this->value / 100), 2);
        } else {
            $discount = round((float) $this->value, 2);
        }

        return min($amount, max(0, $discount));
    }

    public function appliesToPlan(int $planId): bool
    {
        if (empty($this->allowed_plan_ids)) {
            return true;
        }

        return in_array($planId, array_map('intval', $this->allowed_plan_ids), true);
    }
}
