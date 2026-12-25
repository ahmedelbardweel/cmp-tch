<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationalStage extends Model
{
    protected $fillable = ['name_ar', 'name_en', 'has_tracks', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['has_tracks' => 'boolean', 'is_active' => 'boolean'];
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class)->orderBy('sort_order');
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(AcademicTrack::class)->orderBy('sort_order');
    }
}
