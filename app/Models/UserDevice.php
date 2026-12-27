<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserDevice extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_BLOCKED = 'blocked';

    protected $fillable = [
        'user_id',
        'device_uuid',
        'device_name',
        'platform',
        'browser',
        'ip_address',
        'user_agent',
        'status',
        'session_id',
        'approved_by',
        'approved_at',
        'last_used_at',
        'revoked_at',
    ];

    /** The session id is a login credential and must never reach a page or the API. */
    protected $hidden = ['session_id'];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class, 'device_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
