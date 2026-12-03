<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['title'] }} | AksesKelas Admin</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body data-admin-section="{{ $section }}">
    @include('components.lucide-sprite')
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="hidden min-h-screen flex-col border-r border-ak-line bg-ak-surface px-4 py-6 lg:flex" id="admin-navigation">
            <a class="mb-8 flex min-h-11 items-center gap-3 px-2 text-ak-navy" href="{{ route('admin.dashboard') }}" aria-label="AksesKelas, beranda admin">
                <span class="grid size-10 place-items-center rounded-xl bg-ak-brand text-white" aria-hidden="true">
                    <svg viewBox="0 0 40 40" focusable="false">
                        <path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor" />
                        <path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor" />
                        <path d="M20 10v23" stroke="#F7AD19" stroke-width="2" />
                    </svg>
                </span>
                <span><strong class="block text-base font-semibold">AksesKelas</strong><small class="mt-0.5 block text-xs text-ak-muted">Panel administrator</small></span>
            </a>

            <p class="mb-2 px-3 text-xs font-semibold text-ak-muted">ADMINISTRASI</p>
            <nav class="grid gap-1" aria-label="Navigasi administrator">
                @foreach ($navigation as $key => $item)
                    <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-ak-brand {{ $section === $key ? 'bg-ak-brand-soft text-ak-brand' : 'text-ak-ink' }}" href="{{ $key === 'overview' ? route('admin.dashboard') : route('admin.section', ['section' => $key]) }}"
                       @if ($section === $key) aria-current="page" @endif>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <p class="mb-2 mt-6 px-3 text-xs font-semibold text-ak-muted">MONITORING · BACA SAJA</p>
            <nav class="grid gap-1" aria-label="Monitoring Guru dan Siswa">
                @foreach ($monitoringNavigation as $key => $item)
                    <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-ak-brand {{ $section === $key ? 'bg-ak-brand-soft text-ak-brand' : 'text-ak-ink' }}" href="{{ route('admin.section', ['section' => $key]) }}"
                       @if ($section === $key) aria-current="page" @endif>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto rounded-xl bg-ak-teal-soft p-4 text-sm">
                <strong class="text-ak-navy">Kelola dengan hati-hati</strong>
                <p class="mt-1 leading-6 text-ak-muted">Perubahan akses akun berlaku untuk seluruh platform AksesKelas.</p>
            </div>
        </aside>

        <div class="min-w-0">
            <header class="flex min-h-16 items-center justify-between gap-3 border-b border-ak-line bg-ak-surface px-4 sm:px-7 lg:px-10">
                <details class="relative lg:hidden">
                    <summary class="inline-flex min-h-11 items-center rounded-lg border border-ak-line px-3 text-sm font-medium text-ak-navy">Menu</summary>
                    <div class="absolute left-0 top-12 z-30 max-h-[70dvh] w-72 overflow-y-auto rounded-xl border border-ak-line bg-white p-3 shadow-lg">
                        <nav class="grid gap-1" aria-label="Navigasi administrator mobile">
                            @foreach ($navigation as $key => $item)
                                <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium {{ $section === $key ? 'bg-ak-brand-soft text-ak-brand' : 'text-ak-ink' }}" href="{{ $key === 'overview' ? route('admin.dashboard') : route('admin.section', ['section' => $key]) }}">{{ $item['label'] }}</a>
                            @endforeach
                            @foreach ($monitoringNavigation as $key => $item)
                                <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium {{ $section === $key ? 'bg-ak-brand-soft text-ak-brand' : 'text-ak-ink' }}" href="{{ route('admin.section', ['section' => $key]) }}">{{ $item['label'] }} · baca saja</a>
                            @endforeach
                        </nav>
                    </div>
                </details>
                <div class="min-w-0"><p class="text-xs text-ak-muted">Administrator</p>
                    <strong class="block truncate text-sm text-ak-navy">{{ $admin->name }}</strong>
                </div>
                <span class="hidden rounded-full bg-ak-teal-soft px-3 py-1 text-xs font-medium text-ak-teal-dark sm:inline-flex">Admin aktif</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="min-h-11 rounded-lg px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" type="submit">Keluar</button>
                </form>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="admin-content" data-section="{{ $section }}" tabindex="-1">
                <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#admin-view">Lewati ke konten utama</a>
                <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-sm text-ak-muted">AksesKelas / {{ $page['label'] }}</p>
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">{{ $page['title'] }}</h1>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">{{ $page['description'] }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2" id="admin-heading-actions"></div>
                </div>
                <div id="admin-feedback" class="admin-feedback" role="status" aria-live="polite" hidden></div>
                <section id="admin-view" aria-live="polite" aria-busy="true" tabindex="-1">
                    <div class="rounded-xl border border-ak-line bg-ak-surface p-6 text-sm text-ak-muted">Memuat data…</div>
                </section>
            </main>
        </div>
    </div>

    <dialog class="m-auto max-h-[90dvh] w-[min(48rem,calc(100%-2rem))] overflow-y-auto rounded-2xl border border-ak-line bg-ak-surface p-0 text-ak-ink shadow-xl backdrop:bg-ak-navy/40" id="admin-dialog" aria-labelledby="dialog-title">
        <form method="dialog" class="sticky top-0 z-10 flex justify-end bg-ak-surface/95 p-2"><button class="grid size-11 place-items-center rounded-lg text-2xl text-ak-muted hover:bg-ak-paper" type="submit" aria-label="Tutup">×</button></form>
        <div id="admin-dialog-content"></div>
    </dialog>
</body>
</html>
