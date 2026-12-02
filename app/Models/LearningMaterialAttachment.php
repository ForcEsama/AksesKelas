<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningMaterialAttachment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'disk',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    public function learningMaterial(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class);
    }
}
