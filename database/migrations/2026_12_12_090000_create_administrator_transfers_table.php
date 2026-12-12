<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrator_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('initiated_by')->constrained('users', 'id', 'admin_transfers_initiator_fk')->restrictOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users', 'id', 'admin_transfers_recipient_fk')->restrictOnDelete();
            $table->foreignId('school_id')->constrained('schools', 'id', 'admin_transfers_school_fk')->restrictOnDelete();
            $table->string('status', 16)->default('pending');
            $table->string('reason', 500);
            $table->json('impact_snapshot');
            $table->char('preview_hash', 64);
            $table->unsignedTinyInteger('active_lock')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique('active_lock', 'admin_transfers_active_lock_uq');
            $table->index(['recipient_user_id', 'status', 'expires_at'], 'admin_transfers_recipient_status_idx');
            $table->index(['initiated_by', 'status'], 'admin_transfers_initiator_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrator_transfers');
    }
};
