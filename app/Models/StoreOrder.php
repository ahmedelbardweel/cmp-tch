<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'order_number',
        'product_id',
        'user_id',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'coupon_code',
        'subtotal',
        'discount_amount',
        'total',
        'currency',
        'status',
        'gateway_code',
        'gateway_reference',
        'download_token',
        'download_count',
        'max_downloads',
        'paid_at',
        'last_downloaded_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'download_count' => 'integer',
            'max_downloads' => 'integer',
            'paid_at' => 'datetime',
            'last_downloaded_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canDownload(): bool
    {
        return $this->status === self::STATUS_PAID
            && $this->download_count < $this->max_downloads;
    }

    public function remainingDownloads(): int
    {
        return max(0, $this->max_downloads - $this->download_count);
    }
}
