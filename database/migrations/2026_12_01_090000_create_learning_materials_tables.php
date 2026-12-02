<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_subjects', function (Blueprint $table): void {
            $table->unique(['id', 'school_id'], 'class_subjects_id_school_unique');
        });

        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('content_type', 20);
            $table->longText('body')->nullable();
            $table->text('external_url')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['id', 'school_id'], 'learning_materials_id_school_unique');
            $table->index(['class_subject_id', 'status', 'published_at'], 'learning_materials_class_status_published_index');
            $table->index(['school_id', 'created_by', 'status'], 'learning_materials_school_author_status_index');

            $table->foreign(['class_subject_id', 'school_id'], 'learning_materials_class_subject_school_foreign')
                ->references(['id', 'school_id'])
                ->on('class_subjects')
                ->restrictOnDelete();
            $table->foreign(['created_by', 'school_id'], 'learning_materials_creator_school_foreign')
                ->references(['id', 'school_id'])
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::create('learning_material_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('learning_material_id');
            $table->string('disk', 50);
            $table->string('file_path', 512);
            $table->string('original_name', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['disk', 'file_path'], 'learning_material_attachments_disk_path_unique');
            $table->index(['learning_material_id', 'deleted_at'], 'learning_material_attachments_material_deleted_index');
            $table->foreign('learning_material_id', 'learning_material_attachments_material_foreign')
                ->references('id')
                ->on('learning_materials')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_material_attachments');
        Schema::dropIfExists('learning_materials');

        Schema::table('class_subjects', function (Blueprint $table): void {
            $table->dropUnique('class_subjects_id_school_unique');
        });
    }
};
