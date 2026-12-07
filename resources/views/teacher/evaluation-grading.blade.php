<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Penilaian Evaluasi | AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/teacher-evaluation-grading.js'])
</head>
<body class="bg-ak-paper text-ak-navy">
@include('components.lucide-sprite')
<div class="teacher-app-shell min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
    @include('teacher.partials.sidebar')
    <main class="min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-white px-4 py-3 focus:not-sr-only" href="#grading-content">Lewati ke konten utama</a>
        <header class="flex min-h-16 items-center justify-between border-b border-ak-line bg-white px-4 sm:px-7"><a href="{{ route('teacher.evaluations.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ak-brand"><x-icon name="arrow-left" />Kembali ke evaluasi</a><strong class="text-sm">{{ $teacher->name }}</strong></header>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-7 lg:px-10 lg:py-10" id="grading-content" tabindex="-1">
            <header class="border-b border-ak-line pb-5"><p class="text-sm text-ak-teal-dark">Evaluasi / Penilaian</p><h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $evaluation->title }}</h1><p class="mt-2 text-sm text-ak-muted">{{ $evaluation->classSubject?->classroom?->name }} · {{ $evaluation->classSubject?->subject?->name }}</p></header>
            <p id="grading-feedback" class="hidden rounded-lg border border-ak-line bg-white p-4 text-sm" role="status" aria-live="polite" tabindex="-1"></p>
            <section id="evaluation-grading" data-evaluation-id="{{ $evaluation->id }}" data-attempt-id="{{ $attemptId ?? '' }}" data-api-base="{{ url('/api/teacher/evaluations/'.$evaluation->id) }}" data-list-url="{{ route('teacher.evaluations.grading', $evaluation) }}" aria-live="polite" aria-busy="true">
                <p class="border-y border-ak-line py-7 text-sm text-ak-muted">Memuat kiriman siswa…</p>
            </section>
        </div>
    </main>
</div>
</body>
</html>
