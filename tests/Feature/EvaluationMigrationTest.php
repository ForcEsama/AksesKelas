<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EvaluationMigrationTest extends TestCase
{
    public function test_evaluation_schema_migrates_on_isolated_sqlite_memory_database(): void
    {
        $connection = DB::connection();
        $this->assertSame('sqlite', $connection->getDriverName(), 'This migration test must never use a persistent database.');
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unique(['id', 'school_id']);
        });
        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unique(['id', 'school_id']);
        });

        $migration = require database_path('migrations/2026_12_06_090000_create_evaluation_tables.php');
        $migration->up();

        foreach ([
            'evaluations', 'evaluation_questions', 'evaluation_question_options',
            'evaluation_question_attachments', 'evaluation_attempts', 'evaluation_answers',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->assertTrue(Schema::hasColumns('evaluations', ['opens_at', 'closes_at', 'published_at', 'archived_at']));
        $this->assertTrue(Schema::hasColumns('evaluation_attempts', ['evaluation_id', 'student_id', 'submitted_at', 'results_published_at']));
        $this->assertSame('sqlite', $connection->getDriverName());
    }
}
