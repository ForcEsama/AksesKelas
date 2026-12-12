<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_emergency_notifications')) {
            throw new RuntimeException('Emergency notification base schema must be deployed first.');
        }

        Schema::table('admin_emergency_notifications', function (Blueprint $table): void {
            $table->foreignId('school_id')->nullable()->after('id')->constrained('schools', 'id', 'admin_emergency_notifications_school_fk')->restrictOnDelete();
            $table->json('recipient_ids')->nullable()->after('recipient_id');
        });

        Schema::create('admin_emergency_notification_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_id')->constrained('admin_emergency_notifications', 'id', 'admin_emergency_notification_recipients_notification_fk')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users', 'id', 'admin_emergency_notification_recipients_user_fk')->restrictOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['notification_id', 'user_id'], 'admin_enr_notification_user_uq');
            $table->index(['user_id', 'read_at'], 'admin_enr_user_read_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_emergency_notification_recipients');

        if (Schema::hasTable('admin_emergency_notifications')) {
            Schema::table('admin_emergency_notifications', function (Blueprint $table): void {
                $table->dropForeign('admin_emergency_notifications_school_fk');
                $table->dropColumn('school_id');
                $table->dropColumn('recipient_ids');
            });
        }
    }
};
