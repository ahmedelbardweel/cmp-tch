<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentAttachment extends Model
{
    protected $fillable = [
        'content_item_id',
        'original_name',
        'file_path',
        'extension',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    public function contentItem(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
