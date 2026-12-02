<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kelas Saya  AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="student-dashboard-page my-class-page">
@include('components.lucide-sprite')
@php
    $initials = collect(explode(' ', trim($studentName)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp
<div class="student-dashboard">
    @include('student.partials.sidebar', ['activePage' => 'my-class'])

    <main class="student-main" id="main-content">
        <header class="student-topbar my-class-topbar">
            <div class="student-mobile-brand"><span class="dashboard-brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor"/><path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor"/></svg></span><strong>AksesKelas</strong></div>
            <div class="student-page-title"><h1>Kelas Saya</h1><p>Kelola kelas utama, lihat mata pelajaran, dan akses semua aktivitas pembelajaran.</p></div>
            <div class="student-top-actions">
                <label class="dashboard-search"><span class="sr-only">Cari kelas atau mata pelajaran</span><input type="search" placeholder="Cari kelas, mata pelajaran" disabled><x-icon name="search" /></label>
                <button class="dashboard-icon-button" type="button" disabled aria-label="Notifikasi belum tersedia"><x-icon name="bell" /></button>
                <span class="dashboard-avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="dashboard-account-name">{{ $studentName }}</span>
                <form class="dashboard-top-logout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Keluar">Keluar</button></form>
            </div>
        </header>

        <div class="student-content my-class-content">
            <div id="my-class-state" class="my-class-state" role="status" aria-live="polite">
                <div class="my-class-loading"><span class="my-class-spinner" aria-hidden="true"></span><p>Memuat informasi kelas</p></div>
            </div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'my-class'])

