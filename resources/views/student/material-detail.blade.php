<x-student.layout
    title="Detail Materi"
    active-page="materials"
    :accessibility-preferences="$studentAccessibilityPreferences"
    :scripts="['resources/js/student-material-detail.js']"
>
    <div class="border-b border-ak-line bg-ak-paper">
        <div class="mx-auto w-full max-w-6xl px-4 py-4 sm:px-7 lg:px-10">
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.materials') }}">
                <x-icon name="arrow-left" class="size-4" /><span>Kembali ke daftar materi</span>
            </a>
        </div>
    </div>

    <div
        id="material-detail"
        data-material-detail
        class="min-h-40"
        data-material-id="{{ $materialId }}"
        data-detail-endpoint="{{ url('/api/student/materials/'.$materialId) }}"
        data-class-endpoint="{{ url('/api/student/my-class') }}"
        data-list-url="{{ route('student.materials') }}"
        data-evaluations-url="{{ route('student.evaluations') }}"
        data-login-url="{{ route('login') }}"
        data-audio-speed="{{ $studentAccessibilityPreferences['audio_playback_speed'] ?? '1.00' }}"
        data-preferred-format="{{ $studentAccessibilityPreferences['preferred_material_format'] ?? 'automatic' }}"
        role="status"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10">
            <div class="border-y border-ak-line py-10 text-sm text-ak-muted">Memuat detail materi…</div>
        </div>
    </div>
</x-student.layout>
