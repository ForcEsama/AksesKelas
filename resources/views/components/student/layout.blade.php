@props([
    'title' => 'AksesKelas',
    'activePage' => null,
    'studentName' => null,
    'scripts' => [],
    'accessibilityPreferences' => null,
])

@php
    $viteEntries = array_values(array_unique(array_merge(
        ['resources/css/app.css', 'resources/js/app.js'],
        is_array($scripts) ? $scripts : [$scripts]
    )));
    $topbarParams = ['activePage' => $activePage];
    if ($studentName !== null) {
        $topbarParams['studentName'] = $studentName;
    }
    $accessibilityAttrsParams = $accessibilityPreferences !== null
        ? ['studentAccessibilityPreferences' => $accessibilityPreferences]
        : [];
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
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes', $accessibilityAttrsParams)>
@include('components.lucide-sprite')
<x-web-intro />
<div class="ak-bg-halftone min-h-screen">
    <a class="sr-only rounded-md bg-ak-surface px-4 py-3 text-sm font-semibold text-ak-brand focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-ak-brand" href="#page-content">Lewati ke konten utama</a>
    @include('student.partials.topbar', $topbarParams)
    <main class="min-w-0 pb-24 lg:pb-16" id="main-content">
        <div class="min-w-0" id="page-content" tabindex="-1">
            {{ $slot }}
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => $activePage])
{{ $bodyEnd ?? '' }}
</body>
</html>
