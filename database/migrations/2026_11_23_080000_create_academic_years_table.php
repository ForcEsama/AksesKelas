<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The pilot school was identified from the existing local database by its
     * unique school code, not by an assumed numeric primary key.
     */
    private const PILOT_SCHOOL_CODE = 'AKS001';

    private const PILOT_CURRENT_YEAR = '2026/2027';

    public function up(): void
    {
        if (! Schema::hasTable('schools') || ! Schema::hasTable('classes') || ! Schema::hasTable('class_members')) {
            throw new \RuntimeException('Academic years migration requires existing schools, classes, and class_members tables.');
        }

        $mismatchedMembershipYears = DB::table('class_members as cm')
            ->join('classes as c', 'c.id', '=', 'cm.class_id')
            ->whereColumn('cm.academic_year', '!=', 'c.academic_year')
            ->count();

        if ($mismatchedMembershipYears > 0) {
            throw new \RuntimeException('Academic years migration stopped: class_members contain academic_year values that do not match their class. Review the records before retrying.');
        }

        $activeStudentSchoolMismatches = DB::table('class_members as cm')
            ->join('users as u', 'u.id', '=', 'cm.user_id')
            ->join('classes as c', 'c.id', '=', 'cm.class_id')
            ->where('cm.member_role', 'student')
            ->where('cm.is_active', true)
            ->where(function ($query): void {
                $query->whereNull('u.school_id')
                    ->orWhereColumn('u.school_id', '!=', 'c.school_id');
            })
            ->count();

        if ($activeStudentSchoolMismatches > 0) {
            throw new \RuntimeException('Academic years migration stopped: an active student membership does not match the student school. Review the records before retrying.');
        }

        $activeMembershipsWithLeaveDate = DB::table('class_members')
            ->where('is_active', true)
            ->whereNotNull('left_at')
            ->count();

        if ($activeMembershipsWithLeaveDate > 0) {
            throw new \RuntimeException('Academic years migration stopped: an active class membership has a left_at date. Review the records before retrying.');
        }

        $pilotSchool = DB::table('schools')
            ->where('code', self::PILOT_SCHOOL_CODE)
            ->first(['id']);

        if (DB::table('schools')->exists() && ! $pilotSchool) {
            throw new \RuntimeException('Academic years migration stopped: the pilot school code AKS001 was not found. No school ID was assumed.');
        }

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->string('name', 20);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'name'], 'academic_years_school_name_unique');
            $table->index(['school_id', 'is_current'], 'academic_years_school_current_index');

            if (DB::getDriverName() === 'mysql') {
                // MySQL has no partial unique indexes. Multiple NULL values are
                // allowed, so this generated key permits only one current year
                // per school while allowing any number of non-current years.
                $table->unsignedBigInteger('current_school_guard')
                    ->nullable()
                    ->storedAs('CASE WHEN is_current = 1 THEN school_id ELSE NULL END');
                $table->unique('current_school_guard', 'academic_years_one_current_per_school_unique');
            }
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX academic_years_one_current_per_school_unique ON academic_years (school_id) WHERE is_current = 1');
        }

        DB::transaction(function () use ($pilotSchool): void {
            $now = now();

            DB::table('classes')
                ->select('school_id', 'academic_year')
                ->distinct()
                ->orderBy('school_id')
                ->orderBy('academic_year')
                ->get()
                ->each(function (object $classYear) use ($now): void {
                    DB::table('academic_years')->insert([
                        'school_id' => $classYear->school_id,
                        'name' => $classYear->academic_year,
                        'start_date' => null,
                        'end_date' => null,
                        'is_current' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                });

            if ($pilotSchool) {
                $pilotYear = DB::table('academic_years')
                    ->where('school_id', $pilotSchool->id)
                    ->where('name', self::PILOT_CURRENT_YEAR)
                    ->first(['id']);

                if (! $pilotYear) {
                    $pilotYearId = DB::table('academic_years')->insertGetId([
                        'school_id' => $pilotSchool->id,
                        'name' => self::PILOT_CURRENT_YEAR,
                        'start_date' => null,
                        'end_date' => null,
                        'is_current' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $pilotYearId = $pilotYear->id;
                }

                DB::table('academic_years')
                    ->where('school_id', $pilotSchool->id)
                    ->update(['is_current' => false, 'updated_at' => $now]);

                DB::table('academic_years')
                    ->where('id', $pilotYearId)
                    ->update(['is_current' => true, 'updated_at' => $now]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
