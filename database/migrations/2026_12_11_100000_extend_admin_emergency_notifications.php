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
            $table->foreignId('school_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->json('recipient_ids')->nullable()->after('recipient_id');
        });

        Schema::create('admin_emergency_notification_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_id')->constrained('admin_emergency_notifications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['notification_id', 'user_id'], 'admin_emergency_notification_recipient_unique');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_emergency_notification_recipients');

        if (Schema::hasTable('admin_emergency_notifications')) {
            Schema::table('admin_emergency_notifications', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('school_id');
                $table->dropColumn('recipient_ids');
            });
        }
    }
};
