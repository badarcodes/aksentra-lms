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
    'chapter_number',
    'chapter_title',
    'meeting_number',
    'meeting_title',
    'title',
    'content_type',
    'description',
    'file_path',
    'file_name',
    'file_mime',
    'file_size',
    'video_url',
    'is_published',
    'published_at',
])]
class LmsMaterial extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'chapter_number' => 'integer',
            'meeting_number' => 'integer',
            'file_size' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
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

    public function progressRecords(): HasMany
    {
        return $this->hasMany(LmsMaterialProgress::class, 'material_id');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(LmsComment::class, 'commentable')->latest();
    }

    public function formattedFileSize(): string
    {
        if (! $this->file_size) {
            return '';
        }

        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2).' MB';
        }

        return number_format($this->file_size / 1024, 1).' KB';
    }
}
