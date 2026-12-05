<?php

namespace Tests\Feature;

use App\Models\AccessibilityPreference;
use App\Models\User;
use App\Services\StudentDashboardData;
use App\Services\StudentMyClassData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentGlobalAccessibilityPreferencesTest extends TestCase
{
    private const STUDENT_PAGE_PATHS = [
        '/dashboard',
        '/kelas-saya',
        '/materi',
        '/materi/123',
        '/siswa/pengaturan-aksesibilitas',
    ];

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
            $table->rememberToken();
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

        foreach (['admin', 'teacher', 'student'] as $slug) {
            DB::table('roles')->insert([
                'name' => ucfirst($slug),
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->withoutVite();
        $this->mockDashboardData();
    }

    protected function tearDown(): void
    {
        foreach (['accessibility_preferences', 'user_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_defaults_are_applied_to_every_student_page_without_creating_a_record(): void
    {
        $student = $this->makeUser('student');

        foreach (self::STUDENT_PAGE_PATHS as $path) {
            $this->actingAs($student, 'web')
                ->get($path)
                ->assertOk()
                ->assertSee('data-ak-student-accessibility', false)
                ->assertSee('data-ak-font-size="default"', false)
                ->assertSee('data-ak-font-family="poppins"', false)
                ->assertSee('data-ak-contrast-mode="standard"', false)
                ->assertSee('data-ak-line-spacing="normal"', false)
                ->assertSee('data-ak-paragraph-spacing="normal"', false);
        }

        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_saved_visual_and_future_preferences_are_applied_to_all_student_pages(): void
    {
        $student = $this->makeUser('student');
        AccessibilityPreference::query()->create([
            'user_id' => $student->id,
            'font_size' => 'larger',
            'font_family' => 'system',
            'contrast_mode' => 'high',
            'line_spacing' => 'wide',
            'paragraph_spacing' => 'relaxed',
            'preferred_material_format' => 'text',
            'audio_playback_speed' => 1.25,
        ]);

        foreach (self::STUDENT_PAGE_PATHS as $path) {
            $this->actingAs($student, 'web')
                ->get($path)
                ->assertOk()
                ->assertSee('data-ak-font-size="larger"', false)
                ->assertSee('data-ak-font-family="system"', false)
                ->assertSee('data-ak-contrast-mode="high"', false)
                ->assertSee('data-ak-line-spacing="wide"', false)
                ->assertSee('data-ak-paragraph-spacing="relaxed"', false);
        }

        $this->assertSame('text', $student->accessibilityPreference()->value('preferred_material_format'));
        $this->assertSame(1.25, (float) $student->accessibilityPreference()->value('audio_playback_speed'));
    }

    public function test_preference_resolution_isolated_between_student_accounts(): void
    {
        $firstStudent = $this->makeUser('student');
        $secondStudent = $this->makeUser('student');
        AccessibilityPreference::query()->create(['user_id' => $firstStudent->id, 'font_size' => 'larger']);

        $this->actingAs($firstStudent, 'web')
            ->get('/materi')
            ->assertOk()
            ->assertSee('data-ak-font-size="larger"', false);

        $this->actingAs($secondStudent, 'web')
            ->get('/materi')
            ->assertOk()
            ->assertSee('data-ak-font-size="default"', false)
            ->assertSee('data-ak-contrast-mode="standard"', false);
    }

    public function test_save_and_reset_change_global_preferences_only_after_server_confirmation(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'web')
            ->post('/siswa/pengaturan-aksesibilitas', [
                'font_size' => 'large',
                'contrast_mode' => 'high',
            ])
            ->assertRedirect(route('student.accessibility-settings'));

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('data-ak-font-size="large"', false)
            ->assertSee('data-ak-contrast-mode="high"', false);

        $this->post('/siswa/pengaturan-aksesibilitas/reset')
            ->assertRedirect(route('student.accessibility-settings'));

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('data-ak-font-size="default"', false)
            ->assertSee('data-ak-contrast-mode="standard"', false);
    }

    public function test_website_stale_form_preserves_server_changes_to_untouched_fields(): void
    {
        $student = $this->makeUser('student');
        AccessibilityPreference::query()->create([
            'user_id' => $student->id,
            'font_size' => 'larger',
            'audio_playback_speed' => 1.00,
        ]);

        $this->actingAs($student, 'web')
            ->post('/siswa/pengaturan-aksesibilitas', [
                '_baseline' => [
                    'font_size' => 'large',
                    'font_family' => 'poppins',
                    'contrast_mode' => 'standard',
                    'line_spacing' => 'normal',
                    'paragraph_spacing' => 'normal',
                    'preferred_material_format' => 'automatic',
                    'audio_playback_speed' => '1',
                ],
                'font_size' => 'large',
                'font_family' => 'poppins',
                'contrast_mode' => 'standard',
                'line_spacing' => 'normal',
                'paragraph_spacing' => 'normal',
                'preferred_material_format' => 'automatic',
                'audio_playback_speed' => '1.25',
            ])
            ->assertRedirect(route('student.accessibility-settings'));

        $this->assertSame('larger', $student->accessibilityPreference()->value('font_size'));
        $this->assertSame(1.25, (float) $student->accessibilityPreference()->value('audio_playback_speed'));
    }

    public function test_unsaved_form_input_changes_only_the_live_preview(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'web')
            ->from('/siswa/pengaturan-aksesibilitas')
            ->post('/siswa/pengaturan-aksesibilitas', [
                'font_size' => 'larger',
                'unknown_setting' => 'ignored',
            ])
            ->assertRedirect('/siswa/pengaturan-aksesibilitas')
            ->assertSessionHasErrors('unknown_setting');

        $response = $this->get('/siswa/pengaturan-aksesibilitas')->assertOk();
        $body = $this->bodyTag($response->getContent());

        $this->assertStringContainsString('data-ak-font-size="default"', $body);
        $this->assertStringContainsString('data-font-size="larger"', $response->getContent());
        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_invalid_persisted_values_fall_back_to_allowlisted_defaults(): void
    {
        $student = $this->makeUser('student');
        AccessibilityPreference::query()->create([
            'user_id' => $student->id,
            'font_size' => 'invalid-value',
            'font_family' => 'invalid-value',
            'contrast_mode' => 'invalid-value',
        ]);

        $response = $this->actingAs($student, 'web')->get('/dashboard')->assertOk();

        $this->assertStringContainsString('data-ak-font-size="default"', $this->bodyTag($response->getContent()));
        $this->assertStringContainsString('data-ak-font-family="poppins"', $this->bodyTag($response->getContent()));
        $this->assertStringContainsString('data-ak-contrast-mode="standard"', $this->bodyTag($response->getContent()));
    }

    public function test_global_preferences_are_not_rendered_for_guests_inactive_users_or_other_roles(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        foreach ([['student', false], ['teacher', true], ['admin', true]] as [$role, $active]) {
            $response = $this->actingAs($this->makeUser($role, $active), 'web')->get('/dashboard');
            $response->assertForbidden();
            $this->assertStringNotContainsString('data-ak-student-accessibility', $response->getContent());
        }
    }

    private function mockDashboardData(): void
    {
        app()->instance(StudentDashboardData::class, new class extends StudentDashboardData
        {
            public function for(User $student, StudentMyClassData $myClassData): array
            {
                return [
                    'student' => ['name' => $student->name],
                    'class' => null,
                    'metrics' => [],
                ];
            }
        });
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

    private function bodyTag(string $html): string
    {
        $this->assertSame(1, preg_match('~<body\b[^>]*>~', $html, $matches));

        return $matches[0];
    }
}