<script>
(() => {
    const state = document.getElementById('my-class-state');
    const icon = (name, className = '') => `<svg class="lucide-icon ${className}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-${name}"></use></svg>`;
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[character]);
    const unavailable = (value) => value === null || value === undefined ? 'Belum tersedia' : escapeHtml(value);
    const metric = (value) => value === null || value === undefined ? 'Belum tersedia' : escapeHtml(value);
    const emptyClass = () => `
        <section class="my-class-empty panel-card" aria-labelledby="empty-class-title">
            <div class="empty-class-art" aria-hidden="true"><span class="empty-cloud empty-cloud-one"></span><span class="empty-cloud empty-cloud-two"></span><span class="empty-clipboard">${icon('book-open')}</span></div>
            <h2 id="empty-class-title">Belum Ada Kelas</h2>
            <p>Anda belum terdaftar pada kelas. Silakan hubungi sekolah atau wali kelas Anda.</p>
        </section>`;
    const renderClass = (payload) => {
        const classroom = payload?.class;
        if (!classroom) {
            state.innerHTML = emptyClass();
            return;
        }
        const school = classroom.school ?? {};
        const subjects = Array.isArray(classroom.subjects) ? classroom.subjects : [];
        const summary = payload.learning_summary ?? {};
        const subjectCards = subjects.length ? subjects.map((subject) => `
            <article class="my-class-subject-card"><span class="subject-glyph" aria-hidden="true">${icon('book-open')}</span><span><strong>${escapeHtml(subject.name)}</strong><small>${escapeHtml(subject.code)}</small></span>${icon('chevron-right', 'subject-arrow')}</article>`).join('') : `
            <div class="my-class-subject-empty">${icon('book-open')}<p>Mata pelajaran belum ditetapkan untuk kelas ini.</p></div>`;
        state.innerHTML = `
            <section class="my-class-banner" aria-labelledby="my-class-title">
                <img src="{{ asset('images/dashboard/student-web.png') }}" alt="Lingkungan sekolah dan siswa AksesKelas" class="my-class-banner-image">
                <div class="my-class-banner-copy"><p class="banner-kicker">Kelas utama</p><h2 id="my-class-title">${escapeHtml(classroom.name)}</h2><p>${icon('calendar-days')} Tahun Ajaran ${escapeHtml(classroom.academic_year)}</p><p>${icon('graduation-cap')} Wali Kelas: ${unavailable(classroom.homeroom_teacher)}</p></div>
                <span class="student-class-status">${icon('circle-check')} Aktif</span>
            </section>
            <nav class="my-class-feature-nav" aria-label="Fitur kelas">
                <a class="is-active" href="#ringkasan" aria-current="page">${icon('list-checks')}Ringkasan</a>
                <button type="button" disabled>${icon('library')}Mata Pelajaran</button><button type="button" disabled>${icon('book-open')}Materi</button><button type="button" disabled>${icon('clipboard-list')}Tugas</button><button type="button" disabled>${icon('clipboard-check')}Evaluasi</button><button type="button" disabled>${icon('users-round')}Anggota</button><button type="button" disabled>${icon('bell')}Pengumuman</button>
            </nav>
            <div class="my-class-grid" id="ringkasan">
                <section class="panel-card my-class-summary" aria-labelledby="class-summary-title"><div class="my-class-panel-heading"><h2 id="class-summary-title">Ringkasan Kelas</h2></div><div class="my-class-metrics">
                    <article>${icon('library', 'metric-icon')}<strong>${escapeHtml(classroom.subjects_total ?? subjects.length)}</strong><span>Mata Pelajaran</span></article>
                    <article>${icon('clipboard-list', 'metric-icon')}<strong>${metric(summary.active_tasks)}</strong><span>Tugas Aktif</span></article>
                    <article>${icon('clipboard-check', 'metric-icon')}<strong>${metric(summary.evaluations_total)}</strong><span>Evaluasi</span></article>
                    <article>${icon('chart-no-axes-combined', 'metric-icon')}<strong>${summary.progress_percent === null || summary.progress_percent === undefined ? 'Belum tersedia' : escapeHtml(summary.progress_percent) + '%'}</strong><span>Progres</span></article>
                </div></section>
                <section class="panel-card my-class-information" aria-labelledby="class-information-title"><div class="my-class-panel-heading"><h2 id="class-information-title">Informasi Kelas</h2></div><dl>
                    <div><dt>${icon('school')} Kelas</dt><dd>${escapeHtml(classroom.name)}</dd></div><div><dt>${icon('calendar-days')} Tahun Ajaran</dt><dd>${escapeHtml(classroom.academic_year)}</dd></div><div><dt>${icon('graduation-cap')} Wali Kelas</dt><dd>${unavailable(classroom.homeroom_teacher)}</dd></div><div><dt>${icon('users-round')} Jumlah Siswa</dt><dd>${escapeHtml(classroom.student_count)} siswa</dd></div><div><dt>${icon('school')} Sekolah</dt><dd>${escapeHtml(school.name ?? 'Belum tersedia')}</dd></div>
                </dl></section>
                <section class="panel-card my-class-subjects" aria-labelledby="subject-list-title"><div class="my-class-panel-heading"><h2 id="subject-list-title">Daftar Mata Pelajaran (${subjects.length})</h2></div><div class="my-class-subject-list">${subjectCards}</div></section>
                <section class="panel-card my-class-progress" aria-labelledby="class-progress-title"><div class="my-class-panel-heading"><h2 id="class-progress-title">Progres Pembelajaran</h2></div><div class="my-class-progress-content"><div class="my-class-progress-ring" role="img" aria-label="Progres pembelajaran belum tersedia"><span></span></div><p>Data progres pembelajaran belum tersedia.</p></div></section>
            </div>`;
    };
    const renderError = (message, showLogin = false) => {
        state.innerHTML = `<section class="my-class-error panel-card" role="alert"><span class="error-cloud" aria-hidden="true">${icon('circle-alert')}</span><h2>Informasi kelas belum dapat dimuat</h2><p>${escapeHtml(message)}</p><div class="my-class-error-actions"><button type="button" data-retry>${icon('rotate-cw')} Coba lagi</button>${showLogin ? '<a href="{{ route('login') }}">Masuk kembali</a>' : ''}</div></section>`;
    };
    const load = async () => {
        state.innerHTML = '<div class="my-class-loading"><span class="my-class-spinner" aria-hidden="true"></span><p>Memuat informasi kelas</p></div>';
        try {
            const response = await fetch('{{ url('/api/student/my-class') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.status === 401) return renderError('Sesi Anda sudah berakhir. Silakan masuk kembali.', true);
            if (response.status === 403) return renderError('Akun ini tidak memiliki akses siswa atau sedang tidak aktif.');
            const body = await response.json();
            if (response.status === 409) return renderError(body.message || 'Konfigurasi kelas belum konsisten. Hubungi administrator sekolah.');
            if (!response.ok || !body.data) return renderError('Terjadi kendala saat mengambil informasi kelas.');
            renderClass(body.data);
        } catch (_) {
            renderError('Tidak dapat terhubung ke server. Periksa koneksi internet lalu coba lagi.');
        }
    };
    state.addEventListener('click', (event) => { if (event.target.closest('[data-retry]')) load(); });
    load();
})();
</script>
</body>
</html>
