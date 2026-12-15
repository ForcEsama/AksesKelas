<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_subject_id')->constrained('class_subjects')->cascadeOnDelete();
            $table->foreignId('curriculum_outcome_id')->nullable()->constrained('curriculum_outcomes')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('unit_number');
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('status', 24)->default('published');
            $table->timestamps();

            $table->unique(['semester_id', 'class_subject_id', 'unit_number'], 'learning_units_sem_cs_num_unique');
            $table->index(['school_id', 'semester_id']);
        });

        Schema::table('learning_weeks', function (Blueprint $table) {
            $table->foreignId('learning_unit_id')
                ->nullable()
                ->after('class_subject_id')
                ->constrained('learning_units')
                ->nullOnDelete();
        });

        Schema::create('question_bank_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_outcome_id')->nullable()->constrained('curriculum_outcomes')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('grade_level', 16); // VII, VIII, IX
            $table->unsignedTinyInteger('semester_term')->default(1); // 1 or 2
            $table->string('topic', 160);
            $table->string('learning_objective', 300)->nullable();
            $table->string('type', 32)->default('multiple_choice'); // multiple_choice, true_false, short_answer
            $table->string('difficulty', 24)->default('medium'); // easy, medium, hard
            $table->text('prompt');
            $table->json('options')->nullable(); // [{label: string, is_correct: bool}]
            $table->string('answer_key', 500)->nullable();
            $table->text('explanation')->nullable();
            $table->decimal('points', 6, 2)->default(10);
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'subject_id', 'grade_level', 'semester_term'], 'qb_school_subj_grade_sem_idx');
            $table->index(['school_id', 'difficulty', 'type']);
        });

        Schema::table('evaluation_questions', function (Blueprint $table) {
            $table->foreignId('question_bank_item_id')
                ->nullable()
                ->after('evaluation_id')
                ->constrained('question_bank_items')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('question_bank_item_id');
        });

        Schema::dropIfExists('question_bank_items');

        Schema::table('learning_weeks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('learning_unit_id');
        });

        Schema::dropIfExists('learning_units');
    }
};
