<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ruang Guru | AksesKelas</title>
    @vite(['resources/css/app.css'])
</head>
<body>
@include('components.lucide-sprite')
<div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
    <aside class="hidden min-h-screen flex-col border-r border-ak-line bg-ak-surface px-5 py-6 lg:flex" aria-label="Navigasi guru">
        <a class="mb-10 flex min-h-11 items-center gap-3 px-2 font-semibold text-ak-navy" href="{{ route('teacher.dashboard') }}" aria-label="AksesKelas, Ruang Guru">
            <span class="grid size-10 place-items-center rounded-xl bg-ak-brand text-white"><x-icon name="book-open" class="size-6" /></span>
            <span><strong class="block">AksesKelas</strong><small class="font-normal text-ak-muted">Ruang kerja guru</small></span>
        </a>
        <p class="mb-2 px-3 text-xs font-semibold text-ak-muted">PEMBELAJARAN</p>
        <nav><a class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:bg-ak-brand-soft" href="{{ route('teacher.classes') }}"><x-icon name="school" />Kelas yang diampu</a></nav>
        <div class="mt-auto rounded-xl bg-ak-teal-soft p-4 text-sm"><strong class="text-ak-navy">Ruang belajar</strong><p class="mt-1 leading-6 text-ak-muted">Ringkasan penugasan kelas aktif Anda.</p></div>
    </aside>
    <main class="min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#teacher-content">Lewati ke konten utama</a>
        <header class="flex min-h-16 items-center justify-between gap-4 border-b border-ak-line bg-ak-surface px-4 sm:px-7 lg:px-10">
            <a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft lg:hidden" href="#kelas">Kelas saya</a>
            <div><span class="block text-xs text-ak-muted">Guru</span><strong class="text-sm text-ak-navy">{{ $teacher->name }}</strong></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="min-h-11 rounded-lg px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" type="submit">Keluar</button></form>
        </header>
        <div class="mx-auto max-w-7xl space-y-7 px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="teacher-content" tabindex="-1">
            <div><p class="text-sm text-ak-muted">AksesKelas / Ruang Guru</p><h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Ruang Guru</h1><p class="mt-2 text-sm text-ak-muted">Ringkasan kelas aktif yang ditugaskan kepada Anda.</p></div>
            <section class="flex items-start justify-between gap-4 rounded-2xl bg-ak-navy p-6 text-white sm:p-8" aria-label="Tahun ajaran berjalan">
                <div><p class="text-sm text-blue-100">Tahun ajaran berjalan</p><h2 class="mt-2 text-2xl font-semibold">{{ $summary['academic_year']['name'] ?? 'Belum tersedia' }}</h2><span class="mt-2 block text-sm text-blue-100">Data dibatasi pada penugasan aktif Anda.</span></div><x-icon name="book-open" class="size-8 text-teal-100" />
            </section>
            <section class="grid gap-4 sm:grid-cols-2" aria-label="Ringkasan mengajar">
                <article class="rounded-xl border border-ak-line bg-ak-surface p-5"><span class="text-sm text-ak-muted">Kelas diampu</span><strong class="mt-2 block text-3xl font-semibold tabular-nums text-ak-navy">{{ $summary['classes_taught'] }}</strong></article>
                <article class="rounded-xl border border-ak-line bg-ak-surface p-5"><span class="text-sm text-ak-muted">Siswa di kelas</span><strong class="mt-2 block text-3xl font-semibold tabular-nums text-ak-navy">{{ $summary['students_in_classes'] }}</strong></article>
            </section>
            <section class="overflow-hidden rounded-xl border border-ak-line bg-ak-surface" id="kelas" aria-labelledby="teacher-classes-title">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-ak-line p-5 sm:p-6"><div><h2 class="text-lg font-semibold text-ak-navy" id="teacher-classes-title">Kelas yang diampu</h2><p class="mt-1 text-sm text-ak-muted">Daftar penugasan aktif pada tahun ajaran sekarang.</p></div><a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:bg-ak-brand-soft" href="{{ route('teacher.classes') }}">Lihat semua kelas</a></div>
                @if ($classes->isEmpty())
                    <div class="p-8 text-center"><x-icon name="book-open" class="mx-auto size-8 text-ak-muted" /><strong class="mt-3 block text-ak-navy">Belum ada kelas aktif</strong><p class="mt-1 text-sm text-ak-muted">Kelas akan tampil di sini setelah penugasan aktif tersedia.</p></div>
                @else
                    <ul class="divide-y divide-ak-line">
                        @foreach ($classes as $class)
                            <li class="flex items-center gap-4 p-4 sm:px-6"><span class="grid size-11 shrink-0 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand"><x-icon name="school" /></span><div class="min-w-0 flex-1"><h3 class="truncate font-medium text-ak-navy">{{ $class->name }}</h3><p class="mt-1 text-sm text-ak-muted">{{ $class->school?->name ?? 'Sekolah' }} · {{ $class->academic_year }}</p></div><span class="rounded-full bg-ak-teal-soft px-3 py-1 text-xs font-medium text-ak-teal-dark">Aktif</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </main>
</div>
</body>
</html>
