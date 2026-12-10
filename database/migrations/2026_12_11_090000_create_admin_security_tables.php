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
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->text('secret_encrypted')->nullable();
            $table->text('pending_secret_encrypted')->nullable();
            $table->timestamp('pending_expires_at')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->unsignedBigInteger('last_totp_step')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_mfa_recovery_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('factor_id')->constrained('admin_mfa_factors')->cascadeOnDelete();
            $table->string('code_hash', 255);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['factor_id', 'consumed_at']);
        });

        Schema::create('admin_auth_challenges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->char('challenge_hash', 64)->unique();
            $table->string('channel', 12);
            $table->string('purpose', 16);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'purpose', 'expires_at']);
        });

        Schema::create('admin_verified_credentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('credential_type', 16);
            $table->char('credential_hash', 64)->unique();
            $table->timestamp('verified_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'credential_type', 'revoked_at']);
        });

        Schema::create('admin_step_up_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->char('grant_hash', 64)->unique();
            $table->char('credential_hash', 64);
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->string('target_id', 100)->nullable();
            $table->char('parameters_hash', 64);
            $table->string('reason', 500);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->foreign('credential_hash')->references('credential_hash')->on('admin_verified_credentials')->restrictOnDelete();
            $table->index(['user_id', 'action', 'expires_at']);
        });

        Schema::create('admin_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_role', 24)->nullable();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('action', 120)->index();
            $table->string('target_type', 100)->nullable();
            $table->string('target_id', 100)->nullable();
            $table->string('reason', 500)->nullable();
            $table->string('outcome', 24);
            $table->uuid('correlation_id')->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('admin_emergency_content_states', function (Blueprint $table): void {
            $table->id();
            $table->string('resource_type', 40);
            $table->unsignedBigInteger('resource_id');
            $table->boolean('is_restricted')->default(true);
            $table->string('reason', 500);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['resource_type', 'resource_id']);
            $table->index(['is_restricted', 'resource_type']);
        });

        Schema::create('admin_emergency_notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->text('body');
            $table->string('recipient_type', 24);
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('status', 16)->default('draft');
            $table->string('reason', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
            $table->index(['recipient_type', 'recipient_id']);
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
