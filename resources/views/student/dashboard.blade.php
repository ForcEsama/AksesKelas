<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Beranda siswa | AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/student-dashboard.js'])
</head>
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes')>
@include('components.lucide-sprite')
@php
    $studentName = $dashboard['student']['name'] ?? 'Siswa';
    $activeClass = $dashboard['class'] ?? null;
    $schoolName = $activeClass['school_name'] ?? $dashboard['student']['school_name'] ?? null;
    $subjectCount = $dashboard['metrics']['subjects_total'] ?? null;
@endphp
<div class="min-h-screen">
    <main class="min-w-0 pb-24 lg:pb-0" id="main-content">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#page-content">Lewati ke konten utama</a>
        @include('student.partials.topbar', ['studentName' => $studentName, 'activePage' => 'dashboard'])
        <div class="mx-auto grid w-full max-w-7xl gap-8 px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="page-content" tabindex="-1">
            <div>
                <p class="text-sm font-medium text-ak-teal-dark">Ruang belajar</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Beranda siswa</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted sm:text-base">Kelas dan materi yang tersedia untuk Anda.</p>
            </div>
            <section class="grid overflow-hidden rounded-2xl bg-ak-navy text-white shadow-sm md:grid-cols-[minmax(0,1fr)_minmax(18rem,0.8fr)]" aria-labelledby="active-class-title">
                <div class="flex min-w-0 flex-col justify-center p-6 sm:p-8 lg:p-10">
                    <p class="text-sm font-medium text-teal-100">Kelas aktif</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl" id="active-class-title">{{ $activeClass['name'] ?? 'Anda belum memiliki kelas aktif' }}</h2>
                    <p class="mt-3 text-sm text-blue-100">{{ $schoolName ?? 'Sekolah belum tersedia' }}</p>
                    <p class="mt-1 text-sm text-blue-100">{{ $activeClass['academic_year'] ?? 'Tahun ajaran belum tersedia' }}</p>
                    <a class="mt-6 inline-flex min-h-11 w-fit items-center justify-center gap-2 rounded-lg bg-ak-teal px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-teal-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="{{ route('student.my-class') }}">
                        Lihat kelas <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>
                <img class="hidden h-full min-h-64 w-full object-cover md:block" src="{{ asset('images/dashboard/student-web.png') }}" alt="" width="1200" height="800" fetchpriority="high">
            </section>
            <section class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(15rem,0.45fr)]" aria-label="Ringkasan kelas">
                <div class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6">
                    <p class="text-sm text-ak-muted">Mata pelajaran di kelas</p>
                    <p class="mt-2 text-3xl font-semibold tabular-nums text-ak-navy">{{ $subjectCount ?? 'Belum tersedia' }}</p>
                </div>
                <a class="flex min-h-28 items-center justify-between gap-4 rounded-xl border border-ak-line bg-ak-teal-soft p-5 text-ak-navy no-underline transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.materials') }}">
                    <span><strong class="block font-semibold">Materi pembelajaran</strong><span class="mt-1 block text-sm text-ak-muted">Buka materi untuk kelas Anda</span></span>
                    <x-icon name="arrow-right" class="size-5 shrink-0 text-ak-brand" />
                </a>
            </section>
            <section aria-labelledby="recent-materials-title">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold text-ak-navy" id="recent-materials-title">Materi pembelajaran</h2>
                        <p class="mt-1 text-sm text-ak-muted">Materi yang diterbitkan untuk kelas aktif Anda.</p>
                    </div>
                    <a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.materials') }}">Lihat semua <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div id="dashboard-materials" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" data-endpoint="{{ url('/api/student/materials') }}" data-detail-url="{{ url('/materi') }}" data-class-url="{{ route('student.my-class') }}" role="status" aria-live="polite" aria-busy="true">
                    <p class="rounded-xl border border-ak-line bg-ak-surface p-5 text-sm text-ak-muted">Memuat materi pembelajaran…</p>
                </div>
            </section>
            <section class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" aria-labelledby="availability-title">
                <h2 class="text-base font-semibold text-ak-navy" id="availability-title">Fitur belajar lainnya</h2>
                <p class="mt-1 text-sm leading-6 text-ak-muted">Tugas dan evaluasi, progres belajar, rekomendasi, serta pengaturan aksesibilitas belum tersedia di website.</p>
            </section>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'dashboard'])
</body>
</html>
