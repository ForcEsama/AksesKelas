<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Evaluasi | AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/student-evaluations.js'])
    @endif
</head>
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes')>
@include('components.lucide-sprite')
<main class="min-h-screen min-w-0 pb-24 lg:pb-0" id="main-content">
    <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#page-content">Lewati ke konten utama</a>
    @include('student.partials.topbar', ['activePage' => 'evaluations', 'studentName' => $studentName])
    <div class="mx-auto w-full max-w-5xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="page-content" tabindex="-1">
        <a class="mb-5 inline-flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft" href="{{ route('student.evaluations') }}"><x-icon name="arrow-left" />Kembali ke evaluasi</a>
        <div id="student-evaluations" data-mode="detail" data-evaluation-id="{{ $evaluationId }}" data-endpoint="{{ url('/api/student/evaluations/'.$evaluationId) }}" data-attempt-url="{{ url('/evaluasi/'.$evaluationId.'/pengerjaan') }}" data-result-url="{{ url('/evaluasi/'.$evaluationId.'/hasil') }}" data-login-url="{{ route('login') }}" aria-live="polite" aria-busy="true">
            <div class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat detail evaluasi…</div>
        </div>
    </div>
</main>
@include('student.partials.mobile-navigation', ['activePage' => 'evaluations'])
</body>
</html>
