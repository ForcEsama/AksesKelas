@php
    $studentName = $dashboard['student']['name'] ?? 'Siswa';
    $activeClass = $dashboard['class'] ?? null;
    $schoolName = $activeClass['school_name'] ?? $dashboard['student']['school_name'] ?? null;
    $subjectCount = $dashboard['metrics']['subjects_total'] ?? null;
@endphp

<x-student.layout
    title="Beranda siswa"
    active-page="dashboard"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
    :scripts="['resources/js/student-dashboard.js']"
>
    <section class="ak-bg-hero border-b border-ak-line" aria-labelledby="active-class-title">
        <div class="mx-auto grid w-full max-w-7xl gap-10 px-4 py-10 sm:px-7 sm:py-12 lg:grid-cols-12 lg:items-center lg:gap-12 lg:px-10 lg:py-16">
            <div class="min-w-0 lg:col-span-7">
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                    <span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span>
                    <span>01 / Ruang belajar</span>
                </p>
                <h1 class="mt-4 text-4xl font-semibold leading-[1.04] tracking-[-0.03em] text-ak-navy sm:text-5xl lg:text-[3.5rem]">Beranda siswa</h1>
                <p class="mt-4 max-w-xl text-base leading-7 text-ak-ink">Selamat datang, {{ $studentName }}. Akses kelas aktif, materi terbaru, dan evaluasi belajar Anda dari satu ruang.</p>

                <div class="mt-8 border-t border-ak-line pt-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Kelas aktif</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="active-class-title">{{ $activeClass['name'] ?? 'Anda belum memiliki kelas aktif' }}</h2>
                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-ak-muted">Sekolah</dt>
                            <dd class="mt-1 text-sm font-semibold text-ak-navy">{{ $schoolName ?? 'Sekolah belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-ak-muted">Tahun ajaran</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums text-ak-navy">{{ $activeClass['academic_year'] ?? 'Tahun ajaran belum tersedia' }}</dd>
                        </div>
                    </dl>
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.my-class') }}">
                            Lihat kelas <x-icon name="arrow-right" class="size-4" />
                        </a>
                        <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-5 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.evaluations') }}">
                            Tugas &amp; Evaluasi
                        </a>
                    </div>
                </div>
            </div>

            <div class="min-w-0 lg:col-span-5">
                <figure class="min-w-0">
                    <img class="mx-auto block h-auto w-full max-w-md object-contain lg:max-w-none" src="{{ asset('images/illustrations/student-collaboration.png') }}" alt="Ilustrasi siswa SMP berdiskusi bersama menggunakan laptop dan buku pelajaran." width="580" height="350" fetchpriority="high">
                    <figcaption class="mt-6 flex items-baseline justify-between gap-4 border-t border-ak-line pt-5">
                        <span class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Mata pelajaran di kelas</span>
                        <span class="text-3xl font-semibold tracking-tight tabular-nums text-ak-navy sm:text-4xl">{{ $subjectCount ?? 'Belum tersedia' }}</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="bg-ak-surface" aria-labelledby="recent-materials-title">
        <div class="mx-auto grid w-full max-w-7xl gap-10 px-4 py-12 sm:px-7 sm:py-16 lg:grid-cols-[minmax(0,0.34fr)_minmax(0,1fr)] lg:items-start lg:gap-14 lg:px-10 lg:py-20">
            <div class="min-w-0 lg:sticky lg:top-24">
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                    <span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span>
                    <span>02 / Materi terbaru</span>
                </p>
                <h2 class="mt-3 text-3xl font-semibold leading-tight tracking-tight text-ak-navy" id="recent-materials-title">Materi pembelajaran</h2>
                <p class="mt-3 text-sm leading-6 text-ak-muted">Materi terbaru yang diterbitkan guru untuk kelas aktif Anda.</p>
                <a class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg px-1 text-sm font-semibold text-ak-brand transition-colors hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.materials') }}">
                    Lihat semua materi <x-icon name="arrow-right" class="size-4" />
                </a>

                <nav class="mt-8 border-t border-ak-line pt-6" aria-label="Akses cepat ruang belajar">
                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Akses cepat</p>
                    <ul class="mt-3 divide-y divide-ak-line border-y border-ak-line">
                        <li>
                            <a class="flex min-h-12 items-center justify-between gap-3 py-2 text-sm font-semibold text-ak-navy transition-colors hover:text-ak-brand" href="{{ route('student.my-class') }}">
                                <span>Kelas Saya</span>
                                <x-icon name="arrow-right" class="size-4 shrink-0 text-ak-muted" />
                            </a>
                        </li>
                        <li>
                            <a class="flex min-h-12 items-center justify-between gap-3 py-2 text-sm font-semibold text-ak-navy transition-colors hover:text-ak-brand" href="{{ route('student.evaluations') }}">
                                <span>Tugas &amp; Evaluasi</span>
                                <x-icon name="arrow-right" class="size-4 shrink-0 text-ak-muted" />
                            </a>
                        </li>
                        <li>
                            <a class="flex min-h-12 items-center justify-between gap-3 py-2 text-sm font-semibold text-ak-navy transition-colors hover:text-ak-brand" href="{{ route('student.accessibility-settings') }}">
                                <span>Pengaturan Aksesibilitas</span>
                                <x-icon name="arrow-right" class="size-4 shrink-0 text-ak-muted" />
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="min-w-0">
                <div
                    id="dashboard-materials"
                    class="min-w-0"
                    data-endpoint="{{ url('/api/student/materials') }}"
                    data-detail-url="{{ url('/materi') }}"
                    data-class-url="{{ route('student.my-class') }}"
                    role="status"
                    aria-live="polite"
                    aria-busy="true"
                >
                    <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat materi pembelajaran…</p>
                </div>
            </div>
        </div>
    </section>

    <section class="border-t border-ak-line bg-ak-paper/60" aria-labelledby="recommendations-title">
        <div class="mx-auto grid w-full max-w-7xl gap-6 px-4 py-10 sm:px-7 lg:grid-cols-[minmax(0,0.34fr)_minmax(0,1fr)] lg:items-start lg:gap-14 lg:px-10">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">03 / Langkah berikutnya</p>
                <h2 class="mt-3 text-xl font-semibold tracking-tight text-ak-navy" id="recommendations-title">Belajar sesuai progres Anda</h2>
                <p class="mt-2 text-sm leading-6 text-ak-muted">Urutan menggunakan materi kelas aktif, progres, dan bookmark. Saran ini tidak membatasi pilihan materi Anda.</p>
                <a class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg px-1 text-sm font-semibold text-ak-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.recommendations') }}">Lihat semua rekomendasi <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div id="dashboard-recommendations" class="min-w-0" data-endpoint="{{ url('/api/student/recommendations') }}" data-detail-url="{{ url('/materi') }}" aria-live="polite" aria-busy="true">
                <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat rekomendasi…</p>
            </div>
            <div class="min-w-0 lg:col-start-2">
                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.progress') }}">
                        <span>Progres Belajar</span>
                        <x-icon name="arrow-right" class="size-4 shrink-0" />
                    </a>
                    <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.bookmarks') }}">
                        <span>Bookmark Materi</span>
                        <x-icon name="arrow-right" class="size-4 shrink-0" />
                    </a>
                    <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.notifications') }}">
                        <span>Notifikasi</span>
                        <x-icon name="arrow-right" class="size-4 shrink-0" />
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-student.layout>
