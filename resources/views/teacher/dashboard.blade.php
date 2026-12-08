<x-teacher.layout title="Ruang Guru" :teacher-name="$teacher->name">
    <x-teacher.page-header
        eyebrow="01 / Ruang Guru"
        title="Ruang Guru"
        :subtitle="'Ringkasan kelas aktif dan materi yang ditugaskan kepada Anda, ' . $teacher->name . '.'"
    >
        <x-slot:actions>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" href="{{ route('teacher.classes', ['intent' => 'create']) }}">
                <x-icon name="file-text" class="size-4" />
                <span>Buat Materi</span>
            </a>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.evaluations.index') }}">
                <x-icon name="clipboard-list" class="size-4" />
                <span>Evaluasi</span>
            </a>
        </x-slot:actions>
    </x-teacher.page-header>

    <div class="mx-auto w-full max-w-6xl space-y-12 px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <section class="grid gap-6 border-b border-ak-line pb-10 lg:grid-cols-12 lg:items-start lg:gap-10" aria-labelledby="teacher-year-title">
            <div class="border-l-2 border-ak-brand pl-5 lg:col-span-5">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark" id="teacher-year-title">Tahun ajaran berjalan</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">{{ $summary['academic_year']['name'] ?? 'Belum tersedia' }}</h2>
                @if ($summary['academic_year'] === null)
                    <p class="mt-2 text-sm leading-6 text-ak-muted">Tahun ajaran aktif belum ditetapkan. Ringkasan kelas dan materi mengikuti penugasan aktif yang tersedia.</p>
                @else
                    <p class="mt-2 text-sm leading-6 text-ak-muted">Seluruh angka dan daftar di bawah hanya mencakup kelas dan mata pelajaran yang ditugaskan kepada Anda.</p>
                @endif
            </div>

            <div class="grid gap-6 border-t border-ak-line pt-6 sm:grid-cols-3 lg:col-span-7 lg:border-t-0 lg:pt-0" aria-labelledby="teacher-summary-title">
                <h2 class="sr-only" id="teacher-summary-title">Ringkasan mengajar</h2>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Kelas diampu</p>
                    <p class="mt-2 text-4xl font-semibold leading-none tracking-tight tabular-nums text-ak-navy" data-dashboard-metric="classes-taught">{{ $summary['classes_taught'] }}</p>
                    <p class="mt-2 text-xs leading-5 text-ak-muted">Penugasan aktif</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Siswa di kelas</p>
                    <p class="mt-2 text-4xl font-semibold leading-none tracking-tight tabular-nums text-ak-navy" data-dashboard-metric="students-in-classes">{{ $summary['students_in_classes'] }}</p>
                    <p class="mt-2 text-xs leading-5 text-ak-muted">Siswa aktif unik</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Mata pelajaran</p>
                    <p class="mt-2 text-4xl font-semibold leading-none tracking-tight tabular-nums text-ak-navy" data-dashboard-metric="subjects-assigned">{{ $pageData['subjects_assigned'] }}</p>
                    <p class="mt-2 text-xs leading-5 text-ak-muted">Mapel unik aktif</p>
                </div>
            </div>
        </section>

        <section class="grid gap-8 border-b border-ak-line pb-10 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" aria-labelledby="teacher-material-counts-title">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">01 / Produksi materi</p>
                <h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy" id="teacher-material-counts-title">Materi buatan Anda</h2>
                <p class="mt-2 text-sm leading-6 text-ak-muted">Dihitung khusus untuk materi yang Anda buat.</p>
            </div>
            <div class="space-y-6">
                <dl class="grid divide-y divide-ak-line border-y border-ak-line sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="py-4 sm:px-5 sm:first:pl-0">
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Draf</dt>
                        <dd class="mt-2 text-3xl font-semibold tracking-tight tabular-nums text-ak-navy" data-dashboard-metric="materials-draft">{{ $pageData['materials_created']['draft'] }}</dd>
                    </div>
                    <div class="py-4 sm:px-5">
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Terbit</dt>
                        <dd class="mt-2 text-3xl font-semibold tracking-tight tabular-nums text-ak-brand" data-dashboard-metric="materials-published">{{ $pageData['materials_created']['published'] }}</dd>
                    </div>
                    <div class="py-4 sm:px-5 sm:last:pr-0">
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Arsip</dt>
                        <dd class="mt-2 text-3xl font-semibold tracking-tight tabular-nums text-ak-muted" data-dashboard-metric="materials-archived">{{ $pageData['materials_created']['archived'] }}</dd>
                    </div>
                </dl>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-labelledby="teacher-quick-actions-title">
                    <h3 class="sr-only" id="teacher-quick-actions-title">Akses cepat</h3>
                    <a class="flex min-h-12 items-center justify-between gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes', ['intent' => 'create']) }}"><span>Buat Materi</span><x-icon name="arrow-right" class="size-4 text-ak-brand" /></a>
                    <a class="flex min-h-12 items-center justify-between gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes', ['intent' => 'materials']) }}"><span>Semua Materi</span><x-icon name="arrow-right" class="size-4 text-ak-brand" /></a>
                    <a class="flex min-h-12 items-center justify-between gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.classes') }}"><span>Kelas Saya</span><x-icon name="arrow-right" class="size-4 text-ak-brand" /></a>
                    <a class="flex min-h-12 items-center justify-between gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.subjects') }}"><span>Mata Pelajaran</span><x-icon name="arrow-right" class="size-4 text-ak-brand" /></a>
                </div>
            </div>
        </section>

        <section class="grid gap-8 border-b border-ak-line pb-10 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" aria-labelledby="teacher-recent-materials-title">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">02 / Materi terbaru</p>
                <h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy" id="teacher-recent-materials-title">Materi terbaru di kelas Anda</h2>
                <p class="mt-2 text-sm leading-6 text-ak-muted">Diurutkan berdasarkan waktu pembuatan terbaru.</p>
                <a class="mt-4 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-ak-brand hover:underline" href="{{ route('teacher.classes', ['intent' => 'materials']) }}">Semua Materi <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="min-w-0">
                @if ($pageData['recent_materials']->isEmpty())
                    <div class="border-y border-ak-line py-8">
                        <p class="font-semibold text-ak-navy">Belum ada materi pada penugasan aktif.</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Materi yang tersedia pada kelas Anda akan muncul di sini.</p>
                    </div>
                @else
                    <ol class="divide-y divide-ak-line border-y border-ak-line">
                        @foreach ($pageData['recent_materials'] as $material)
                            <li class="grid gap-3 py-5 sm:grid-cols-[2.75rem_minmax(0,1fr)_auto] sm:items-start sm:gap-5">
                                <span class="text-xl font-semibold leading-none tabular-nums text-ak-brand">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-[0.06em] text-ak-teal-dark">{{ $material['subject_name'] ?? 'Mata pelajaran' }} · {{ $material['class_name'] ?? 'Kelas' }}</p>
                                    <h3 class="mt-1.5 break-words text-base font-semibold text-ak-navy">{{ $material['title'] }}</h3>
                                    <p class="mt-1 text-xs text-ak-muted">{{ strtoupper($material['content_type']) }} · {{ $material['created_at']?->format('d M Y') }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    <span class="rounded-full border border-ak-line bg-ak-paper px-3 py-1 text-xs font-semibold text-ak-navy">{{ ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'][$material['status']] ?? $material['status'] }}</span>
                                    @if ($material['class_id'] && $material['class_subject_id'])
                                        <a class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $material['class_id'], 'class_subject_id' => $material['class_subject_id']]) }}">Lihat</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>

        <section class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" id="kelas" aria-labelledby="teacher-classes-title">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">03 / Penugasan</p>
                <h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy" id="teacher-classes-title">Kelas yang diampu</h2>
                <p class="mt-2 text-sm leading-6 text-ak-muted">Penugasan aktif pada tahun ajaran berjalan.</p>
                <a class="mt-4 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-ak-brand hover:underline" href="{{ route('teacher.classes') }}">Semua Kelas <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="min-w-0">
                @if ($classes->isEmpty())
                    <div class="border-y border-ak-line py-8">
                        <p class="font-semibold text-ak-navy">Belum ada kelas aktif</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Kelas akan tampil setelah penugasan aktif tersedia.</p>
                    </div>
                @else
                    <ul class="divide-y divide-ak-line border-y border-ak-line">
                        @foreach ($classes as $class)
                            <li class="flex min-w-0 flex-wrap items-center justify-between gap-4 py-5">
                                <div class="min-w-0 flex-1">
                                    <h3 class="break-words text-lg font-semibold text-ak-navy">{{ $class->name }}</h3>
                                    <p class="mt-1 text-sm text-ak-muted">{{ $class->school?->name ?? 'Sekolah' }} · {{ $class->academic_year }}</p>
                                </div>
                                <a class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand transition-colors hover:border-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $class->id]) }}">Materi <x-icon name="arrow-right" class="size-4" /></a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</x-teacher.layout>
