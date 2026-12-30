<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'category',
    'grade_level',
    'minimum_passing_score',
    'hours_per_week',
    'description',
    'is_active',
])]
class Subject extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'minimum_passing_score' => 'integer',
            'hours_per_week' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function curricula(): BelongsToMany
    {
        return $this->belongsToMany(Curriculum::class)
            ->withPivot(['grade_level', 'hours_per_week'])
            ->withTimestamps();
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }
}
