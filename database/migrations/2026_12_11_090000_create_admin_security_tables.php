<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_mfa_factors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique('admin_mfa_factors_user_uq')->constrained('users', 'id', 'admin_mfa_factors_user_fk')->restrictOnDelete();
            $table->text('secret_encrypted')->nullable();
            $table->text('pending_secret_encrypted')->nullable();
            $table->timestamp('pending_expires_at')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->unsignedBigInteger('last_totp_step')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_mfa_recovery_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factor_id')->constrained('admin_mfa_factors', 'id', 'admin_mfa_recovery_factor_fk')->cascadeOnDelete();
            $table->string('code_hash', 255);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['factor_id', 'consumed_at'], 'admin_mfa_recovery_factor_consumed_idx');
        });

        Schema::create('admin_auth_challenges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id', 'admin_auth_challenges_user_fk')->restrictOnDelete();
            $table->char('challenge_hash', 64)->unique('admin_auth_challenges_hash_uq');
            $table->string('channel', 12);
            $table->string('purpose', 16);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'purpose', 'expires_at'], 'admin_auth_challenges_user_purpose_expiry_idx');
        });

        Schema::create('admin_verified_credentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id', 'admin_verified_credentials_user_fk')->restrictOnDelete();
            $table->string('credential_type', 16);
            $table->char('credential_hash', 64)->unique('admin_verified_credentials_hash_uq');
            $table->timestamp('verified_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'credential_type', 'revoked_at'], 'admin_verified_credentials_user_state_idx');
        });

        Schema::create('admin_step_up_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id', 'admin_step_up_grants_user_fk')->restrictOnDelete();
            $table->char('grant_hash', 64)->unique('admin_step_up_grants_hash_uq');
            $table->char('credential_hash', 64);
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->string('target_id', 100)->nullable();
            $table->char('parameters_hash', 64);
            $table->string('reason', 500);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->foreign('credential_hash', 'admin_step_up_grants_credential_fk')->references('credential_hash')->on('admin_verified_credentials')->restrictOnDelete();
            $table->index(['user_id', 'action', 'expires_at'], 'admin_step_up_grants_user_action_expiry_idx');
        });

        Schema::create('admin_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index('admin_audit_events_actor_idx');
            $table->string('actor_role', 24)->nullable();
            $table->unsignedBigInteger('school_id')->nullable()->index('admin_audit_events_school_idx');
            $table->string('action', 120)->index('admin_audit_events_action_idx');
            $table->string('target_type', 100)->nullable();
            $table->string('target_id', 100)->nullable();
            $table->string('reason', 500)->nullable();
            $table->string('outcome', 24);
            $table->uuid('correlation_id')->index('admin_audit_events_correlation_idx');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index('admin_audit_events_created_idx');
        });

        Schema::create('admin_emergency_content_states', function (Blueprint $table): void {
            $table->id();
            $table->string('resource_type', 40);
            $table->unsignedBigInteger('resource_id');
            $table->boolean('is_restricted')->default(true);
            $table->string('reason', 500);
            $table->foreignId('changed_by')->constrained('users', 'id', 'admin_emergency_content_changed_by_fk')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['resource_type', 'resource_id'], 'admin_emergency_content_resource_uq');
            $table->index(['is_restricted', 'resource_type'], 'admin_emergency_content_restriction_idx');
        });

        Schema::create('admin_emergency_notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->text('body');
            $table->string('recipient_type', 24);
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('status', 16)->default('draft');
            $table->string('reason', 500)->nullable();
            $table->foreignId('created_by')->constrained('users', 'id', 'admin_emergency_notifications_creator_fk')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at'], 'admin_emergency_notifications_status_idx');
            $table->index(['recipient_type', 'recipient_id'], 'admin_emergency_notifications_recipient_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_emergency_notifications');
        Schema::dropIfExists('admin_emergency_content_states');
        Schema::dropIfExists('admin_audit_events');
        Schema::dropIfExists('admin_step_up_grants');
        Schema::dropIfExists('admin_verified_credentials');
        Schema::dropIfExists('admin_auth_challenges');
        Schema::dropIfExists('admin_mfa_recovery_codes');
        Schema::dropIfExists('admin_mfa_factors');
    }
};
