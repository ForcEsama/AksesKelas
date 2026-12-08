<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_material_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'learning_material_id'], 'student_mat_progress_unique');
        });

        Schema::create('student_material_bookmarks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'learning_material_id'], 'student_mat_bookmark_unique');
        });

        Schema::create('student_notification_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('notification_key', 120);
            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['user_id', 'notification_key'], 'student_notif_read_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_notification_reads');
        Schema::dropIfExists('student_material_bookmarks');
        Schema::dropIfExists('student_material_progress');
    }
};
