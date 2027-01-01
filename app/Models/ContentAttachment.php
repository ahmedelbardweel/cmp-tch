<?php

namespace App\Models;

use App\Services\FileFacts;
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
        'audience',
    ];

    /** What lists show of a file, for with(). The audience is missing until an admin updates the database from the site. */
    public static function listed(string $more = ''): string
    {
        return 'attachments:id,content_item_id,original_name,extension,file_size'.(FileFacts::counts('content_attachments') ? ',downloads' : '').$more.(ContentItem::hasVersions() ? ',audience' : '');
    }

    public function contentItem(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
