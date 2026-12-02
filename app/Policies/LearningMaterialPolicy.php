<?php

namespace App\Policies;

use App\Exceptions\MyClassDataConflict;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\User;
use App\Services\LearningMaterialAccess;

class LearningMaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->hasRole('teacher') || $user->hasRole('student'));
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasRole('teacher');
    }

    public function view(User $user, LearningMaterial $material): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole('teacher')) {
            return app(LearningMaterialAccess::class)->teacherCanView($user, $material);
        }

        if ($user->hasRole('student')) {
            return app(LearningMaterialAccess::class)->studentCanRead($user, $material);
        }

        return false;
    }

    public function update(User $user, LearningMaterial $material): bool
    {
        return $user->is_active && app(LearningMaterialAccess::class)->teacherCanManage($user, $material)
            && $material->status !== 'archived';
    }

    public function publish(User $user, LearningMaterial $material): bool
    {
        return $user->is_active && $user->hasRole('teacher')
            && app(LearningMaterialAccess::class)->teacherCanManage($user, $material)
            && $material->status === 'draft';
    }

    public function archive(User $user, LearningMaterial $material): bool
    {
        return $user->is_active && $user->hasRole('teacher')
            && app(LearningMaterialAccess::class)->teacherCanManage($user, $material)
            && $material->status !== 'archived';
    }

    public function manageAttachment(
        User $user,
        LearningMaterial $material,
    ): bool {
        return $user->is_active && $material->status !== 'archived'
            && app(LearningMaterialAccess::class)->teacherCanManage($user, $material);
    }

    public function viewAttachment(
        User $user,
        LearningMaterial $material,
        LearningMaterialAttachment $attachment,
    ): bool {
        if ((int) $attachment->learning_material_id !== (int) $material->id) {
            return false;
        }

        try {
            return $this->view($user, $material);
        } catch (MyClassDataConflict) {
            return false;
        }
    }
}
