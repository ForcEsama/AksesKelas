<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('semesters')) {
            Schema::create('semesters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('term_number'); // 1 = Ganjil, 2 = Genap
                $table->string('name', 120);
                $table->date('start_date');
                $table->date('end_date');
                $table->date('midterm_start_date')->nullable();
                $table->date('midterm_end_date')->nullable();
                $table->date('final_exam_start_date')->nullable();
                $table->date('final_exam_end_date')->nullable();
                $table->string('status', 32)->default('active'); // planned, active, completed
                $table->boolean('is_active')->default(false);
                $table->timestamps();

                $table->unique(['academic_year_id', 'term_number']);
                $table->index(['school_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('curriculum_outcomes')) {
            Schema::create('curriculum_outcomes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->string('fase', 16)->default('D');
                $table->string('grade_level', 16); // VII, VIII, IX
                $table->string('cp_code', 40);
                $table->text('cp_description');
                $table->string('tp_code', 40);
                $table->text('tp_description');
                $table->unsignedSmallInteger('atp_order')->default(1);
                $table->unsignedTinyInteger('semester_term')->nullable(); // 1 or 2
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['school_id', 'subject_id', 'grade_level']);
            });
        }

        if (! Schema::hasTable('learning_weeks')) {
            Schema::create('learning_weeks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
                $table->foreignId('class_subject_id')->constrained('class_subjects')->cascadeOnDelete();
                $table->foreignId('curriculum_outcome_id')->nullable()->constrained('curriculum_outcomes')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('week_number');
                $table->string('title', 180);
                $table->text('summary')->nullable();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('week_type', 32)->default('regular'); // regular, uts_pts, uas_pas, project, remedial_enrichment
                $table->json('learning_objectives')->nullable();
                $table->json('activities')->nullable();
                $table->string('status', 24)->default('published'); // draft, published, archived
                $table->timestamps();

                $table->unique(['semester_id', 'class_subject_id', 'week_number'], 'learning_weeks_sem_cs_week_unique');
                $table->index(['school_id', 'semester_id', 'start_date']);
            });
        }

        if (! Schema::hasColumn('learning_materials', 'learning_week_id')) {
            Schema::table('learning_materials', function (Blueprint $table) {
                $table->foreignId('learning_week_id')
                    ->nullable()
                    ->after('class_subject_id')
                    ->constrained('learning_weeks')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('evaluations', 'semester_id')) {
            Schema::table('evaluations', function (Blueprint $table) {
                $table->foreignId('semester_id')
                    ->nullable()
                    ->after('class_subject_id')
                    ->constrained('semesters')
                    ->nullOnDelete();
                $table->foreignId('learning_week_id')
                    ->nullable()
                    ->after('semester_id')
                    ->constrained('learning_weeks')
                    ->nullOnDelete();
                $table->string('assessment_category', 32)
                    ->default('quiz')
                    ->after('status'); // quiz, homework, uts_pts, uas_pas, final_project, remedial, enrichment
            });
        }

        if (! Schema::hasTable('learning_assignments')) {
            Schema::create('learning_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
                $table->foreignId('class_subject_id')->constrained('class_subjects')->cascadeOnDelete();
                $table->foreignId('learning_week_id')->nullable()->constrained('learning_weeks')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 180);
                $table->text('instructions')->nullable();
                $table->string('assignment_type', 32)->default('homework'); // homework, final_project, remedial, enrichment
                $table->unsignedSmallInteger('max_score')->default(100);
                $table->json('rubric')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->boolean('allow_late_submission')->default(true);
                $table->string('status', 24)->default('published'); // draft, published, archived
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index(['school_id', 'semester_id', 'class_subject_id'], 'la_school_sem_cs_idx');
                $table->index(['learning_week_id', 'due_at'], 'la_week_due_idx');
            });
        } else {
            Schema::table('learning_assignments', function (Blueprint $table) {
                $table->index(['school_id', 'semester_id', 'class_subject_id'], 'la_school_sem_cs_idx');
                $table->index(['learning_week_id', 'due_at'], 'la_week_due_idx');
            });
        }

        if (! Schema::hasTable('assignment_submissions')) {
            Schema::create('assignment_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('learning_assignment_id')->constrained('learning_assignments')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->text('submission_text')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('attachment_name')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->boolean('is_late')->default(false);
                $table->string('status', 24)->default('submitted'); // submitted, graded, returned
                $table->decimal('score', 6, 2)->nullable();
                $table->json('rubric_scores')->nullable();
                $table->text('teacher_feedback')->nullable();
                $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('graded_at')->nullable();
                $table->timestamps();

                $table->unique(['learning_assignment_id', 'student_id'], 'assignment_submissions_unique');
                $table->index(['school_id', 'student_id', 'status'], 'as_school_student_status_idx');
            });
        }

        if (! Schema::hasTable('student_objective_completions')) {
            Schema::create('student_objective_completions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('learning_week_id')->constrained('learning_weeks')->cascadeOnDelete();
                $table->unsignedSmallInteger('objective_index');
                $table->timestamp('completed_at');
                $table->timestamps();

                $table->unique(['student_id', 'learning_week_id', 'objective_index'], 'student_obj_completion_unique');
            });
        }

        if (! Schema::hasTable('student_semester_completions')) {
            Schema::create('student_semester_completions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedSmallInteger('weeks_completed')->default(0);
                $table->unsignedSmallInteger('weeks_total')->default(0);
                $table->unsignedSmallInteger('materials_completed')->default(0);
                $table->unsignedSmallInteger('materials_total')->default(0);
                $table->unsignedSmallInteger('assignments_completed')->default(0);
                $table->unsignedSmallInteger('assignments_total')->default(0);
                $table->unsignedSmallInteger('evaluations_completed')->default(0);
                $table->unsignedSmallInteger('evaluations_total')->default(0);
                $table->decimal('average_score', 6, 2)->nullable();
                $table->string('completion_status', 32)->default('in_progress'); // in_progress, completed, needs_remedial
                $table->text('teacher_summary')->nullable();
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('finalized_at')->nullable();
                $table->timestamps();

                $table->unique(['semester_id', 'student_id'], 'student_semester_completion_unique');
                $table->index(['school_id', 'semester_id', 'class_id'], 'ssc_school_sem_class_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_semester_completions');
        Schema::dropIfExists('student_objective_completions');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('learning_assignments');

        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('learning_week_id');
            $table->dropConstrainedForeignId('semester_id');
            $table->dropColumn('assessment_category');
        });

        Schema::table('learning_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('learning_week_id');
        });

        Schema::dropIfExists('learning_weeks');
        Schema::dropIfExists('curriculum_outcomes');
        Schema::dropIfExists('semesters');
    }
};
