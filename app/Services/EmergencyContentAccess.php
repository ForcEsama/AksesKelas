<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmergencyContentAccess
{
    public function isRestricted(string $type, int|string $id): bool
    {
        return Schema::hasTable('admin_emergency_content_states')
            && DB::table('admin_emergency_content_states')
                ->where('resource_type', $type)
                ->where('resource_id', $id)
                ->where('is_restricted', true)
                ->exists();
    }

    public function assertAccessible(string $type, int|string $id): void
    {
        abort_unless(! $this->isRestricted($type, $id), 403, 'Konten ini sementara dibatasi oleh Administrator.');
    }

    public function excludeRestricted(Builder $query, string $type, string $qualifiedId): Builder
    {
        if (! Schema::hasTable('admin_emergency_content_states')) {
            return $query;
        }

        return $query->whereNotExists(function ($states) use ($type, $qualifiedId): void {
            $states->selectRaw('1')
                ->from('admin_emergency_content_states as emergency_states')
                ->where('emergency_states.resource_type', $type)
                ->where('emergency_states.is_restricted', true)
                ->whereColumn('emergency_states.resource_id', $qualifiedId);
        });
    }
}
