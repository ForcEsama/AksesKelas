<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'school_id',
    'name',
    'email',
    'password',
    'is_active',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function accessibilityPreference(): HasOne
    {
        return $this->hasOne(AccessibilityPreference::class);
    }

    public function classMemberships(): HasMany
    {
        return $this->hasMany(ClassMember::class);
    }

    public function studentMemberships(): HasMany
    {
        return $this->classMemberships()
            ->where('member_role', 'student')
            ->where('is_active', true);
    }

    public function studentMembershipsForAcademicYear(AcademicYear $academicYear): HasMany
    {
        return $this->studentMemberships()
            ->where('academic_year_id', $academicYear->id);
    }

    public function teachingMemberships(): HasMany
    {
        return $this->classMemberships()
            ->where('member_role', 'teacher')
            ->where('is_active', true);
    }

    public function studentClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            ClassRoom::class,
            'class_members',
            'user_id',
            'class_id'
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
            ->wherePivot('member_role', 'student')
            ->wherePivot('is_active', true);
    }

    public function teachingClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            ClassRoom::class,
            'class_members',
            'user_id',
            'class_id'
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
            ->wherePivot('member_role', 'teacher')
            ->wherePivot('is_active', true);
    }

    public function hasRole(string $slug): bool
    {
        return $this->activeRole()?->slug === $slug;
    }

    public function activeRole(): ?Role
    {
        $assignments = $this->userRoles()->with('role')->limit(2)->get();

        if ($assignments->count() !== 1) {
            return null;
        }

        $role = $assignments->first()?->role;

        return $role && in_array($role->slug, Role::VALID_SLUGS, true)
            ? $role
            : null;
    }

    public function roleHistories(): HasMany
    {
        return $this->hasMany(UserRoleHistory::class)->orderByDesc('changed_at');
    }

    public function createdEvaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'created_by');
    }

    public function evaluationAttempts(): HasMany
    {
        return $this->hasMany(EvaluationAttempt::class, 'student_id');
    }
}
