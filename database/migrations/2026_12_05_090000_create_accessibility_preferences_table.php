<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accessibility_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('font_size', 16)->default('default');
            $table->string('font_family', 16)->default('poppins');
            $table->string('contrast_mode', 16)->default('standard');
            $table->string('line_spacing', 16)->default('normal');
            $table->string('paragraph_spacing', 16)->default('normal');
            $table->string('preferred_material_format', 16)->default('automatic');
            $table->decimal('audio_playback_speed', 3, 2)->default(1.00);
            $table->timestamps();

            $table->unique('user_id', 'accessibility_preferences_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessibility_preferences');
    }
};
