<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A test or a file of a standard: either a link or an uploaded file */
class CourseStandardItem extends Model
{
    public const TEST = 'test';

    public const FILE = 'file';

    protected $fillable = ['course_standard_id', 'kind', 'title', 'url', 'file_path', 'file_name'];

    protected $hidden = ['file_path'];

    public function standard(): BelongsTo
    {
        return $this->belongsTo(CourseStandard::class, 'course_standard_id');
    }
}
