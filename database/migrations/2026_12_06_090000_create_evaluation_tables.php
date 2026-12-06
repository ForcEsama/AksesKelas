<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title', 180)->nullable();
            $table->text('instructions')->nullable();
            $table->string('status', 20)->default('draft');
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('closes_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['id', 'school_id'], 'evaluations_id_school_unique');
            $table->unique(['id', 'class_subject_id', 'school_id'], 'evaluations_scope_unique');
            $table->index(['class_subject_id', 'status', 'opens_at', 'closes_at'], 'evaluations_mapping_status_schedule_index');
            $table->index(['school_id', 'created_by', 'status'], 'evaluations_creator_status_index');

            $table->foreign(['class_subject_id', 'school_id'], 'evaluations_mapping_school_foreign')
                ->references(['id', 'school_id'])
                ->on('class_subjects')
                ->restrictOnDelete();
            $table->foreign(['created_by', 'school_id'], 'evaluations_creator_school_foreign')
                ->references(['id', 'school_id'])
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::create('evaluation_questions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedInteger('position')->nullable();
            $table->string('type', 30);
            $table->longText('prompt')->nullable();
            $table->decimal('max_points', 8, 2)->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['evaluation_id', 'position'], 'evaluation_questions_position_unique');
            $table->unique(['id', 'evaluation_id', 'school_id'], 'evaluation_questions_scope_unique');
            $table->index(['evaluation_id', 'is_active', 'position'], 'evaluation_questions_order_index');
            $table->foreign(['evaluation_id', 'school_id'], 'evaluation_questions_evaluation_school_foreign')
                ->references(['id', 'school_id'])
                ->on('evaluations')
                ->restrictOnDelete();
        });

        Schema::create('evaluation_question_options', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedInteger('position');
            $table->text('label');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->unique(['question_id', 'position'], 'evaluation_options_position_unique');
            $table->unique(['id', 'question_id'], 'evaluation_options_id_question_unique');
            $table->index(['question_id', 'position'], 'evaluation_options_question_order_index');
            $table->foreign(['question_id', 'evaluation_id', 'school_id'], 'evaluation_options_question_scope_foreign')
                ->references(['id', 'evaluation_id', 'school_id'])
                ->on('evaluation_questions')
                ->restrictOnDelete();
        });

        Schema::create('evaluation_question_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->string('disk', 50);
            $table->string('file_path', 512);
            $table->string('original_name', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size');
            $table->string('alt_text', 500);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['disk', 'file_path'], 'evaluation_attachments_disk_path_unique');
            $table->index(['question_id', 'deleted_at'], 'evaluation_attachments_question_deleted_index');
            $table->foreign(['question_id', 'evaluation_id', 'school_id'], 'evaluation_attachments_question_scope_foreign')
                ->references(['id', 'evaluation_id', 'school_id'])
                ->on('evaluation_questions')
                ->restrictOnDelete();
        });

        Schema::create('evaluation_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('student_id');
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('results_published_at')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'student_id'], 'evaluation_attempt_student_unique');
            $table->unique(['id', 'evaluation_id', 'school_id'], 'evaluation_attempt_scope_unique');
            $table->index(['student_id', 'status'], 'evaluation_attempt_student_status_index');
            $table->index(['evaluation_id', 'status'], 'evaluation_attempt_evaluation_status_index');
            $table->foreign(['evaluation_id', 'school_id'], 'evaluation_attempt_evaluation_school_foreign')
                ->references(['id', 'school_id'])
                ->on('evaluations')
                ->restrictOnDelete();
            $table->foreign(['student_id', 'school_id'], 'evaluation_attempt_student_school_foreign')
                ->references(['id', 'school_id'])
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::create('evaluation_answers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('attempt_id');
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('selected_option_id')->nullable();
            $table->longText('answer_text')->nullable();
            $table->decimal('points_awarded', 8, 2)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->unsignedBigInteger('graded_by')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id'], 'evaluation_answers_attempt_question_unique');
            $table->index(['evaluation_id', 'question_id'], 'evaluation_answers_question_index');
            $table->foreign(['attempt_id', 'evaluation_id', 'school_id'], 'evaluation_answers_attempt_scope_foreign')
                ->references(['id', 'evaluation_id', 'school_id'])
                ->on('evaluation_attempts')
                ->restrictOnDelete();
            $table->foreign(['question_id', 'evaluation_id', 'school_id'], 'evaluation_answers_question_scope_foreign')
                ->references(['id', 'evaluation_id', 'school_id'])
                ->on('evaluation_questions')
                ->restrictOnDelete();
            $table->foreign(['selected_option_id', 'question_id'], 'evaluation_answers_option_question_foreign')
                ->references(['id', 'question_id'])
                ->on('evaluation_question_options')
                ->restrictOnDelete();
            $table->foreign(['graded_by', 'school_id'], 'evaluation_answers_grader_school_foreign')
                ->references(['id', 'school_id'])
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_answers');
        Schema::dropIfExists('evaluation_attempts');
        Schema::dropIfExists('evaluation_question_attachments');
        Schema::dropIfExists('evaluation_question_options');
        Schema::dropIfExists('evaluation_questions');
        Schema::dropIfExists('evaluations');

    }
};
