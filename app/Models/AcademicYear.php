<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = ['name_ar', 'name_en', 'is_current', 'is_active'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean', 'is_active' => 'boolean'];
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class)->orderBy('sort_order');
    }

    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
