<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tugas & Evaluasi | AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/student-evaluations.js'])
    @endif
</head>
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes')>
@include('components.lucide-sprite')
<main class="min-h-screen min-w-0 pb-24 lg:pb-0" id="main-content">
    <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#page-content">Lewati ke konten utama</a>
    @include('student.partials.topbar', ['activePage' => 'evaluations', 'studentName' => $studentName])
    <div class="mx-auto w-full max-w-7xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="page-content" tabindex="-1">
        <header class="mb-7">
            <p class="text-sm font-medium text-ak-teal-dark">Ruang belajar / 04</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Tugas &amp; Evaluasi</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">Lihat jadwal, lanjutkan jawaban tersimpan, dan kirim evaluasi dari kelas aktif Anda.</p>
        </header>
        <section class="mb-5 flex flex-col gap-3 border-y border-ak-line py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-ak-muted" id="evaluation-summary" aria-live="polite">Memuat evaluasi…</p>
            <label class="grid gap-1 text-sm font-medium text-ak-navy sm:min-w-56" for="evaluation-status">Status
                <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3" id="evaluation-status">
                    <option value="">Semua status</option><option value="upcoming">Akan datang</option><option value="available">Bisa dikerjakan</option><option value="in_progress">Sedang dikerjakan</option><option value="submitted">Sudah dikirim</option><option value="closed">Waktu berakhir</option><option value="expired">Percobaan kedaluwarsa</option><option value="archived">Diarsipkan</option>
                </select>
            </label>
        </section>
        <div id="student-evaluations" data-mode="list" data-endpoint="{{ url('/api/student/evaluations') }}" data-detail-base="{{ url('/evaluasi') }}" data-result-base="{{ url('/evaluasi') }}" data-login-url="{{ route('login') }}" aria-live="polite" aria-busy="true">
            <div class="border-b border-ak-line py-8 text-sm text-ak-muted">Memuat daftar evaluasi…</div>
        </div>
    </div>
</main>
@include('student.partials.mobile-navigation', ['activePage' => 'evaluations'])
</body>
</html>
