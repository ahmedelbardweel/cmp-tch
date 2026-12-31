<?php

namespace App\Models;

use App\Services\PrivateFileStorage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfessionalCourse extends Model
{
    protected $fillable = [
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'instructor_name',
        'cover_path',
        'is_published',
        'is_free',
        'sort_order',
        'created_by',
    ];

    protected $hidden = ['cover_path'];

    protected $appends = ['cover_url'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_free' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Address of the cover image, or null when the course has none */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(function () {
            $path = $this->attributes['cover_path'] ?? null;

            return $path ? app(PrivateFileStorage::class)->publicUrl($path) : null;
        });
    }

    /** The published course that prepares for the professional licence, found by its name */
    public static function licence(): ?self
    {
        return self::where('is_published', true)->where('title_ar', 'like', '%رخصة%')->orderBy('sort_order')->orderBy('id')->first();
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class)->orderBy('sort_order')->orderBy('id');
    }

    public function standards(): HasMany
    {
        return $this->hasMany(CourseStandard::class)->orderBy('sort_order')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
