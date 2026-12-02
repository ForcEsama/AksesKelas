<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Materi | AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/student-material-detail.js'])
    @endif
</head>
<body class="student-dashboard-page materials-page">
@include('components.lucide-sprite')
@php
    $initials = collect(explode(' ', trim($studentName)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp
<div class="student-dashboard">
    @include('student.partials.sidebar', ['activePage' => 'materials'])
    <main class="student-main" id="main-content">
        <header class="student-topbar materials-topbar">
            <div class="student-mobile-brand"><span class="dashboard-brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor"/><path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor"/></svg></span><strong>AksesKelas</strong></div>
            <div class="student-page-title"><h1>Detail Materi</h1><p>Materi yang diterbitkan untuk kelas aktif Anda.</p></div>
            <div class="student-top-actions"><span class="dashboard-avatar" aria-hidden="true">{{ $initials }}</span><span class="dashboard-account-name">{{ $studentName }}</span><form class="dashboard-top-logout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Keluar">Keluar</button></form></div>
        </header>
        <div class="student-content materials-content materials-detail-content">
            <a class="materials-detail-back" href="{{ route('student.materials') }}"><x-icon name="arrow-left" />Kembali ke daftar materi</a>
            <div
                id="material-detail"
                data-material-detail
                class="materials-detail-state"
                data-detail-endpoint="{{ url('/api/student/materials/'.$materialId) }}"
                data-class-endpoint="{{ url('/api/student/my-class') }}"
                data-list-url="{{ route('student.materials') }}"
                data-login-url="{{ route('login') }}"
                role="status"
                aria-live="polite"
                aria-busy="true"
            >
                <div class="materials-message"><span class="my-class-spinner" aria-hidden="true"></span><p>Memuat detail materi…</p></div>
            </div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'materials'])
</body>
</html>
