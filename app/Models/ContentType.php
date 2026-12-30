<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ContentType extends Model
{
    /** What a teacher without a subscription can download of this type */
    public const FREE_NONE = 'none';
    /** From before content was arranged by service. The database update replaces them. */
    public const FREE_LESSON = 'lesson';
    public const FREE_UNIT = 'unit';
    public const FREE_ALL = 'all';

    public const FREE_SCOPES = [self::FREE_NONE, self::FREE_ALL];

    /** The sections of the services. Their names are in resources/js/utils/fileTypeGroups.js */
    public const CATEGORIES = ['exams', 'booklets', 'lesson', 'homework', 'plans', 'records', 'books', 'lab', 'portfolio'];

    protected $fillable = ['slug', 'name_ar', 'name_en', 'is_active', 'free_scope', 'for_students', 'category', 'sort_order', 'free_note_ar', 'paid_note_ar'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'for_students' => 'boolean'];
    }

    /**
     * In the order of the service list. Sorted here, not in the query, because the order column
     * may not exist until an admin updates the database.
     *
     * @return Collection<int, self>
     */
    public static function ordered(bool $activeOnly = false): Collection
    {
        return self::when($activeOnly, fn ($q) => $q->where('is_active', true))->get()
            ->sortBy([fn ($a, $b) => [$a->sort_order ?? 9999, $a->id] <=> [$b->sort_order ?? 9999, $b->id]])->values();
    }
}
