<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassRoom extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'school_id',
        'name',
        'grade_level',
        'academic_year',
        'academic_year_id',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    public function teacherMemberships(): HasMany
    {
        return $this->members()->where('member_role', 'teacher');
    }

    public function studentMemberships(): HasMany
    {
        return $this->members()->where('member_role', 'student');
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'class_members',
            'class_id',
            'user_id'
        )
            ->withPivot([
                'id',
                'member_role',
                'academic_year',
                'is_active',
                'joined_at',
                'left_at',
            ])
            ->withTimestamps()
            ->wherePivot('member_role', 'teacher');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'class_members',
            'class_id',
            'user_id'
        )
            ->withPivot([
                'id',
                'member_role',
                'academic_year',
                'is_active',
                'joined_at',
                'left_at',
            ])
            ->withTimestamps()
            ->wherePivot('member_role', 'student');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(
            Subject::class,
            'class_subjects',
            'class_id',
            'subject_id'
        )
            ->withPivot([
                'id',
                'school_id',
                'is_active',
                'sort_order',
                'assigned_at',
                'removed_at',
            ])
            ->withTimestamps();
    }
}
