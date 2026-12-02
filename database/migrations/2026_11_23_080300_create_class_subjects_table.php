<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table): void {
            $table->unique(['id', 'school_id'], 'classes_id_school_unique');
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            // Duplicated for composite foreign keys, which enforce that the
            // subject and class belong to the same school at database level.
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();

            $table->unique(['class_id', 'subject_id'], 'class_subjects_class_subject_unique');
            $table->index(['class_id', 'is_active', 'sort_order'], 'class_subjects_class_active_order_index');
            $table->index(['subject_id', 'school_id'], 'class_subjects_subject_school_index');

            $table->foreign(['class_id', 'school_id'], 'class_subjects_class_school_foreign')
                ->references(['id', 'school_id'])
                ->on('classes')
                ->restrictOnDelete();
            $table->foreign(['subject_id', 'school_id'], 'class_subjects_subject_school_foreign')
                ->references(['id', 'school_id'])
                ->on('subjects')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subjects');

        Schema::table('classes', function (Blueprint $table): void {
            $table->dropUnique('classes_id_school_unique');
        });
    }
};
