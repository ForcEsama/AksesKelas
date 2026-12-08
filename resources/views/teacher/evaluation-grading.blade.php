<x-teacher.layout
    title="Penilaian Evaluasi"
    :teacher-name="$teacher->name"
    :scripts="['resources/js/teacher-evaluation-grading.js']"
    :back-href="route('teacher.evaluations.index')"
    back-label="Kembali ke evaluasi"
    content-id="grading-content"
>
    <x-teacher.page-header
        eyebrow="05 / Evaluasi · Penilaian"
        :title="$evaluation->title"
        :subtitle="trim(($evaluation->classSubject?->classroom?->name ?? '') . ' · ' . ($evaluation->classSubject?->subject?->name ?? ''), ' ·')"
    >
        <x-slot:actions>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.evaluations.index') }}">
                <x-icon name="arrow-left" class="size-4" />
                <span>Daftar evaluasi</span>
            </a>
        </x-slot:actions>
    </x-teacher.page-header>

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <p id="grading-feedback" class="hidden rounded-lg border border-ak-line bg-ak-surface p-4 text-sm text-ak-navy" role="status" aria-live="polite" tabindex="-1"></p>
        <section
            id="evaluation-grading"
            class="space-y-6"
            data-evaluation-id="{{ $evaluation->id }}"
            data-attempt-id="{{ $attemptId ?? '' }}"
            data-api-base="{{ url('/api/teacher/evaluations/'.$evaluation->id) }}"
            data-list-url="{{ route('teacher.evaluations.grading', $evaluation) }}"
            aria-live="polite"
            aria-busy="true"
        >
            <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat kiriman siswa…</p>
        </section>
    </div>
</x-teacher.layout>
