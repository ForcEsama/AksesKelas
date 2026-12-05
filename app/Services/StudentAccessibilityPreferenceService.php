<?php

namespace App\Services;

use App\Models\AccessibilityPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentAccessibilityPreferenceService
{
    /** Persist allowlisted preference values for the authenticated student in one transaction. */
    public function update(User $student, array $changes): AccessibilityPreference
    {
        return $this->persist($student, $changes);
    }

    /** Restore the approved defaults without deleting the student's preference record. */
    public function reset(User $student): AccessibilityPreference
    {
        return $this->persist($student, AccessibilityPreference::DEFAULTS);
    }

    private function persist(User $student, array $changes): AccessibilityPreference
    {
        $userId = $student->getKey();

        return DB::transaction(function () use ($userId, $changes): AccessibilityPreference {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $stored = AccessibilityPreference::query()->where('user_id', $userId)->first();
            $values = array_merge(
                AccessibilityPreference::DEFAULTS,
                $stored?->only(array_keys(AccessibilityPreference::DEFAULTS)) ?? [],
                $changes,
            );
            $now = now();

            DB::table('accessibility_preferences')->upsert([
                ['user_id' => $userId, ...$values, 'created_at' => $now, 'updated_at' => $now],
            ], ['user_id'], [...array_keys($values), 'updated_at']);

            return AccessibilityPreference::query()->where('user_id', $userId)->firstOrFail();
        });
    }
}
