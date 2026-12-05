<?php

namespace Tests\Feature;

use App\Models\AccessibilityPreference;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentAccessibilitySettingsPageTest extends TestCase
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

        foreach (['admin', 'teacher', 'student'] as $slug) {
            DB::table('roles')->insert([
                'name' => ucfirst($slug),
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        foreach (['accessibility_preferences', 'user_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_active_student_sees_defaults_without_a_database_write_and_navigation_link(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'web')
            ->get('/siswa/pengaturan-aksesibilitas')
            ->assertOk()
            ->assertSee('Pengaturan Aksesibilitas')
            ->assertSee('Sesuaikan tampilan dan pengalaman belajar dengan kebutuhan Anda.')
            ->assertSee('Pengenalan Pecahan')
            ->assertSee('disimpan sebagai preferensi')
            ->assertSee('name="font_size"', false)
            ->assertSee('name="font_family"', false)
            ->assertSee('name="contrast_mode"', false)
            ->assertSee('name="line_spacing"', false)
            ->assertSee('name="paragraph_spacing"', false)
            ->assertSee('name="preferred_material_format"', false)
            ->assertSee('name="audio_playback_speed"', false)
            ->assertSee('value="0.75"', false)
            ->assertSee('value="2"', false)
            ->assertSee('belum tersedia untuk semua materi')
            ->assertSee('pemutar audio yang mendukung pengaturan ini')
            ->assertSee(route('student.accessibility-settings'));

        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_saved_preferences_are_rendered_in_controls_and_preview(): void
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

        $this->actingAs($student, 'web')
            ->get('/siswa/pengaturan-aksesibilitas')
            ->assertOk()
            ->assertSee('data-font-size="larger"', false)
            ->assertSee('data-font-family="system"', false)
            ->assertSee('data-contrast-mode="high"', false)
            ->assertSee('data-line-spacing="wide"', false)
            ->assertSee('data-paragraph-spacing="relaxed"', false)
            ->assertSee('value="1.25" selected', false);
    }

    public function test_student_can_save_preferences_and_reload_persisted_values(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'web')
            ->post('/siswa/pengaturan-aksesibilitas', [
                'font_size' => 'large',
                'font_family' => 'system',
                'contrast_mode' => 'high',
                'line_spacing' => 'relaxed',
                'paragraph_spacing' => 'wide',
                'preferred_material_format' => 'audio',
                'audio_playback_speed' => '1.5',
            ])
            ->assertRedirect(route('student.accessibility-settings'))
            ->assertSessionHas('status', 'Pengaturan aksesibilitas berhasil disimpan.');

        $this->assertDatabaseHas('accessibility_preferences', [
            'user_id' => $student->id,
            'font_size' => 'large',
            'font_family' => 'system',
            'contrast_mode' => 'high',
            'line_spacing' => 'relaxed',
            'paragraph_spacing' => 'wide',
            'preferred_material_format' => 'audio',
            'audio_playback_speed' => 1.5,
        ]);

        $this->get(route('student.accessibility-settings'))
            ->assertOk()
            ->assertSee('data-font-size="large"', false)
            ->assertSee('data-contrast-mode="high"', false);
    }

    public function test_invalid_values_and_unknown_identity_fields_do_not_write_preferences(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student, 'web')
            ->from(route('student.accessibility-settings'))
            ->post('/siswa/pengaturan-aksesibilitas', [
                'font_size' => 'enormous',
                'user_id' => $this->makeUser('student')->id,
            ])
            ->assertRedirect(route('student.accessibility-settings'))
            ->assertSessionHasErrors(['font_size', 'user_id']);

        $this->assertDatabaseCount('accessibility_preferences', 0);
    }

    public function test_reset_restores_defaults_only_for_the_authenticated_student(): void
    {
        $student = $this->makeUser('student');
        $otherStudent = $this->makeUser('student');
        AccessibilityPreference::query()->create(['user_id' => $student->id, 'font_size' => 'larger']);
        AccessibilityPreference::query()->create(['user_id' => $otherStudent->id, 'font_size' => 'large']);

        $this->actingAs($student, 'web')
            ->post('/siswa/pengaturan-aksesibilitas/reset')
            ->assertRedirect(route('student.accessibility-settings'))
            ->assertSessionHas('status', 'Pengaturan aksesibilitas dikembalikan ke nilai awal.');

        $this->assertSame('default', $student->accessibilityPreference()->value('font_size'));
        $this->assertSame('large', $otherStudent->accessibilityPreference()->value('font_size'));
        $this->assertDatabaseCount('accessibility_preferences', 2);
    }

    public function test_page_requires_active_student_role_and_redirects_guests(): void
    {
        $this->get('/siswa/pengaturan-aksesibilitas')->assertRedirect(route('login'));

        foreach ([['teacher', true], ['admin', true], ['student', false]] as [$role, $active]) {
            $user = $this->makeUser($role, $active);
            $this->actingAs($user, 'web')
                ->get('/siswa/pengaturan-aksesibilitas')
                ->assertForbidden();
        }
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
