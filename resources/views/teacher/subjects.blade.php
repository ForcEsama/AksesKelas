<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mata Pelajaran | AksesKelas</title>
    @vite(['resources/css/app.css'])
</head>
<body>
@include('components.lucide-sprite')
<div class="teacher-app-shell min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]" data-sidebar-collapsed="false">
    @include('teacher.partials.sidebar')
    <main class="min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#teacher-content">Lewati ke konten utama</a>
        <header class="flex min-h-16 items-center justify-between gap-4 border-b border-ak-line bg-ak-surface px-4 sm:px-7 lg:px-10">
            <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft lg:hidden" type="button" data-sidebar-open aria-controls="teacher-sidebar" aria-expanded="false" aria-label="Buka navigasi Guru"><x-icon name="menu" class="size-5" /><span class="hidden sm:inline">Menu</span></button>
            <div class="ml-auto min-w-0 text-right"><span class="block text-xs text-ak-muted">Guru</span><strong class="text-sm text-ak-navy">{{ $teacher->name }}</strong></div>
        </header>

        <div class="mx-auto max-w-7xl space-y-7 px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="teacher-content" tabindex="-1">
            <div>
                <p class="text-sm text-ak-muted"><a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.dashboard') }}">Ruang Guru</a> / Mata Pelajaran</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Mata Pelajaran</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-ak-muted">Mata pelajaran dan kelas yang tercantum di sini mengikuti penugasan aktif Anda pada tahun ajaran berjalan.</p>
            </div>

            @if ($subjects->isEmpty())
                <section class="rounded-xl border border-ak-line bg-ak-surface p-6 sm:p-8" aria-labelledby="subjects-empty-title">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand"><x-icon name="library" class="size-5" /></span>
                        <div>
                            <h2 class="font-semibold text-ak-navy" id="subjects-empty-title">Belum ada mata pelajaran yang ditugaskan</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">Daftar akan muncul setelah mata pelajaran dan kelas ditetapkan pada penugasan aktif Anda.</p>
                            <a class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes') }}"><x-icon name="school" class="size-5" />Lihat Kelas Saya</a>
                        </div>
                    </div>
                </section>
            @else
                <section class="space-y-5" aria-labelledby="assigned-subjects-title">
                    <h2 class="sr-only" id="assigned-subjects-title">Daftar mata pelajaran yang ditugaskan</h2>
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,16rem)]">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-ak-navy" for="subject-search">Cari mata pelajaran</label>
                            <div class="relative">
                                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-ak-muted" />
                                <input class="min-h-11 w-full rounded-lg border border-ak-line bg-ak-surface pl-10 pr-3 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="subject-search" type="search" autocomplete="off" placeholder="Nama atau kode mata pelajaran">
                            </div>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-ak-navy" for="subject-class-filter">Filter kelas</label>
                            <select class="min-h-11 w-full rounded-lg border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="subject-class-filter">
                                <option value="">Semua kelas</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class['class_id'] }}">{{ $class['class_name'] }}{{ $class['academic_year'] ? ' · '.$class['academic_year'] : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <p class="text-sm text-ak-muted" id="subject-result-count" role="status" aria-live="polite">{{ $subjects->count() }} mata pelajaran</p>

                    <div class="grid gap-4 xl:grid-cols-2" id="teacher-subject-list">
                        @foreach ($subjects as $subject)
                            <article class="min-w-0 rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" data-subject-card data-search="{{ mb_strtolower($subject['name'].' '.($subject['code'] ?? ''), 'UTF-8') }}">
                                <div class="flex items-start gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand"><x-icon name="library" class="size-5" /></span>
                                    <div class="min-w-0 flex-1">
                                        <h2 class="break-words text-lg font-semibold text-ak-navy">{{ $subject['name'] }}</h2>
                                        @if ($subject['code'])
                                            <p class="mt-1 text-sm text-ak-muted">Kode {{ $subject['code'] }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-5 border-t border-ak-line pt-4">
                                    <h3 class="text-sm font-semibold text-ak-navy">Kelas yang ditugaskan</h3>
                                    <ul class="mt-2 divide-y divide-ak-line">
                                        @foreach ($subject['assignments'] as $assignment)
                                            <li class="flex min-w-0 flex-wrap items-center justify-between gap-3 py-3" data-subject-assignment data-class-id="{{ $assignment['class_id'] }}">
                                                <div class="min-w-0">
                                                    <p class="break-words text-sm font-medium text-ak-navy">{{ $assignment['class_name'] }}</p>
                                                    <p class="mt-1 text-sm text-ak-muted">{{ $assignment['academic_year'] ?? 'Tahun ajaran belum tersedia' }}</p>
                                                </div>
                                                <div class="flex shrink-0 flex-wrap gap-2">
                                                    <a class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg border border-ak-line px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $assignment['class_id'], 'class_subject_id' => $assignment['class_subject_id']]) }}"><x-icon name="book-open" class="size-4" />Lihat Materi</a>
                                                    <a class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-ak-brand px-3 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" href="{{ route('teacher.materials.create', ['classId' => $assignment['class_id'], 'class_subject_id' => $assignment['class_subject_id']]) }}"><x-icon name="file-text" class="size-4" />Buat Materi</a>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="hidden rounded-lg border border-ak-line bg-ak-surface p-6 text-center" id="subject-no-results" role="status" aria-live="polite">
                        <h2 class="font-semibold text-ak-navy">Tidak ada mata pelajaran yang cocok</h2>
                        <p class="mt-2 text-sm text-ak-muted">Coba ubah kata pencarian atau filter kelas.</p>
                    </div>
                </section>
            @endif
        </div>
    </main>
</div>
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
</body>
</html>
