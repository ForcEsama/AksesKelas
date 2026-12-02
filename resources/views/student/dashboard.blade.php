<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Siswa — AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="student-dashboard-page">
@include('components.lucide-sprite')
@php
    $studentName = $dashboard['student']['name'] ?? 'Siswa';
    $activeClass = $dashboard['class'] ?? null;
    $schoolName = $activeClass['school_name'] ?? $dashboard['student']['school_name'] ?? null;
    $metrics = $dashboard['metrics'] ?? [];
    $metric = static fn ($key) => $metrics[$key] ?? null;
    $displayMetric = static fn ($value) => $value === null ? '—' : $value;
    $progressAvailable = $metric('progress_percent') !== null;
@endphp
<div class="student-dashboard" id="dashboard">
    @include('student.partials.sidebar', ['activePage' => 'dashboard'])

    <main class="student-main" id="main-content">
        <header class="student-topbar">
            <div class="student-mobile-brand"><span class="dashboard-brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor"/><path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor"/></svg></span><strong>AksesKelas</strong></div>
            <div class="student-page-title"><h1>Dashboard Siswa</h1><p>Selamat datang kembali, {{ $studentName }}.</p></div>
            <div class="student-top-actions">
                <label class="dashboard-search"><span class="sr-only">Cari materi, tugas, atau evaluasi</span><input type="search" placeholder="Cari materi, tugas, atau evaluasi…" disabled><x-icon name="search" /></label>
                <button class="dashboard-icon-button" type="button" disabled aria-label="Notifikasi, jumlah belum tersedia"><x-icon name="bell" /></button>
                <span class="dashboard-avatar" aria-hidden="true">{{ collect(explode(' ', trim($studentName)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</span>
                <span class="dashboard-account-name">{{ $studentName }}</span>
                <form class="dashboard-top-logout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Keluar">Keluar</button></form>
            </div>
        </header>

        <div class="student-content">
            <section class="student-class-banner" aria-labelledby="active-class-title">
                <img src="{{ asset('images/dashboard/student-web.png') }}" alt="Siswa dengan latar sekolah dan lingkungan hijau" class="student-class-banner-image">
                <div class="student-class-banner-copy">
                    <p class="banner-kicker">Kelas aktif</p>
                    <h2 id="active-class-title">{{ $activeClass['name'] ?? 'Anda belum memiliki kelas aktif' }}</h2>
                    <p><x-icon name="calendar-days" /> {{ $activeClass['academic_year'] ?? 'Tahun ajaran belum tersedia' }}</p>
                    <p><x-icon name="school" /> {{ $schoolName ?? 'Sekolah belum tersedia' }}</p>
                    <p><x-icon name="graduation-cap" /> Wali kelas: {{ $activeClass['homeroom_teacher'] ?? 'Belum tersedia' }}</p>
                </div>
                @if ($activeClass)
                    <span class="student-class-status"><x-icon name="circle-check" /> Aktif</span>
                @endif
            </section>

            <div class="student-dashboard-grid">
                <section class="dashboard-panel activity-summary" aria-labelledby="summary-title">
                    <div class="dashboard-panel-heading"><h2 id="summary-title">Ringkasan Aktivitas</h2></div>
                    <div class="summary-cards">
                        <article class="summary-card summary-blue"><x-icon name="book-open" class="summary-icon" /><strong>{{ $displayMetric($metric('materials_total')) }}</strong><span>Materi</span></article>
                        <article class="summary-card summary-purple"><x-icon name="clipboard-list" class="summary-icon" /><strong>{{ $displayMetric($metric('active_tasks')) }}</strong><span>Tugas aktif</span></article>
                        <article class="summary-card summary-green"><x-icon name="clipboard-check" class="summary-icon" /><strong>{{ $displayMetric($metric('evaluations_total')) }}</strong><span>Evaluasi</span></article>
                        <article class="summary-card summary-cyan"><x-icon name="chart-no-axes-combined" class="summary-icon" /><strong>{{ $metric('progress_percent') === null ? '—' : $metric('progress_percent'). '%' }}</strong><span>Progres</span></article>
                    </div>
                    <p class="dashboard-data-note">Ringkasan akan terisi saat data pembelajaran tersedia.</p>
                </section>

                <section class="dashboard-panel progress-panel" aria-labelledby="progress-title">
                    <div class="dashboard-panel-heading"><h2 id="progress-title">Progres Belajar</h2><span class="dashboard-link-muted">Rincian belum tersedia</span></div>
                    <div class="progress-content">
                        <div
                            class="progress-ring {{ $progressAvailable ? 'progress-ring-has-data' : 'progress-ring-empty' }}"
                            role="img"
                            aria-label="{{ $progressAvailable ? 'Progres belajar '.$metric('progress_percent').' persen' : 'Progres belajar belum tersedia' }}"
                            @if ($progressAvailable) style="--progress-value: {{ max(0, min(100, (float) $metric('progress_percent'))) }}%" @endif
                        ><span>{{ $progressAvailable ? $metric('progress_percent').'%' : '' }}</span></div>
                        <ul class="progress-breakdown">
                            <li><x-icon name="book-open" class="progress-item-icon" />Materi selesai <strong>{{ $displayMetric($metric('materials_completed')) }}</strong></li>
                            <li><x-icon name="clipboard-list" class="progress-item-icon" />Tugas selesai <strong>{{ $displayMetric($metric('tasks_completed')) }}</strong></li>
                            <li><x-icon name="clipboard-check" class="progress-item-icon" />Evaluasi selesai <strong>{{ $displayMetric($metric('evaluations_completed')) }}</strong></li>
                        </ul>
                    </div>
                </section>

                <section class="dashboard-panel upcoming-panel" aria-labelledby="upcoming-title">
                    <div class="dashboard-panel-heading"><h2 id="upcoming-title">Tugas Mendatang</h2><span class="dashboard-link-muted">Belum tersedia</span></div>
                    <div class="dashboard-empty-state"><x-icon name="clipboard-list" /><p>Data tugas belum tersedia.</p></div>
                </section>

                <section class="dashboard-panel recommendations-panel" aria-labelledby="recommendations-title">
                    <div class="dashboard-panel-heading"><h2 id="recommendations-title"><x-icon name="sparkles" /> Rekomendasi Belajar</h2><span class="dashboard-info-mark" aria-label="Fitur rekomendasi belum tersedia"><x-icon name="info" /></span></div>
                    <div class="dashboard-empty-state"><x-icon name="sparkles" /><p>Rekomendasi belajar belum tersedia.</p></div>
                </section>

                <section class="dashboard-panel recent-panel" aria-labelledby="recent-title">
                    <div class="dashboard-panel-heading"><h2 id="recent-title">Aktivitas Terbaru</h2><span class="dashboard-link-muted">Belum tersedia</span></div>
                    <div class="dashboard-empty-state"><x-icon name="list-checks" /><p>Aktivitas pembelajaran belum tersedia.</p></div>
                </section>
            </div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'dashboard'])
</body>
</html>
