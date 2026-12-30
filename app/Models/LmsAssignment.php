<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'course_id',
    'created_by',
    'title',
    'description',
    'due_at',
    'max_score',
    'attachment_path',
    'attachment_name',
    'attachment_mime',
    'attachment_size',
    'allow_late_submission',
    'is_published',
])]
class LmsAssignment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'max_score' => 'integer',
            'attachment_size' => 'integer',
            'allow_late_submission' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(LmsCourse::class, 'course_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LmsSubmission::class, 'assignment_id');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(LmsComment::class, 'commentable')->latest();
    }

    public function isPastDue(): bool
    {
        return $this->due_at->isPast();
    }
}
