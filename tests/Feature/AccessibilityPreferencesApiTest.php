<?php

namespace Tests\Feature;

use App\Models\AccessibilityPreference;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccessibilityPreferencesApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('', config('database.connections.sqlite.url'));

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique('user_id');
        });

        $migration = require database_path('migrations/2026_12_05_090000_create_accessibility_preferences_table.php');
        $migration->up();

        foreach (['student', 'teacher', 'admin'] as $slug) {
            DB::table('roles')->insert([
                'name' => ucfirst($slug),
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    protected function tearDown(): void
    {
        foreach (['accessibility_preferences', 'user_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_get_returns_defaults_without_creating_a_preference_record(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/accessibility-preferences')
            ->assertOk()
            ->assertJsonPath('data', AccessibilityPreference::DEFAULTS);

        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_database_defaults_match_effective_api_defaults(): void
    {
        $student = $this->makeUser('student');
        $preference = AccessibilityPreference::query()->create(['user_id' => $student->id])->fresh();

        $this->assertSame(AccessibilityPreference::DEFAULTS, $preference->effectiveValues());
        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/accessibility-preferences')
            ->assertOk()
            ->assertJsonPath('data', AccessibilityPreference::DEFAULTS);
    }

    public function test_patch_creates_once_preserves_omitted_fields_and_returns_numeric_audio_speed(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'sanctum')
            ->patchJson('/api/student/accessibility-preferences', [
                'font_size' => 'large',
                'audio_playback_speed' => 1.25,
            ])
            ->assertOk()
            ->assertJsonPath('data.font_size', 'large')
            ->assertJsonPath('data.font_family', 'poppins')
            ->assertJsonPath('data.audio_playback_speed', 1.25);

        $this->patchJson('/api/student/accessibility-preferences', ['contrast_mode' => 'high'])
            ->assertOk()
            ->assertJsonPath('data.font_size', 'large')
            ->assertJsonPath('data.contrast_mode', 'high');

        $this->assertDatabaseCount('accessibility_preferences', 1);
    }

    public function test_all_approved_audio_speeds_are_accepted(): void
    {
        $this->actingAs($this->makeUser('student'), 'sanctum');

        foreach (AccessibilityPreference::ALLOWED_VALUES['audio_playback_speed'] as $speed) {
            $this->patchJson('/api/student/accessibility-preferences', ['audio_playback_speed' => $speed])
                ->assertOk()
                ->assertJsonPath('data.audio_playback_speed', (float) $speed);
        }
    }

    public function test_all_approved_string_values_are_accepted(): void
    {
        $this->actingAs($this->makeUser('student'), 'sanctum');

        foreach (array_diff_key(AccessibilityPreference::ALLOWED_VALUES, ['audio_playback_speed' => true]) as $field => $values) {
            foreach ($values as $value) {
                $this->patchJson('/api/student/accessibility-preferences', [$field => $value])
                    ->assertOk()
                    ->assertJsonPath('data.'.$field, $value);
            }
        }
    }

    public function test_reset_creates_or_restores_defaults_and_is_idempotent(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student, 'sanctum');

        $this->postJson('/api/student/accessibility-preferences/reset')
            ->assertOk()
            ->assertJsonPath('data', AccessibilityPreference::DEFAULTS);
        $this->patchJson('/api/student/accessibility-preferences', ['font_size' => 'larger']);
        $this->postJson('/api/student/accessibility-preferences/reset')
            ->assertOk()
            ->assertJsonPath('data', AccessibilityPreference::DEFAULTS);
        $this->postJson('/api/student/accessibility-preferences/reset')
            ->assertOk()
            ->assertJsonPath('data', AccessibilityPreference::DEFAULTS);

        $this->assertDatabaseCount('accessibility_preferences', 1);
    }

    public function test_invalid_values_are_rejected_without_partial_writes(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student, 'sanctum');

        $invalid = [
            'font_size' => 'huge',
            'font_family' => 'remote-font',
            'contrast_mode' => 'extreme',
            'line_spacing' => 'tight',
            'paragraph_spacing' => 'custom',
            'preferred_material_format' => 'html',
            'audio_playback_speed' => 1.1,
        ];

        foreach ($invalid as $field => $value) {
            $this->patchJson('/api/student/accessibility-preferences', [$field => $value])
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_empty_unknown_null_array_and_arbitrary_fields_are_rejected(): void
    {
        $this->actingAs($this->makeUser('student'), 'sanctum');

        $this->patchJson('/api/student/accessibility-preferences', [])->assertUnprocessable();
        $this->patchJson('/api/student/accessibility-preferences', ['user_id' => 99])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->patchJson('/api/student/accessibility-preferences', ['font_size' => null])->assertUnprocessable()->assertJsonValidationErrors('font_size');
        $this->patchJson('/api/student/accessibility-preferences', ['font_size' => ['large']])->assertUnprocessable()->assertJsonValidationErrors('font_size');
        $this->patchJson('/api/student/accessibility-preferences', ['font_family' => 'https://fonts.example/font'])->assertUnprocessable();

        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_preferences_are_limited_to_active_students(): void
    {
        $student = $this->makeUser('student');
        $teacher = $this->makeUser('teacher');
        $admin = $this->makeUser('admin');
        $inactive = $this->makeUser('student', false);

        foreach ([$teacher, $admin, $inactive] as $user) {
            $this->actingAs($user, 'sanctum')
                ->getJson('/api/student/accessibility-preferences')
                ->assertForbidden();
            $this->patchJson('/api/student/accessibility-preferences', ['font_size' => 'large'])->assertForbidden();
            $this->postJson('/api/student/accessibility-preferences/reset')->assertForbidden();
        }

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/accessibility-preferences')
            ->assertOk();
    }

    public function test_unauthenticated_requests_are_rejected_for_all_endpoints(): void
    {
        $this->getJson('/api/student/accessibility-preferences')->assertUnauthorized();
        $this->patchJson('/api/student/accessibility-preferences', ['font_size' => 'large'])->assertUnauthorized();
        $this->postJson('/api/student/accessibility-preferences/reset')->assertUnauthorized();
    }

    public function test_authenticated_student_cannot_read_or_change_another_students_preferences(): void
    {
        $studentA = $this->makeUser('student');
        $studentB = $this->makeUser('student');
        AccessibilityPreference::query()->create(['user_id' => $studentB->id, 'font_size' => 'larger']);

        $this->actingAs($studentA, 'sanctum')
            ->getJson('/api/student/accessibility-preferences?user_id='.$studentB->id)
            ->assertOk()
            ->assertJsonPath('data.font_size', 'default');
        $this->patchJson('/api/student/accessibility-preferences', [
            'font_size' => 'large',
            'user_id' => $studentB->id,
        ])->assertUnprocessable();
        $this->postJson('/api/student/accessibility-preferences/reset', ['user_id' => $studentB->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('preferences');
        $this->postJson('/api/student/accessibility-preferences/reset')->assertOk();

        $this->assertSame('larger', $studentB->accessibilityPreference()->value('font_size'));
        $this->assertSame('default', $studentA->accessibilityPreference()->value('font_size'));
    }

    public function test_user_profile_contract_is_unchanged_and_preference_relationship_is_one_to_one(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.id', $student->id)
            ->assertJsonPath('user.role', 'student')
            ->assertJsonMissingPath('user.accessibility_preferences');

        AccessibilityPreference::query()->create(['user_id' => $student->id]);
        $this->expectException(QueryException::class);
        AccessibilityPreference::query()->create(['user_id' => $student->id]);
    }

    public function test_migration_foreign_key_restricts_user_deletion(): void
    {
        $foreignKeys = DB::select("PRAGMA foreign_key_list('accessibility_preferences')");

        $this->assertCount(1, $foreignKeys);
        $this->assertSame('users', $foreignKeys[0]->table);
        $this->assertSame('RESTRICT', strtoupper($foreignKeys[0]->on_delete));
    }

    private function makeUser(string $role, bool $active = true): User
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Test User',
            'email' => uniqid('student-', true).'@example.test',
            'password' => 'test-hash',
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('roles')->where('slug', $role)->value('id');
        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }
}
