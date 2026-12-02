<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mismatchedMembershipYears = DB::table('class_members as cm')
            ->join('classes as c', 'c.id', '=', 'cm.class_id')
            ->whereColumn('cm.academic_year', '!=', 'c.academic_year')
            ->count();

        if ($mismatchedMembershipYears > 0) {
            throw new \RuntimeException('Academic year linking stopped: class_members contain years that differ from their class. Review these records before retrying.');
        }

        if (! Schema::hasColumn('classes', 'academic_year_id')) {
            Schema::table('classes', function (Blueprint $table): void {
                $table->unsignedBigInteger('academic_year_id')->nullable()->after('academic_year');
            });
        }

        if (! Schema::hasColumn('class_members', 'academic_year_id')) {
            Schema::table('class_members', function (Blueprint $table): void {
                $table->unsignedBigInteger('academic_year_id')->nullable()->after('academic_year');
            });
        }

        $academicYears = DB::table('academic_years')->get(['id', 'school_id', 'name'])
            ->keyBy(fn (object $year): string => $year->school_id.'|'.$year->name);

        DB::transaction(function () use ($academicYears): void {
            DB::table('classes')->orderBy('id')->chunkById(500, function ($classes) use ($academicYears): void {
                foreach ($classes as $class) {
                    $year = $academicYears->get($class->school_id.'|'.$class->academic_year);

                    if (! $year) {
                        throw new \RuntimeException('Academic year linking stopped: a class has no matching school academic year.');
                    }

                    DB::table('classes')->where('id', $class->id)->update([
                        'academic_year_id' => $year->id,
                    ]);
                }
            });

            $classYears = DB::table('classes')->get(['id', 'academic_year', 'academic_year_id'])->keyBy('id');

            DB::table('class_members')->orderBy('id')->chunkById(500, function ($members) use ($classYears): void {
                foreach ($members as $member) {
                    $class = $classYears->get($member->class_id);

                    if (! $class || $member->academic_year !== $class->academic_year || ! $class->academic_year_id) {
                        throw new \RuntimeException('Academic year linking stopped: a membership does not match its class. Review the records before retrying.');
                    }

                    DB::table('class_members')->where('id', $member->id)->update([
                        'academic_year_id' => $class->academic_year_id,
                    ]);
                }
            });

            if (
                DB::table('classes')->whereNull('academic_year_id')->exists()
                || DB::table('class_members')->whereNull('academic_year_id')->exists()
            ) {
                throw new \RuntimeException('Academic year linking stopped because at least one class or membership could not be linked.');
            }
        });

        Schema::table('classes', function (Blueprint $table): void {
            $table->unsignedBigInteger('academic_year_id')->nullable(false)->change();
            $table->unique(['id', 'academic_year_id'], 'classes_id_academic_year_unique');
            $table->foreign('academic_year_id', 'classes_academic_year_id_foreign')
                ->references('id')->on('academic_years')->restrictOnDelete();
        });

        Schema::table('class_members', function (Blueprint $table): void {
            $table->unsignedBigInteger('academic_year_id')->nullable(false)->change();
            $table->dropForeign(['class_id']);
            $table->foreign(['class_id', 'academic_year_id'], 'class_members_class_year_foreign')
                ->references(['id', 'academic_year_id'])
                ->on('classes')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('class_members', function (Blueprint $table): void {
            $table->dropForeign('class_members_class_year_foreign');
            $table->foreign('class_id')->references('id')->on('classes')->cascadeOnDelete();
            $table->dropColumn('academic_year_id');
        });

        Schema::table('classes', function (Blueprint $table): void {
            $table->dropForeign('classes_academic_year_id_foreign');
            $table->dropUnique('classes_id_academic_year_unique');
            $table->dropColumn('academic_year_id');
        });
    }
};
