<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learning_material_revisions')) {
            Schema::create('learning_material_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('learning_material_id')->constrained()->restrictOnDelete();
                $table->unsignedInteger('revision')->default(1);
                $table->longText('source_body');
                $table->char('source_hash', 64);
                $table->longText('simplified_body')->nullable();
                $table->string('review_status', 24)->default('draft');
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['learning_material_id', 'revision']);
                $table->index(['learning_material_id', 'review_status'], 'lmr_material_review_idx');
            });
        } else {
            $requiredColumns = [
                'id', 'learning_material_id', 'revision', 'source_body', 'source_hash',
                'simplified_body', 'review_status', 'generated_by', 'approved_by',
                'approved_at', 'created_at', 'updated_at',
            ];
            if (! Schema::hasColumns('learning_material_revisions', $requiredColumns)) {
                throw new RuntimeException('Existing learning_material_revisions table does not match the expected additive schema.');
            }
        }

        if (! Schema::hasIndex('learning_material_revisions', 'lmr_material_review_idx')) {
            Schema::table('learning_material_revisions', function (Blueprint $table): void {
                $table->index(['learning_material_id', 'review_status'], 'lmr_material_review_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_material_revisions');
    }
};
