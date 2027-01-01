<?php

namespace App\Models;

use App\Support\SchemaReady;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProblemReport extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_SOLVED = 'solved';

    /** reason => [Arabic, English] */
    public const REASONS = [
        'broken' => ['لا يفتح أو لا يُحمّل', 'Does not open or download'],
        'mistake' => ['خطأ في المحتوى', 'A mistake in the content'],
        'missing' => ['محتوى ناقص', 'Something is missing'],
        'other' => ['مشكلة أخرى', 'Another problem'],
    ];

    protected $fillable = ['user_id', 'kind', 'target_id', 'place', 'path', 'reason', 'message', 'status'];

    /** False until the database is updated from the site; the cards have no menu until then */
    public static function ready(): bool
    {
        return SchemaReady::table('problem_reports');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
