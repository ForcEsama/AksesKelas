<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningMaterial extends Model
{
    use SoftDeletes;

    public const CONTENT_TYPES = ['pdf', 'image', 'video', 'link', 'text'];

    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'learning_week_id',
        'title',
        'description',
        'content_type',
        'body',
        'external_url',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function learningWeek(): BelongsTo
    {
        return $this->belongsTo(LearningWeek::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LearningMaterialAttachment::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(LearningMaterialRevision::class)->orderByDesc('revision');
    }
}
