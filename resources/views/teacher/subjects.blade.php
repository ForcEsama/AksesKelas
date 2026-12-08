<x-teacher.layout
    title="Mata Pelajaran"
    :teacher-name="$teacher->name"
    :back-href="route('teacher.dashboard')"
    back-label="Ruang Guru"
>
    <x-teacher.page-header
        eyebrow="03 / Mata Pelajaran"
        title="Mata Pelajaran"
        subtitle="Mata pelajaran dan kelas yang tercantum di sini mengikuti penugasan aktif Anda pada tahun ajaran berjalan."
    />

    <div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        @if ($subjects->isEmpty())
            <section class="border-y border-ak-line py-10" aria-labelledby="subjects-empty-title">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">01 / Status penugasan</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy" id="subjects-empty-title">Belum ada mata pelajaran yang ditugaskan</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">Daftar akan muncul setelah mata pelajaran dan kelas ditetapkan pada penugasan aktif Anda.</p>
                <a class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand transition-colors hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes') }}"><x-icon name="school" class="size-4" />Lihat Kelas Saya</a>
            </section>
        @else
            <section class="space-y-8" aria-labelledby="assigned-subjects-title">
                <h2 class="sr-only" id="assigned-subjects-title">Daftar mata pelajaran yang ditugaskan</h2>
                <div class="grid gap-4 border-b border-ak-line pb-6 sm:grid-cols-[minmax(0,1fr)_minmax(13rem,17rem)] sm:items-end">
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted" for="subject-search">Cari mata pelajaran</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ak-muted" />
                            <input class="min-h-11 w-full rounded-lg border border-ak-line bg-ak-surface pl-10 pr-3 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="subject-search" type="search" autocomplete="off" placeholder="Nama atau kode mata pelajaran">
                        </div>
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted" for="subject-class-filter">Filter kelas</label>
                        <select class="min-h-11 w-full rounded-lg border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="subject-class-filter">
                            <option value="">Semua kelas</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class['class_id'] }}">{{ $class['class_name'] }}{{ $class['academic_year'] ? ' · '.$class['academic_year'] : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <p class="text-xs font-semibold uppercase tracking-[0.1em] tabular-nums text-ak-muted" id="subject-result-count" role="status" aria-live="polite">{{ $subjects->count() }} mata pelajaran</p>

                <div class="grid gap-6 xl:grid-cols-2" id="teacher-subject-list">
                    @foreach ($subjects as $subject)
                        <article class="min-w-0 rounded-xl border border-ak-line bg-ak-surface p-6" data-subject-card data-search="{{ mb_strtolower($subject['name'].' '.($subject['code'] ?? ''), 'UTF-8') }}">
                            <div class="flex items-baseline justify-between gap-4 border-b border-ak-line pb-4">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-[0.1em] tabular-nums text-ak-teal-dark">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}{{ $subject['code'] ? ' / Kode ' . $subject['code'] : '' }}</p>
                                    <h2 class="mt-1.5 break-words text-xl font-semibold tracking-tight text-ak-navy">{{ $subject['name'] }}</h2>
                                </div>
                            </div>

                            <div class="mt-4">
                                <h3 class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Kelas yang ditugaskan</h3>
                                <ul class="mt-2 divide-y divide-ak-line">
                                    @foreach ($subject['assignments'] as $assignment)
                                        <li class="flex min-w-0 flex-wrap items-center justify-between gap-3 py-3.5" data-subject-assignment data-class-id="{{ $assignment['class_id'] }}">
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-semibold text-ak-navy">{{ $assignment['class_name'] }}</p>
                                                <p class="mt-0.5 text-xs text-ak-muted">{{ $assignment['academic_year'] ?? 'Tahun ajaran belum tersedia' }}</p>
                                            </div>
                                            <div class="flex shrink-0 flex-wrap gap-2">
                                                <a class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-ak-line px-3 text-sm font-semibold text-ak-brand transition-colors hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $assignment['class_id'], 'class_subject_id' => $assignment['class_subject_id']]) }}"><x-icon name="book-open" class="size-4" />Lihat Materi</a>
                                                <a class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-ak-brand px-3.5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" href="{{ route('teacher.materials.create', ['classId' => $assignment['class_id'], 'class_subject_id' => $assignment['class_subject_id']]) }}"><x-icon name="file-text" class="size-4" />Buat Materi</a>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden border-y border-ak-line py-10 text-center" id="subject-no-results" role="status" aria-live="polite">
                    <h2 class="text-lg font-semibold text-ak-navy">Tidak ada mata pelajaran yang cocok</h2>
                    <p class="mt-2 text-sm text-ak-muted">Coba ubah kata pencarian atau filter kelas.</p>
                </div>
            </section>
        @endif
    </div>

    <x-slot:bodyEnd>
@if ($subjects->isNotEmpty())
<script>
(() => {
    const search = document.getElementById('subject-search');
    const classFilter = document.getElementById('subject-class-filter');
    const cards = [...document.querySelectorAll('[data-subject-card]')];
    const empty = document.getElementById('subject-no-results');
    const count = document.getElementById('subject-result-count');
    if (!search || !classFilter || !empty || !count) return;

    const filterSubjects = () => {
        const query = search.value.trim().toLocaleLowerCase('id');
        const classId = classFilter.value;
        let visibleSubjects = 0;

        cards.forEach((card) => {
            const matchesName = card.dataset.search.includes(query);
            const assignments = [...card.querySelectorAll('[data-subject-assignment]')];
            let visibleAssignments = 0;

            assignments.forEach((assignment) => {
                const matchesClass = !classId || assignment.dataset.classId === classId;
                assignment.hidden = !matchesClass;
                if (matchesClass) visibleAssignments++;
            });

            card.hidden = !matchesName || visibleAssignments === 0;
            if (!card.hidden) visibleSubjects++;
        });

        empty.classList.toggle('hidden', visibleSubjects > 0);
        count.textContent = `${visibleSubjects} mata pelajaran`;
    };

    search.addEventListener('input', filterSubjects);
    classFilter.addEventListener('change', filterSubjects);
})();
</script>
@endif
    </x-slot:bodyEnd>
</x-teacher.layout>
