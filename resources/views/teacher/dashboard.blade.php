<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ruang Guru | AksesKelas</title>
    @vite(['resources/css/app.css'])
</head>
<body class="teacher-page">
@include('components.lucide-sprite')
<div class="teacher-shell">
    <aside class="teacher-sidebar" aria-label="Navigasi guru">
        <a class="brand teacher-brand" href="{{ route('teacher.dashboard') }}" aria-label="AksesKelas, Ruang Guru">
            <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor"/><path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor"/><path d="M20 10v23" stroke="#F7AD19" stroke-width="2"/></svg></span>
            <span><strong>AksesKelas</strong><small>Ruang kerja guru</small></span>
        </a>
        <p class="teacher-nav-label">Pembelajaran</p>
        <nav class="teacher-nav"><a href="#kelas" aria-current="page"><x-icon name="book-open"/>Kelas yang diampu</a></nav>
        <div class="teacher-sidebar-note"><strong>Ruang belajar</strong><p>Kelola materi dan pantau kelas dari satu tempat.</p></div>
    </aside>
    <main class="teacher-main" id="konten-utama">
        <header class="teacher-topbar"><div><span>Guru</span><strong>{{ $teacher->name }}</strong></div><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form></header>
        <div class="teacher-content">
            <div class="teacher-heading"><p class="teacher-breadcrumb">AksesKelas <span>/</span> Ruang Guru</p><h1>Ruang Guru</h1><p>Ringkasan kelas aktif dan ruang mulai mengelola pembelajaran.</p></div>
            <section class="teacher-welcome" aria-label="Tahun ajaran berjalan">
                <div><p>Tahun ajaran berjalan</p><h2>{{ $summary['academic_year']['name'] ?? 'Belum tersedia' }}</h2><span>Semua data dibatasi pada penugasan aktif Anda.</span></div>
                <x-icon name="book-open" />
            </section>
            <section class="teacher-summary" aria-label="Ringkasan mengajar">
                <article><span>Kelas diampu</span><strong>{{ $summary['classes_taught'] }}</strong></article>
                <article><span>Siswa di kelas</span><strong>{{ $summary['students_in_classes'] }}</strong></article>
            </section>
            <section class="teacher-classes" id="kelas" aria-labelledby="teacher-classes-title">
                <div class="teacher-section-heading"><div><h2 id="teacher-classes-title">Kelas yang diampu</h2><p>Daftar penugasan aktif pada tahun ajaran sekarang.</p></div></div>
                @if ($classes->isEmpty())
                    <div class="teacher-empty"><x-icon name="book-open"/><strong>Belum ada kelas aktif</strong><p>Kelas akan tampil di sini setelah penugasan aktif tersedia.</p></div>
                @else
                    <div class="teacher-class-list">
                        @foreach ($classes as $class)
                            <article class="teacher-class-row"><span class="teacher-class-icon"><x-icon name="school"/></span><div><h3>{{ $class->name }}</h3><p>{{ $class->school?->name ?? 'Sekolah' }} <span>·</span> {{ $class->academic_year }}</p></div><span class="teacher-active-status">Aktif</span></article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </main>
</div>
</body>
</html>
