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
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes')>
@include('components.lucide-sprite')
<div class="min-h-screen">
    <main class="min-w-0 pb-24 lg:pb-0" id="main-content">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#page-content">Lewati ke konten utama</a>
        @include('student.partials.topbar', ['activePage' => 'materials'])
        <div class="mx-auto w-full max-w-7xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="page-content" tabindex="-1">
            <a class="mb-5 inline-flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft" href="{{ route('student.materials') }}"><x-icon name="arrow-left" />Kembali ke daftar materi</a>
            <div
                id="material-detail"
                data-material-detail
                class="min-h-40"
                data-detail-endpoint="{{ url('/api/student/materials/'.$materialId) }}"
                data-class-endpoint="{{ url('/api/student/my-class') }}"
                data-list-url="{{ route('student.materials') }}"
                data-login-url="{{ route('login') }}"
                role="status"
                aria-live="polite"
                aria-busy="true"
            >
                <div class="rounded-xl border border-ak-line bg-ak-surface p-6 text-sm text-ak-muted">Memuat detail materi…</div>
            </div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'materials'])
</body>
</html>
