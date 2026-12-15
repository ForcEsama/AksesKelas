@props([
    'title' => 'Ruang Guru',
    'teacherName' => '',
    'scripts' => [],
    'backHref' => null,
    'backLabel' => null,
    'contentId' => 'teacher-content',
    'materialIntent' => null,
])

@php
    $viteEntries = array_values(array_unique(array_merge(
        ['resources/css/app.css', 'resources/js/app.js'],
        is_array($scripts) ? $scripts : [$scripts],
    )));
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | AksesKelas</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo/akseskelas-icon.png') }}">
    <x-theme-init />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite($viteEntries)
    @endif
</head>
<body class="bg-ak-surface font-sans text-ak-ink antialiased">
@include('components.lucide-sprite')
<x-web-intro />
<div class="teacher-app-shell min-h-screen lg:grid lg:grid-cols-[16.5rem_minmax(0,1fr)]" data-sidebar-collapsed="false">
    @include('teacher.partials.sidebar', ['materialIntent' => $materialIntent])
    <main class="ak-bg-halftone min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-ak-surface px-4 py-3 text-sm font-semibold text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:outline-2 focus:outline-ak-brand" href="#{{ $contentId }}">Lewati ke konten utama</a>
        <header class="sticky top-0 z-20 flex min-h-16 items-center justify-between gap-4 border-b border-ak-line bg-ak-surface/95 px-4 backdrop-blur-sm sm:px-7 lg:px-10">
            <div class="flex min-w-0 items-center gap-2">
                <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-navy transition-colors hover:bg-ak-brand-soft hover:text-ak-brand lg:hidden" type="button" data-sidebar-open aria-controls="teacher-sidebar" aria-expanded="false" aria-label="Buka navigasi Guru">
                    <x-icon name="menu" class="size-5" />
                    <span class="hidden sm:inline">Menu</span>
                </button>
                @if ($backHref && $backLabel)
                    <a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2.5 text-sm font-medium text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ $backHref }}">
                        <x-icon name="arrow-left" class="size-4 shrink-0" />
                        <span class="truncate">{{ $backLabel }}</span>
                    </a>
                @endif
            </div>
            <div class="ml-auto flex min-w-0 items-center gap-3 text-right">
                <x-theme-toggle />
                <div class="min-w-0">
                    <span class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Guru</span>
                    <strong class="block truncate text-sm font-semibold text-ak-navy">{{ $teacherName }}</strong>
                </div>
            </div>
        </header>
        <div id="{{ $contentId }}" tabindex="-1">
            {{ $slot }}
        </div>
    </main>
</div>
{{ $bodyEnd ?? '' }}
</body>
</html>
