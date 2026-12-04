<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LearningMaterialMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSafeTestDatabase();
        Schema::disableForeignKeyConstraints();
        foreach (['learning_material_attachments', 'learning_materials', 'class_subjects', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unique(['id', 'school_id'], 'users_id_school_unique');
        });
        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
        });
    }

    protected function tearDown(): void
    {
        $this->assertSafeTestDatabase();
        Schema::disableForeignKeyConstraints();
        foreach (['learning_material_attachments', 'learning_materials', 'class_subjects', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
        parent::tearDown();
    }

    private function assertSafeTestDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || filled(config('database.connections.sqlite.url'))
        ) {
            throw new \RuntimeException('Refusing migration test table changes unless the default database is SQLite in-memory.');
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new \RuntimeException('Refusing migration test table changes because the active connection is not SQLite.');
        }

        $mainDatabase = collect($connection->select('PRAGMA database_list'))
            ->firstWhere('name', 'main');

        if (! $mainDatabase || $mainDatabase->file !== '') {
            throw new \RuntimeException('Refusing migration test table changes because SQLite is not using an in-memory database.');
        }
    }

    public function test_migration_creates_material_tables_composite_keys_and_reverses_cleanly(): void
    {
        $migration = require database_path('migrations/2026_12_01_090000_create_learning_materials_tables.php');
        $migration->up();

        $this->assertTrue(Schema::hasTable('learning_materials'));
        $this->assertTrue(Schema::hasTable('learning_material_attachments'));
        $this->assertTrue(Schema::hasColumn('learning_materials', 'deleted_at'));
        $this->assertContains(
            'class_subjects_id_school_unique',
            array_column(DB::select('PRAGMA index_list(class_subjects)'), 'name'),
        );
        $materialForeignKeys = DB::select('PRAGMA foreign_key_list(learning_materials)');
        $this->assertCount(4, $materialForeignKeys);
        $attachmentForeignKeys = DB::select('PRAGMA foreign_key_list(learning_material_attachments)');
        $this->assertCount(1, $attachmentForeignKeys);

        $migration->down();

        $this->assertFalse(Schema::hasTable('learning_material_attachments'));
        $this->assertFalse(Schema::hasTable('learning_materials'));
        $this->assertNotContains(
            'class_subjects_id_school_unique',
            array_column(DB::select('PRAGMA index_list(class_subjects)'), 'name'),
        );
    }
}
