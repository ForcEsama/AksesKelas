<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('academic_years', 'is_active')) {
            throw new RuntimeException('academic_years.is_active already exists while its migration is pending.');
        }

        Schema::table('academic_years', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('is_current');
            $table->index(
                ['school_id', 'is_active', 'is_current'],
                'academic_years_school_active_current_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('academic_years', function (Blueprint $table): void {
            $table->dropIndex('academic_years_school_active_current_index');
            $table->dropColumn('is_active');
        });
    }
};
