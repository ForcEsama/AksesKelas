<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ruang Guru | AksesKelas</title>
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
            <a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft lg:hidden" href="#kelas">Kelas saya</a>
            <div><span class="block text-xs text-ak-muted">Guru</span><strong class="text-sm text-ak-navy">{{ $teacher->name }}</strong></div>
        </header>
        <div class="mx-auto max-w-7xl space-y-7 px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="teacher-content" tabindex="-1">
            <div>
                <p class="text-sm text-ak-muted">AksesKelas / Ruang Guru</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Ruang Guru</h1>
                <p class="mt-2 text-sm text-ak-muted">Ringkasan kelas aktif yang ditugaskan kepada Anda, {{ $teacher->name }}.</p>
            </div>

            <section class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:flex sm:items-center sm:justify-between sm:gap-6 sm:p-6" aria-labelledby="teacher-year-title">
                <div>
                    <p class="text-sm font-medium text-ak-muted" id="teacher-year-title">Tahun ajaran berjalan</p>
                    <h2 class="mt-1 text-xl font-semibold text-ak-navy sm:text-2xl">{{ $summary['academic_year']['name'] ?? 'Belum tersedia' }}</h2>
                    @if ($summary['academic_year'] === null)
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Tahun ajaran aktif belum ditetapkan. Ringkasan kelas dan materi mengikuti penugasan aktif yang tersedia.</p>
                    @else
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Ringkasan hanya mencakup kelas dan mata pelajaran yang ditugaskan kepada Anda.</p>
                    @endif
                </div>
                <x-icon name="calendar-days" class="mt-4 size-7 shrink-0 text-ak-brand sm:mt-0" />
            </section>

            <section class="space-y-4" aria-labelledby="teacher-summary-title">
                <h2 class="text-lg font-semibold text-ak-navy" id="teacher-summary-title">Ringkasan mengajar</h2>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-xl border border-ak-line bg-ak-surface p-4 sm:p-5">
                        <div class="flex items-center gap-3 text-ak-brand"><x-icon name="school" class="size-5" /><h3 class="text-sm font-medium text-ak-muted">Kelas diampu</h3></div>
                        <p class="mt-3 text-3xl font-semibold tabular-nums text-ak-navy" data-dashboard-metric="classes-taught">{{ $summary['classes_taught'] }}</p>
                    </article>
                    <article class="rounded-xl border border-ak-line bg-ak-surface p-4 sm:p-5">
                        <div class="flex items-center gap-3 text-ak-brand"><x-icon name="users-round" class="size-5" /><h3 class="text-sm font-medium text-ak-muted">Siswa di kelas</h3></div>
                        <p class="mt-3 text-3xl font-semibold tabular-nums text-ak-navy" data-dashboard-metric="students-in-classes">{{ $summary['students_in_classes'] }}</p>
                        <p class="mt-1 text-xs text-ak-muted">Siswa aktif unik pada kelas yang diampu.</p>
                    </article>
                    <article class="rounded-xl border border-ak-line bg-ak-surface p-4 sm:p-5">
                        <div class="flex items-center gap-3 text-ak-brand"><x-icon name="library" class="size-5" /><h3 class="text-sm font-medium text-ak-muted">Mata pelajaran</h3></div>
                        <p class="mt-3 text-3xl font-semibold tabular-nums text-ak-navy" data-dashboard-metric="subjects-assigned">{{ $pageData['subjects_assigned'] }}</p>
                        <p class="mt-1 text-xs text-ak-muted">Mapel unik dari penugasan aktif.</p>
                    </article>
                    <article class="rounded-xl border border-ak-line bg-ak-surface p-4 sm:p-5" aria-labelledby="teacher-material-counts-title">
                        <div class="flex items-center gap-3 text-ak-brand"><x-icon name="file-text" class="size-5" /><h3 class="text-sm font-medium text-ak-muted" id="teacher-material-counts-title">Materi buatan Anda</h3></div>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3"><dt class="text-ak-muted">Draf</dt><dd class="font-semibold tabular-nums text-ak-navy" data-dashboard-metric="materials-draft">{{ $pageData['materials_created']['draft'] }}</dd></div>
                            <div class="flex items-center justify-between gap-3"><dt class="text-ak-muted">Terbit</dt><dd class="font-semibold tabular-nums text-ak-navy" data-dashboard-metric="materials-published">{{ $pageData['materials_created']['published'] }}</dd></div>
                            <div class="flex items-center justify-between gap-3"><dt class="text-ak-muted">Arsip</dt><dd class="font-semibold tabular-nums text-ak-navy" data-dashboard-metric="materials-archived">{{ $pageData['materials_created']['archived'] }}</dd></div>
                        </dl>
                        <p class="mt-2 text-xs text-ak-muted">Dihitung hanya untuk materi yang Anda buat.</p>
                    </article>
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="teacher-quick-actions-title">
                <div>
                    <h2 class="text-lg font-semibold text-ak-navy" id="teacher-quick-actions-title">Akses cepat</h2>
                    <p class="mt-1 text-sm text-ak-muted">Pilih alur kerja yang ingin dilanjutkan.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <a class="flex min-h-14 items-center gap-3 rounded-xl border border-ak-line bg-ak-surface p-4 font-medium text-ak-navy hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes', ['intent' => 'create']) }}"><x-icon name="file-text" class="size-5 text-ak-brand" />Buat Materi</a>
                    <a class="flex min-h-14 items-center gap-3 rounded-xl border border-ak-line bg-ak-surface p-4 font-medium text-ak-navy hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes', ['intent' => 'materials']) }}"><x-icon name="book-open" class="size-5 text-ak-brand" />Semua Materi</a>
                    <a class="flex min-h-14 items-center gap-3 rounded-xl border border-ak-line bg-ak-surface p-4 font-medium text-ak-navy hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes') }}"><x-icon name="school" class="size-5 text-ak-brand" />Kelas Saya</a>
                    <a class="flex min-h-14 items-center gap-3 rounded-xl border border-ak-line bg-ak-surface p-4 font-medium text-ak-navy hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.subjects') }}"><x-icon name="library" class="size-5 text-ak-brand" />Mata Pelajaran</a>
                </div>
            </section>

            <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.15fr)_minmax(20rem,.85fr)]">
                <section class="overflow-hidden rounded-xl border border-ak-line bg-ak-surface" aria-labelledby="teacher-recent-materials-title">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-ak-line p-5 sm:p-6">
                        <div><h2 class="text-lg font-semibold text-ak-navy" id="teacher-recent-materials-title">Materi terbaru di kelas Anda</h2><p class="mt-1 text-sm text-ak-muted">Terbaru berdasarkan waktu materi dibuat.</p></div>
                        <a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes', ['intent' => 'materials']) }}">Semua Materi</a>
                    </div>
                    @if ($pageData['recent_materials']->isEmpty())
                        <div class="p-6 sm:p-8"><p class="font-medium text-ak-navy">Belum ada materi pada penugasan aktif.</p><p class="mt-1 text-sm leading-6 text-ak-muted">Materi yang tersedia pada kelas Anda akan muncul di sini.</p></div>
                    @else
                        <ul class="divide-y divide-ak-line">
                            @foreach ($pageData['recent_materials'] as $material)
                                <li class="flex min-w-0 flex-wrap items-start justify-between gap-3 p-4 sm:px-6">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="break-words font-medium text-ak-navy">{{ $material['title'] }}</h3>
                                        <p class="mt-1 text-sm text-ak-muted">{{ $material['subject_name'] ?? 'Mata pelajaran belum tersedia' }} · {{ $material['class_name'] ?? 'Kelas belum tersedia' }}</p>
                                        <p class="mt-1 text-xs text-ak-muted">{{ strtoupper($material['content_type']) }} · {{ $material['created_at']?->format('d M Y') }}</p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-3">
                                        <span class="rounded-md bg-ak-paper px-2.5 py-1 text-xs font-medium text-ak-navy">{{ ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'][$material['status']] ?? $material['status'] }}</span>
                                        @if ($material['class_id'] && $material['class_subject_id'])
                                            <a class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $material['class_id'], 'class_subject_id' => $material['class_subject_id']]) }}">Lihat</a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="overflow-hidden rounded-xl border border-ak-line bg-ak-surface" id="kelas" aria-labelledby="teacher-classes-title">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-ak-line p-5 sm:p-6"><div><h2 class="text-lg font-semibold text-ak-navy" id="teacher-classes-title">Kelas yang diampu</h2><p class="mt-1 text-sm text-ak-muted">Penugasan aktif pada tahun ajaran berjalan.</p></div><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes') }}">Semua Kelas</a></div>
                    @if ($classes->isEmpty())
                        <div class="p-6 sm:p-8"><p class="font-medium text-ak-navy">Belum ada kelas aktif</p><p class="mt-1 text-sm leading-6 text-ak-muted">Kelas akan tampil setelah penugasan aktif tersedia.</p></div>
                    @else
                        <ul class="divide-y divide-ak-line">
                            @foreach ($classes as $class)
                                <li class="flex min-w-0 flex-wrap items-center gap-3 p-4 sm:px-5">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand"><x-icon name="school" /></span>
                                    <div class="min-w-0 flex-1"><h3 class="break-words font-medium text-ak-navy">{{ $class->name }}</h3><p class="mt-1 text-sm text-ak-muted">{{ $class->school?->name ?? 'Sekolah' }} · {{ $class->academic_year }}</p></div>
                                    <a class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $class->id]) }}">Materi</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </main>
</div>
</body>
</html>
