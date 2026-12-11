<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;
use Throwable;

class AdminSecurityReadiness
{
    private const REQUIRED_TABLES = [
        'admin_mfa_factors',
        'admin_mfa_recovery_codes',
        'admin_auth_challenges',
        'admin_verified_credentials',
        'admin_step_up_grants',
        'admin_audit_events',
        'admin_emergency_content_states',
        'admin_emergency_notifications',
        'admin_emergency_notification_recipients',
    ];

    /** Return false when the security schema is pending or the database cannot be checked. */
    public function isAvailable(): bool
    {
        try {
            foreach (self::REQUIRED_TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    return false;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return true;
    }
}
