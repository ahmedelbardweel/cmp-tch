<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreProduct extends Model
{
    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_EXTERNAL = 'external';

    protected $fillable = [
        'category_id',
        'slug',
        'title_ar',
        'title_en',
        'summary_ar',
        'summary_en',
        'description_ar',
        'description_en',
        'price',
        'compare_at_price',
        'currency',
        'cover_image_url',
        'preview_url',
        'file_source',
        'file_disk',
        'file_path',
        'file_name',
        'file_url',
        'file_format',
        'max_downloads',
        'sales_count',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected $hidden = [
        'file_disk',
        'file_path',
        'file_url',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'max_downloads' => 'integer',
            'sales_count' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'category_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class, 'product_id');
    }

    public function hasDeliverableFile(): bool
    {
        if ($this->file_source === self::SOURCE_UPLOAD) {
            return ! empty($this->file_path);
        }

        return ! empty($this->file_url);
    }
}
