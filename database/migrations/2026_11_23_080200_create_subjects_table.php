<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'code'], 'subjects_school_code_unique');
            $table->unique(['id', 'school_id'], 'subjects_id_school_unique');
            $table->index(['school_id', 'is_active'], 'subjects_school_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
