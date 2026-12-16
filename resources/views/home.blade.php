<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AksesKelas | Ruang belajar digital untuk sekolah</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo/akseskelas-icon.png') }}">
    <meta name="description" content="AksesKelas menyatukan kelas, materi, dan peran guru serta siswa dalam satu ruang belajar yang dibuka lewat browser.">
    <x-theme-init />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative bg-transparent text-ak-ink">
<div class="ak-home-grid-bg" data-ak-home-grid-bg aria-hidden="true">
    <div class="ak-home-grid-bg__glow"></div>
    <div class="ak-home-grid-bg__lines"></div>
    <div class="ak-home-grid-bg__spotlight"></div>
</div>
<script>
(() => {
    const bg = document.querySelector('[data-ak-home-grid-bg]');
    if (!bg) return;
    const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
    const finePointer = window.matchMedia?.('(pointer: fine)')?.matches;
    if (reduced || !finePointer) return;

    let targetX = window.innerWidth * 0.52;
    let targetY = window.innerHeight * 0.28;
    let currentX = targetX;
    let currentY = targetY;
    let rafId = null;

    const tick = () => {
        currentX += (targetX - currentX) * 0.12;
        currentY += (targetY - currentY) * 0.12;
        bg.style.setProperty('--ak-spot-x', `${currentX.toFixed(1)}px`);
        bg.style.setProperty('--ak-spot-y', `${currentY.toFixed(1)}px`);
        if (Math.abs(targetX - currentX) > 0.4 || Math.abs(targetY - currentY) > 0.4) {
            rafId = window.requestAnimationFrame(tick);
        } else {
            rafId = null;
        }
    };

    const onMove = (event) => {
        targetX = event.clientX;
        targetY = event.clientY;
        if (rafId === null) {
            rafId = window.requestAnimationFrame(tick);
        }
    };

    window.addEventListener('pointermove', onMove, { passive: true });
    window.akOnCleanup?.(() => {
        if (rafId !== null) window.cancelAnimationFrame(rafId);
        window.removeEventListener('pointermove', onMove);
    });
})();
</script>
@include('components.lucide-sprite')
<x-web-intro />
<a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#konten">Lewati ke konten utama</a>

<header class="ak-nav-shell z-40" data-ak-navbar data-ak-nav-scrollspy="true">
    <div class="ak-nav-bar">
        <div class="mx-auto flex min-h-16 w-full max-w-7xl min-w-0 items-center justify-between gap-2 px-4 sm:gap-4 sm:px-6 lg:px-8">
            <a class="flex min-h-11 shrink-0 items-center rounded-lg no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('home') }}" aria-label="AksesKelas, beranda">
                <x-brand-logo />
            </a>

            <nav class="relative ml-6 hidden items-center gap-1 lg:flex" aria-label="Navigasi utama" data-ak-nav-track>
                <span class="ak-nav-indicator" data-ak-nav-indicator aria-hidden="true"></span>
                <a class="ak-nav-link flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium text-ak-ink transition-colors hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#beranda" data-ak-nav-active="true">Beranda</a>
                <a class="ak-nav-link flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium text-ak-ink transition-colors hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#fitur">Fitur</a>
                <a class="ak-nav-link flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium text-ak-ink transition-colors hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#materi">Materi</a>
                <a class="ak-nav-link flex min-h-11 items-center rounded-lg px-3.5 text-sm font-medium text-ak-ink transition-colors hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#panduan">Panduan</a>
            </nav>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                <x-theme-toggle />
                @auth
                    <a class="inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-xl bg-ak-brand px-3 text-xs font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:px-4 sm:text-sm" href="{{ route('auth.success') }}">
                        <span class="sm:hidden">Dashboard</span>
                        <span class="hidden sm:inline">Buka dashboard</span>
                    </a>
                @else
                    <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-3 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:px-4" href="{{ route('login') }}">Masuk</a>
                @endauth

                <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-xl border border-ak-line px-2 text-sm font-medium text-ak-navy transition-colors hover:bg-ak-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:px-3 lg:hidden" id="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-mobile">
                    <span class="sr-only sm:not-sr-only" id="menu-label">Menu</span>
                    <x-icon name="menu" class="size-4" id="menu-icon-open" />
                    <x-icon name="x" class="hidden size-4" id="menu-icon-close" />
                </button>
            </div>
        </div>

        <div class="border-t border-ak-line bg-ak-surface/95 backdrop-blur-md lg:hidden" id="menu-mobile" hidden>
            <nav class="mx-auto grid w-full max-w-7xl gap-1 px-4 py-3 sm:px-6" aria-label="Navigasi utama seluler">
                <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#beranda">Beranda</a>
                <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#fitur">Fitur</a>
                <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#materi">Materi</a>
                <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#panduan">Panduan</a>
            </nav>
        </div>

        <div class="ak-nav-progress-track" aria-hidden="true">
            <span class="ak-nav-progress-fill" data-ak-nav-progress></span>
        </div>
    </div>
</header>

<main class="relative z-10 min-w-0" id="konten">
    @php
        $orbitCircles = [
            [
                'image' => 'images/illustrations/hero-student-learning.webp',
                'alt' => 'Siswa sedang menulis di meja belajar dengan buku dan laptop.',
                'label' => 'Mode Standar',
                'size' => 'size-32 sm:size-40 lg:size-48',
                'badgePos' => '-left-2 sm:-left-4 top-1/2 -translate-y-1/2',
                'href' => '#materi',
                'fetchpriority' => 'high',
            ],
            [
                'image' => 'images/illustrations/digital-learning.png',
                'alt' => 'Siswa menggunakan perangkat digital untuk belajar.',
                'label' => 'Mode Sederhana',
                'size' => 'size-28 sm:size-36 lg:size-44',
                'badgePos' => '-left-3 sm:-left-5 bottom-1 sm:bottom-2',
                'href' => '#materi',
                'fetchpriority' => null,
            ],
            [
                'image' => 'images/illustrations/learning-books.png',
                'alt' => 'Buku-buku pelajaran yang tersusun untuk kegiatan belajar.',
                'label' => 'Audio (TTS)',
                'size' => 'size-24 sm:size-32 lg:size-36',
                'badgePos' => '-left-2 sm:-left-4 bottom-1 sm:bottom-2',
                'href' => '#materi',
                'fetchpriority' => null,
            ],
            [
                'image' => 'images/illustrations/student-collaboration.png',
                'alt' => 'Sekelompok siswa belajar bersama dan berdiskusi.',
                'label' => 'Visual & Video',
                'size' => 'size-28 sm:size-36 lg:size-44',
                'badgePos' => '-right-2 sm:-right-4 top-1/2 -translate-y-1/2',
                'href' => '#materi',
                'fetchpriority' => null,
            ],
            [
                'image' => 'images/illustrations/student-study.png',
                'alt' => 'Siswa memantau progres belajar dan materi tersimpan.',
                'label' => 'Progres & Bookmark',
                'size' => 'size-24 sm:size-32 lg:size-40',
                'badgePos' => '-right-2 sm:-right-4 top-1/2 -translate-y-1/2',
                'href' => '#fitur',
                'fetchpriority' => null,
            ],
            [
                'image' => 'images/illustrations/teacher-classroom.png',
                'alt' => 'Guru mendampingi kegiatan evaluasi kelas.',
                'label' => 'Evaluasi Kelas',
                'size' => 'size-24 sm:size-32 lg:size-36',
                'badgePos' => '-left-2 sm:-left-4 bottom-1 sm:bottom-2',
                'href' => '#fitur',
                'fetchpriority' => null,
            ],
        ];
    @endphp

    <section
        class="relative flex h-[760px] w-full min-w-0 max-w-full scroll-mt-20 flex-col items-center justify-center overflow-hidden border-b border-ak-line/80 px-4 py-10 sm:h-[700px] sm:py-12 lg:h-[760px]"
        id="beranda"
        aria-labelledby="hero-title"
        data-ak-orbit-hero
    >
        <div class="relative flex w-full max-w-7xl flex-1 items-center justify-center">
            <div
                class="relative z-30 mx-auto flex max-w-[330px] flex-col items-center px-4 text-center sm:max-w-[520px] lg:max-w-[620px]"
                data-ak-orbit-center
                style="opacity: 0; transform: scale(0.92) translateY(16px); pointer-events: none;"
            >
                <div class="mb-4 inline-flex items-center sm:mb-5">
                    <span class="rounded-full border border-ak-line bg-ak-surface/80 px-4 py-1 text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-teal-dark backdrop-blur-md sm:text-xs">
                        Ruang belajar digital sekolah
                    </span>
                </div>

                <h1 class="break-words text-3xl font-semibold leading-[1.08] tracking-[-0.035em] text-ak-navy sm:text-5xl lg:text-[3.5rem]" id="hero-title">
                    Belajar <span class="text-ak-highlight">inklusif</span>,<br>
                    sesuai caramu.
                </h1>

                <p class="mt-4 max-w-md break-words text-sm leading-6 text-ak-ink sm:mt-5 sm:text-base sm:leading-7">
                    Kelas, materi multi-format, dan peran guru serta siswa terhubung dalam satu ruang belajar lewat browser.
                </p>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3 sm:mt-7">
                    <a class="group inline-flex min-h-12 items-center gap-3 rounded-full bg-ak-navy pl-5 pr-2 py-1.5 text-sm font-semibold text-white shadow-lg shadow-ak-navy/15 transition-transform duration-200 hover:scale-[1.02] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">
                        <span>Masuk ke akun sekolah</span>
                        <span class="grid size-8 place-items-center rounded-full bg-ak-teal text-ak-navy transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true">
                            <x-icon name="arrow-right" class="size-4" />
                        </span>
                    </a>
                    <a class="inline-flex min-h-12 items-center justify-center rounded-full border border-ak-line bg-ak-surface/90 px-5 text-sm font-semibold text-ak-navy backdrop-blur-sm transition-colors hover:bg-ak-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#fitur">
                        Lihat fitur
                    </a>
                </div>
                <p class="mt-3 text-xs font-medium text-ak-muted">Akun dibuatkan oleh admin sekolah.</p>
            </div>

            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                @foreach ($orbitCircles as $index => $circle)
                    <button
                        type="button"
                        class="group pointer-events-auto absolute cursor-pointer rounded-full focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ak-brand"
                        data-ak-orbit-circle="{{ $index }}"
                        data-ak-orbit-href="{{ $circle['href'] }}"
                        aria-label="{{ $circle['label'] }}"
                    >
                        <div class="{{ $circle['size'] }} relative aspect-square overflow-hidden rounded-full border-4 border-ak-surface bg-ak-surface p-2.5 shadow-xl ring-1 ring-ak-line">
                            <img
                                src="{{ asset($circle['image']) }}"
                                alt="{{ $circle['alt'] }}"
                                class="size-full object-contain transition-transform duration-300 group-hover:scale-105"
                                @if ($circle['fetchpriority']) fetchpriority="{{ $circle['fetchpriority'] }}" @else loading="lazy" @endif
                            >
                        </div>
                        <div class="absolute {{ $circle['badgePos'] }} z-30 transition-opacity duration-200" data-ak-orbit-badge="{{ $index }}" style="opacity: 0;">
                            <span class="inline-block whitespace-nowrap rounded-full border border-ak-line bg-ak-surface/95 px-2.5 py-1 text-[10px] font-semibold text-ak-navy shadow-md backdrop-blur-sm sm:px-3 sm:text-[11px]">
                                {{ $circle['label'] }}
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    <script>
    (() => {
        const container = document.querySelector('[data-ak-orbit-hero]');
        if (!container) return;

        const centerEl = container.querySelector('[data-ak-orbit-center]');
        const circles = Array.from(container.querySelectorAll('[data-ak-orbit-circle]'));
        const badges = Array.from(container.querySelectorAll('[data-ak-orbit-badge]'));

        const DESKTOP_TARGETS = [
            { x: -460, y: -12, startScale: 1.32, endScale: 0.96 },
            { x: -255, y: -232, startScale: 0.72, endScale: 0.9 },
            { x: 268, y: -222, startScale: 0.72, endScale: 0.86 },
            { x: 460, y: 20, startScale: 0.72, endScale: 0.96 },
            { x: -240, y: 236, startScale: 0.72, endScale: 0.9 },
            { x: 268, y: 242, startScale: 0.72, endScale: 0.86 },
        ];

        const TABLET_TARGETS = [
            { x: -300, y: -12, startScale: 1.24, endScale: 0.82 },
            { x: -168, y: -206, startScale: 0.68, endScale: 0.78 },
            { x: 184, y: -196, startScale: 0.68, endScale: 0.74 },
            { x: 300, y: 18, startScale: 0.68, endScale: 0.82 },
            { x: -168, y: 218, startScale: 0.68, endScale: 0.78 },
            { x: 184, y: 224, startScale: 0.68, endScale: 0.74 },
        ];

        const MOBILE_TARGETS = [
            { x: -112, y: -252, startScale: 1.08, endScale: 0.56 },
            { x: 0, y: -294, startScale: 0.58, endScale: 0.54 },
            { x: 112, y: -252, startScale: 0.58, endScale: 0.52 },
            { x: 112, y: 254, startScale: 0.58, endScale: 0.56 },
            { x: -112, y: 254, startScale: 0.58, endScale: 0.54 },
            { x: 0, y: 296, startScale: 0.58, endScale: 0.52 },
        ];

        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let progress = prefersReduced ? 1 : 0;
        let containerWidth = container.clientWidth || window.innerWidth;
        let animFrameId = null;
        let startTimer = null;
        let hasStarted = prefersReduced;

        const render = () => {
            const p = progress;
            const targets = containerWidth >= 1024
                ? DESKTOP_TARGETS
                : containerWidth >= 640
                    ? TABLET_TARGETS
                    : MOBILE_TARGETS;

            if (centerEl) {
                const centerOpacity = p < 0.18 ? 0 : Math.min(1, (p - 0.18) / 0.57);
                centerEl.style.opacity = String(centerOpacity);
                centerEl.style.transform = `scale(${0.92 + p * 0.08}) translateY(${(1 - p) * 16}px)`;
                centerEl.style.pointerEvents = p > 0.4 ? 'auto' : 'none';
            }

            circles.forEach((circle, index) => {
                const isLead = index === 0;
                const cfg = targets[index] || targets[0];
                const currentX = cfg.x * p;
                const currentY = cfg.y * p;
                const currentScale = cfg.startScale + (cfg.endScale - cfg.startScale) * p;
                const opacity = isLead ? 1 : Math.min(1, Math.max(0, (p - 0.04) * 3.2));

                circle.style.transform = `translate3d(${currentX}px, ${currentY}px, 0) scale(${currentScale})`;
                circle.style.opacity = String(opacity);
                circle.style.visibility = isLead || p > 0.02 ? 'visible' : 'hidden';
                circle.style.zIndex = String(isLead && p < 0.4 ? 50 : 20 + index);
                circle.style.pointerEvents = p > 0.4 ? 'auto' : 'none';

                const badge = badges[index];
                if (badge) {
                    const threshold = index === 0 || index === 3 ? 0.15 : 0.2;
                    badge.style.opacity = String(Math.max(0, (p - threshold) / (1 - threshold)));
                }
            });
        };

        const playExpand = () => {
            if (hasStarted) return;
            hasStarted = true;
            const startTime = performance.now();
            const duration = 950;

            const step = (now) => {
                const t = Math.min(1, (now - startTime) / duration);
                progress = 1 - Math.pow(1 - t, 3);
                render();
                if (t < 1) {
                    animFrameId = window.requestAnimationFrame(step);
                } else {
                    animFrameId = null;
                }
            };
            animFrameId = window.requestAnimationFrame(step);
        };

        circles.forEach((circle) => {
            circle.addEventListener('click', () => {
                const href = circle.getAttribute('data-ak-orbit-href');
                const target = href ? document.querySelector(href) : null;
                target?.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth' });
            });
        });

        let resizeObserver = null;
        if ('ResizeObserver' in window) {
            resizeObserver = new ResizeObserver((entries) => {
                const entry = entries[0];
                if (entry) {
                    containerWidth = entry.contentRect.width;
                    render();
                }
            });
            resizeObserver.observe(container);
        }

        let introObserver = null;
        render();

        if (!prefersReduced) {
            if (document.documentElement.dataset.akIntroDone === '1') {
                startTimer = window.setTimeout(playExpand, 120);
            } else {
                introObserver = new MutationObserver(() => {
                    if (document.documentElement.dataset.akIntroDone === '1') {
                        introObserver?.disconnect();
                        startTimer = window.setTimeout(playExpand, 60);
                    }
                });
                introObserver.observe(document.documentElement, {
                    attributes: true,
                    attributeFilter: ['data-ak-intro-done'],
                });
                startTimer = window.setTimeout(playExpand, 1800);
            }
        }

        window.akOnCleanup?.(() => {
            if (animFrameId !== null) window.cancelAnimationFrame(animFrameId);
            window.clearTimeout(startTimer);
            resizeObserver?.disconnect();
            introObserver?.disconnect();
        });
    })();
    </script>

    <section class="mx-auto w-full max-w-7xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8 lg:py-24" id="fitur" aria-labelledby="fitur-title">
        <div class="grid gap-5 border-b border-ak-line pb-8 sm:grid-cols-[auto_1fr] sm:items-end sm:gap-8">
            <p class="text-sm font-semibold tabular-nums text-ak-teal-dark">01 / Cara belajar</p>
            <div class="max-w-3xl">
                <h2 class="text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="fitur-title">Yang bisa dilakukan di AksesKelas</h2>
                <p class="mt-3 text-base leading-7 text-ak-muted">Kelas yang jelas, materi dalam beragam format, dan akses yang mengikuti peran setiap pengguna.</p>
            </div>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-[1.15fr_0.85fr]">
            <article class="grid min-w-0 grid-cols-1 gap-6 border-b border-ak-line pb-7 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,0.68fr)] sm:items-center lg:gap-10">
                <div>
                    <p class="text-sm font-semibold text-ak-teal-dark">01.1</p>
                    <h3 class="mt-3 text-2xl font-semibold text-ak-navy">Materi dalam berbagai format</h3>
                    <p class="mt-3 max-w-lg text-base leading-7 text-ak-ink">Bacaan, tautan, PDF, gambar, dan video tersusun per mata pelajaran di kelas aktif. Siswa membukanya dari satu daftar materi.</p>
                    <a class="mt-5 inline-flex min-h-11 w-fit items-center gap-2 rounded-lg px-1 text-sm font-semibold text-ak-teal-dark hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#materi">Lihat format materi <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <img class="mx-auto h-auto w-full max-w-xs object-contain" src="{{ asset('images/illustrations/digital-learning.png') }}" alt="Siswa menggunakan perangkat digital untuk belajar." width="395" height="300" loading="lazy">
            </article>

            <div class="grid grid-cols-1 gap-6">
                <article class="grid gap-4 border-b border-ak-line pb-6 sm:grid-cols-[auto_1fr] sm:gap-6">
                    <p class="text-sm font-semibold tabular-nums text-ak-teal-dark">01.2</p>
                    <div>
                        <h3 class="text-lg font-semibold text-ak-navy">Kelas dan mata pelajaran</h3>
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Siswa melihat kelas aktif, tahun ajaran, wali kelas, dan mata pelajaran yang tersedia.</p>
                    </div>
                </article>
                <article class="grid gap-4 sm:grid-cols-[auto_1fr] sm:gap-6">
                    <p class="text-sm font-semibold tabular-nums text-ak-teal-dark">01.3</p>
                    <div>
                        <h3 class="text-lg font-semibold text-ak-navy">Akses sesuai peran</h3>
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Tampilan dan hak akses siswa, guru, serta admin sekolah dipisahkan sesuai perannya.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="scroll-mt-20 border-y border-ak-line/70 bg-ak-paper/55 py-14 backdrop-blur-[2px] lg:py-20" id="tentang" aria-labelledby="tentang-title">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[0.9fr_1.1fr] lg:items-end">
                <div><p class="text-sm font-semibold tabular-nums text-ak-teal-dark">02 / Dalam satu ruang</p><h2 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="tentang-title">Satu ruang belajar, tiga peran</h2></div>
                <p class="max-w-xl text-base leading-7 text-ak-muted">Guru menyiapkan materi, siswa memakainya di kelas, dan admin sekolah mengelola akun serta kelas. Semuanya memakai data yang sama.</p>
            </div>

            <div class="mt-9 grid grid-cols-1 gap-10 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-16">
                <img class="mx-auto h-auto w-full max-w-3xl object-contain" src="{{ asset('images/illustrations/student-collaboration.png') }}" alt="Sekelompok siswa belajar bersama dan berdiskusi." width="580" height="350" loading="lazy">
                <div class="divide-y divide-ak-line border-y border-ak-line">
                    <article class="py-6">
                        <p class="text-sm font-semibold text-ak-teal-dark">02.1 / Siswa</p>
                        <h3 class="mt-2 text-xl font-semibold text-ak-navy">Buka kelas dan materi</h3>
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Masuk dengan akun sekolah untuk melihat kelas aktif dan membaca materi yang diterbitkan guru.</p>
                        <a class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">Masuk sebagai siswa</a>
                    </article>
                    <article class="py-6">
                        <p class="text-sm font-semibold text-ak-teal-dark">02.2 / Guru dan admin</p>
                        <h3 class="mt-2 text-xl font-semibold text-ak-navy">Kelola materi, akun, dan kelas</h3>
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Guru menerbitkan materi untuk kelas yang diampu. Admin sekolah mengelola akun siswa, guru, kelas, dan mata pelajaran.</p>
                        <a class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line bg-white px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">Masuk sebagai guru</a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    @php
        $learningModes = [
            [
                'id' => 'standard',
                'number' => '01',
                'title' => 'Mode Standar',
                'description' => 'Penjelasan lengkap dalam bagian terstruktur, mulai dari tujuan, ringkasan, contoh, hingga latihan.',
                'tags' => ['8 BAGIAN EDITORIAL', 'PENJELASAN LENGKAP'],
                'ctaLabel' => 'Masuk & mulai belajar',
                'ctaHref' => route('login'),
            ],
            [
                'id' => 'simplified',
                'number' => '02',
                'title' => 'Mode Sederhana',
                'description' => 'Bahasa yang lebih ringkas dan mudah diikuti sambil tetap menjaga tujuan pembelajaran.',
                'tags' => ['BAHASA RINGKAS', 'RAMAH KOGNITIF'],
                'ctaLabel' => 'Masuk & mulai belajar',
                'ctaHref' => route('login'),
            ],
            [
                'id' => 'audio',
                'number' => '03',
                'title' => 'Mode Audio (TTS)',
                'description' => 'Dengarkan bacaan materi dengan kontrol putar, jeda, lanjutkan, ulangi, dan pengatur kecepatan.',
                'tags' => ['SUARA NEURAL ID', 'KONTROL KECEPATAN'],
                'ctaLabel' => 'Masuk & mulai belajar',
                'ctaHref' => route('login'),
            ],
            [
                'id' => 'visual',
                'number' => '04',
                'title' => 'Mode Visual & Video',
                'description' => 'Tampilkan gambar pendukung, dokumen PDF, tautan referensi, serta video pembelajaran.',
                'tags' => ['PDF & ILUSTRASI', 'VIDEO TERVERIFIKASI'],
                'ctaLabel' => 'Masuk & mulai belajar',
                'ctaHref' => route('login'),
            ],
            [
                'id' => 'engagement',
                'number' => '05',
                'title' => 'Bookmark, Progres & Evaluasi',
                'description' => 'Simpan materi penting, pantau progres belajar kelas, dan kerjakan tugas atau evaluasi.',
                'tags' => ['SIMPAN MATERI', 'PROGRES & TUGAS'],
                'ctaLabel' => 'Masuk & mulai belajar',
                'ctaHref' => route('login'),
            ],
        ];
    @endphp

    <section
        class="relative w-full scroll-mt-20 overflow-hidden border-y border-ak-line/70 bg-ak-paper/55 py-14 text-ak-ink backdrop-blur-[2px] transition-colors duration-300 sm:py-20 lg:py-24"
        id="materi"
        aria-labelledby="materi-title"
        tabindex="0"
        data-ak-dome-section
    >
        <p class="sr-only" role="status" aria-live="polite" data-ak-dome-live></p>

        <div class="mx-auto mb-8 max-w-4xl px-6 text-center sm:mb-10">
            <div class="mb-3.5 inline-flex items-center justify-center gap-2.5">
                <svg aria-hidden="true" class="size-2.5 text-ak-teal-dark" viewBox="0 0 10 10" fill="currentColor">
                    <circle cx="2.5" cy="1.5" r="0.85" />
                    <circle cx="4.8" cy="3.2" r="0.85" />
                    <circle cx="7" cy="5" r="0.85" />
                    <circle cx="4.8" cy="6.8" r="0.85" />
                    <circle cx="2.5" cy="8.5" r="0.85" />
                </svg>
                <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ak-teal-dark">
                    03 / Materi &amp; mode belajar
                </span>
                <svg aria-hidden="true" class="size-2.5 text-ak-teal-dark" viewBox="0 0 10 10" fill="currentColor">
                    <circle cx="7.5" cy="1.5" r="0.85" />
                    <circle cx="5.2" cy="3.2" r="0.85" />
                    <circle cx="3" cy="5" r="0.85" />
                    <circle cx="5.2" cy="6.8" r="0.85" />
                    <circle cx="7.5" cy="8.5" r="0.85" />
                </svg>
            </div>

            <h2 class="text-3xl font-semibold leading-[1.08] tracking-[-0.03em] text-ak-navy sm:text-[42px] lg:text-[48px]" id="materi-title">
                Satu materi, empat cara belajar
            </h2>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-ak-muted sm:text-base">
                Guru menyiapkan materi dalam format bacaan, tautan, dokumen PDF, gambar, atau video. Siswa memilih mode belajar yang paling nyaman.
            </p>
        </div>

        <div
            class="relative mx-auto w-full max-w-[1360px] shrink-0 touch-pan-y select-none"
            data-ak-dome-stage
            style="height: 468px; min-height: 468px;"
        >
            <div
                aria-hidden="true"
                class="pointer-events-none absolute left-1/2 z-20 -translate-x-1/2 text-[10px] font-semibold uppercase tracking-[0.16em] text-ak-muted"
                data-ak-dome-apex-label
                style="top: 15px;"
            >
                Mode
            </div>

            <svg aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 size-full overflow-hidden" fill="none">
                <defs>
                    <linearGradient id="ak-dome-grad-light" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#dcecff" stop-opacity="0.92" />
                        <stop offset="58%" stop-color="#e8f3ff" stop-opacity="0.65" />
                        <stop offset="94%" stop-color="#ebf5fe" stop-opacity="0" />
                    </linearGradient>
                    <linearGradient id="ak-dome-grad-dark" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#152440" stop-opacity="0.95" />
                        <stop offset="60%" stop-color="#111d34" stop-opacity="0.55" />
                        <stop offset="95%" stop-color="#0b1220" stop-opacity="0" />
                    </linearGradient>
                    <linearGradient id="ak-dome-rim-mask-grad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#ffffff" stop-opacity="1" />
                        <stop offset="68%" stop-color="#ffffff" stop-opacity="0.85" />
                        <stop offset="96%" stop-color="#ffffff" stop-opacity="0" />
                    </linearGradient>
                    <mask id="ak-dome-fade-mask">
                        <rect width="100%" height="100%" fill="url(#ak-dome-rim-mask-grad)" />
                    </mask>
                </defs>

                <path data-ak-dome-fill-light fill="url(#ak-dome-grad-light)" class="ak-dome-fill-light" />
                <path data-ak-dome-fill-dark fill="url(#ak-dome-grad-dark)" class="ak-dome-fill-dark" />

                <g mask="url(#ak-dome-fade-mask)">
                    <path data-ak-dome-outer-arc stroke="var(--color-ak-line)" stroke-width="1.5" />
                    <path data-ak-dome-inner-arc class="ak-dome-bevel" stroke-width="1.5" />
                </g>
            </svg>

            <div class="pointer-events-none absolute inset-0 z-20">
                @foreach ($learningModes as $index => $mode)
                    <button
                        type="button"
                        class="absolute left-0 top-0 flex items-center justify-center rounded-[11px] text-sm font-semibold tabular-nums transition-colors duration-200 touch-manipulation will-change-transform focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ak-brand sm:text-[15px]"
                        data-ak-dome-tile="{{ $index }}"
                        aria-label="Mode {{ $mode['number'] }}: {{ $mode['title'] }}"
                        @if ($index === 0) aria-current="step" @endif
                    >
                        {{ $mode['number'] }}
                    </button>
                @endforeach
            </div>

            <div
                class="pointer-events-none relative z-10 mx-auto flex max-w-md flex-col items-center px-6 text-center"
                data-ak-dome-copy-wrap
                style="padding-top: 168px;"
            >
                <div class="ak-dome-copy pointer-events-auto flex w-full flex-col items-center" data-ak-dome-copy>
                    <h3 class="text-2xl font-semibold leading-tight tracking-[-0.025em] text-ak-navy sm:text-[28px] lg:text-[31px]" data-ak-dome-title>
                        {{ $learningModes[0]['title'] }}
                    </h3>
                    <p class="mt-2.5 max-w-[340px] text-sm leading-6 text-ak-muted sm:text-[15px]" data-ak-dome-desc>
                        {{ $learningModes[0]['description'] }}
                    </p>
                    <div class="my-6 flex w-full max-w-[360px] items-center justify-center gap-2.5 border-y border-dashed border-ak-line py-3.5 text-[10.5px] font-semibold uppercase tracking-[0.12em] text-ak-teal-dark sm:my-7 sm:text-[11px]">
                        <span data-ak-dome-tag-0>{{ $learningModes[0]['tags'][0] }}</span>
                        <span aria-hidden="true" class="text-ak-muted">•</span>
                        <span data-ak-dome-tag-1>{{ $learningModes[0]['tags'][1] }}</span>
                    </div>
                    <a
                        href="{{ $learningModes[0]['ctaHref'] }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-[11px] bg-ak-brand px-7 py-2.5 text-sm font-semibold text-white shadow-lg shadow-ak-brand/25 transition-all duration-200 hover:bg-ak-brand-dark active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                        data-ak-dome-cta
                    >
                        {{ $learningModes[0]['ctaLabel'] }}
                    </a>
                </div>
            </div>
        </div>

        <div class="relative z-20 mt-4 flex flex-col items-center sm:mt-6">
            <div class="mb-2.5 text-xs font-semibold tracking-[0.1em] tabular-nums text-ak-muted" data-ak-dome-counter>
                01/05
            </div>
            <nav aria-label="Pilih mode belajar" class="flex items-center gap-1.5">
                @foreach ($learningModes as $index => $mode)
                    <button
                        type="button"
                        class="flex size-8 items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                        data-ak-dome-dot="{{ $index }}"
                        aria-label="Pilih mode {{ $mode['number'] }}: {{ $mode['title'] }}"
                        @if ($index === 0) aria-current="step" @endif
                    >
                        <span class="block size-2.5 rounded-full transition-all duration-300" data-ak-dome-dot-inner="{{ $index }}"></span>
                    </button>
                @endforeach
            </nav>
        </div>
    </section>

    <script>
    (() => {
        const section = document.querySelector('[data-ak-dome-section]');
        const stage = section?.querySelector('[data-ak-dome-stage]');
        if (!section || !stage) return;

        const steps = @json($learningModes);
        const total = steps.length;
        const formattedTotal = String(total).padStart(2, '0');

        const fillLight = stage.querySelector('[data-ak-dome-fill-light]');
        const fillDark = stage.querySelector('[data-ak-dome-fill-dark]');
        const outerArc = stage.querySelector('[data-ak-dome-outer-arc]');
        const innerArc = stage.querySelector('[data-ak-dome-inner-arc]');
        const apexLabel = stage.querySelector('[data-ak-dome-apex-label]');
        const copyWrap = stage.querySelector('[data-ak-dome-copy-wrap]');
        const copyEl = stage.querySelector('[data-ak-dome-copy]');
        const titleEl = stage.querySelector('[data-ak-dome-title]');
        const descEl = stage.querySelector('[data-ak-dome-desc]');
        const tag0El = stage.querySelector('[data-ak-dome-tag-0]');
        const tag1El = stage.querySelector('[data-ak-dome-tag-1]');
        const ctaEl = stage.querySelector('[data-ak-dome-cta]');
        const counterEl = section.querySelector('[data-ak-dome-counter]');
        const liveEl = section.querySelector('[data-ak-dome-live]');
        const tiles = Array.from(stage.querySelectorAll('[data-ak-dome-tile]'));
        const dots = Array.from(section.querySelectorAll('[data-ak-dome-dot]'));
        const dotInners = Array.from(section.querySelectorAll('[data-ak-dome-dot-inner]'));

        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let activeIndex = 0;
        let animatedIndex = 0;
        let stageWidth = stage.clientWidth || window.innerWidth;
        let rafId = null;
        let copyTimer = null;

        const getMetrics = () => {
            const w = Math.max(320, stageWidth);
            if (w < 640) {
                const radius = Math.max(235, Math.round(w * 0.66));
                const apexY = 52;
                return { width: w, radius, apexY, centerX: w / 2, centerY: apexY + radius, stageHeight: 424, angleStepDeg: 33, tileSize: 42 };
            }
            if (w < 1024) {
                const radius = Math.round(w * 0.48);
                const apexY = 58;
                return { width: w, radius, apexY, centerX: w / 2, centerY: apexY + radius, stageHeight: 452, angleStepDeg: 40, tileSize: 46 };
            }
            const radius = Math.min(570, Math.round(w * 0.415));
            const apexY = 62;
            return { width: w, radius, apexY, centerX: w / 2, centerY: apexY + radius, stageHeight: Math.round(Math.max(468, radius * 0.84 + apexY)), angleStepDeg: 44, tileSize: 50 };
        };

        const arcPath = (cx, cy, r, deg, close) => {
            const start = (-deg * Math.PI) / 180;
            const end = (deg * Math.PI) / 180;
            const x1 = cx + r * Math.sin(start);
            const y1 = cy - r * Math.cos(start);
            const x2 = cx + r * Math.sin(end);
            const y2 = cy - r * Math.cos(end);
            return `M ${x1.toFixed(1)} ${y1.toFixed(1)} A ${r} ${r} 0 0 1 ${x2.toFixed(1)} ${y2.toFixed(1)}${close ? ' Z' : ''}`;
        };

        const renderGeometry = () => {
            const m = getMetrics();
            stage.style.height = `${m.stageHeight}px`;
            stage.style.minHeight = `${m.stageHeight}px`;
            if (apexLabel) {
                apexLabel.style.top = `${Math.max(4, m.apexY - m.tileSize / 2 - 22)}px`;
            }
            if (copyWrap) {
                copyWrap.style.paddingTop = `${m.apexY + m.tileSize / 2 + (stageWidth < 640 ? 44 : 78)}px`;
            }

            const fillD = arcPath(m.centerX, m.centerY, m.radius, 84, true);
            const outerD = arcPath(m.centerX, m.centerY, m.radius, 82, false);
            const innerD = arcPath(m.centerX, m.centerY, Math.max(40, m.radius - 7), 82, false);
            fillLight?.setAttribute('d', fillD);
            fillDark?.setAttribute('d', fillD);
            outerArc?.setAttribute('d', outerD);
            innerArc?.setAttribute('d', innerD);

            const half = m.tileSize / 2;
            tiles.forEach((tile, index) => {
                const slotOffset = index - animatedIndex;
                const angleDeg = slotOffset * m.angleStepDeg;
                const absAngle = Math.abs(angleDeg);
                const rad = (angleDeg * Math.PI) / 180;
                const x = m.centerX + m.radius * Math.sin(rad);
                const y = m.centerY - m.radius * Math.cos(rad);
                let opacity = 1;
                if (absAngle > 54) {
                    opacity = Math.max(0, 1 - (absAngle - 54) / 22);
                }
                const isSelected = index === activeIndex;
                const isInteractive = absAngle <= 68 && opacity > 0.15;

                tile.style.width = `${m.tileSize}px`;
                tile.style.height = `${m.tileSize}px`;
                tile.style.transform = `translate3d(${(x - half).toFixed(1)}px, ${(y - half).toFixed(1)}px, 0) rotate(${angleDeg.toFixed(2)}deg)`;
                tile.style.opacity = opacity.toFixed(3);
                tile.style.zIndex = String(isSelected ? 30 : 20 - Math.round(absAngle / 10));
                tile.style.pointerEvents = isInteractive ? 'auto' : 'none';
                tile.tabIndex = isInteractive ? 0 : -1;

                tile.className = isSelected
                    ? 'absolute left-0 top-0 flex items-center justify-center rounded-[11px] bg-ak-brand text-sm font-semibold tabular-nums text-white border border-ak-brand-dark shadow-lg shadow-ak-brand/35 transition-colors duration-200 touch-manipulation will-change-transform focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ak-brand sm:text-[15px] cursor-default'
                    : 'absolute left-0 top-0 flex items-center justify-center rounded-[11px] bg-ak-surface text-sm font-semibold tabular-nums text-ak-muted border border-ak-line shadow-md hover:border-ak-brand/50 hover:text-ak-navy transition-colors duration-200 touch-manipulation will-change-transform focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ak-brand sm:text-[15px] cursor-pointer';

                if (isSelected) {
                    tile.setAttribute('aria-current', 'step');
                } else {
                    tile.removeAttribute('aria-current');
                }
            });
        };

        const renderDotsAndCopy = (animateCopy = false) => {
            const item = steps[activeIndex] || steps[0];
            if (counterEl) counterEl.textContent = `${item.number}/${formattedTotal}`;

            dots.forEach((dot, idx) => {
                const selected = idx === activeIndex;
                if (selected) {
                    dot.setAttribute('aria-current', 'step');
                } else {
                    dot.removeAttribute('aria-current');
                }
                const inner = dotInners[idx];
                if (inner) {
                    inner.className = selected
                        ? 'block size-2.5 rounded-full bg-ak-brand scale-110 transition-all duration-300'
                        : 'block size-2.5 rounded-full bg-ak-line hover:bg-ak-muted transition-all duration-300';
                }
            });

            const updateContent = () => {
                if (titleEl) titleEl.textContent = item.title;
                if (descEl) descEl.textContent = item.description;
                if (tag0El) tag0El.textContent = item.tags[0];
                if (tag1El) tag1El.textContent = item.tags[1];
                if (ctaEl) {
                    ctaEl.textContent = item.ctaLabel;
                    ctaEl.setAttribute('href', item.ctaHref);
                }
            };

            if (!animateCopy || prefersReduced || !copyEl) {
                updateContent();
                return;
            }

            window.clearTimeout(copyTimer);
            copyEl.classList.add('is-switching');
            copyTimer = window.setTimeout(() => {
                updateContent();
                copyEl.classList.remove('is-switching');
            }, 130);
        };

        const tickDial = () => {
            const diff = activeIndex - animatedIndex;
            if (prefersReduced || Math.abs(diff) <= 0.0015) {
                animatedIndex = activeIndex;
                renderGeometry();
                rafId = null;
                return;
            }
            animatedIndex += diff * 0.14;
            renderGeometry();
            rafId = window.requestAnimationFrame(tickDial);
        };

        const selectStep = (nextIndex) => {
            const clamped = Math.max(0, Math.min(total - 1, nextIndex));
            if (clamped === activeIndex) return;
            activeIndex = clamped;
            const item = steps[clamped];
            if (liveEl && item) {
                liveEl.textContent = `Mode ${item.number} dari ${formattedTotal}: ${item.title}`;
            }
            renderDotsAndCopy(true);
            if (rafId === null) {
                rafId = window.requestAnimationFrame(tickDial);
            }
        };

        tiles.forEach((tile, index) => tile.addEventListener('click', () => selectStep(index)));
        dots.forEach((dot, index) => dot.addEventListener('click', () => selectStep(index)));

        const handleKeyDown = (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                selectStep(activeIndex - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                selectStep(activeIndex + 1);
            }
        };
        section.addEventListener('keydown', handleKeyDown);

        let ptrId = null;
        let startX = 0;
        let startY = 0;
        const handlePointerDown = (event) => {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            if (event.target.closest('button, a')) return;
            ptrId = event.pointerId;
            startX = event.clientX;
            startY = event.clientY;
        };
        const handlePointerUp = (event) => {
            if (ptrId === null || event.pointerId !== ptrId) return;
            ptrId = null;
            const dx = event.clientX - startX;
            const dy = event.clientY - startY;
            if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy) * 1.2) {
                selectStep(dx > 0 ? activeIndex - 1 : activeIndex + 1);
            }
        };
        stage.addEventListener('pointerdown', handlePointerDown);
        stage.addEventListener('pointerup', handlePointerUp);

        let resizeObserver = null;
        if ('ResizeObserver' in window) {
            resizeObserver = new ResizeObserver((entries) => {
                const entry = entries[0];
                if (entry) {
                    stageWidth = entry.contentRect.width;
                    renderGeometry();
                }
            });
            resizeObserver.observe(stage);
        }

        renderGeometry();
        renderDotsAndCopy(false);

        window.akOnCleanup?.(() => {
            if (rafId !== null) window.cancelAnimationFrame(rafId);
            window.clearTimeout(copyTimer);
            resizeObserver?.disconnect();
            section.removeEventListener('keydown', handleKeyDown);
            stage.removeEventListener('pointerdown', handlePointerDown);
            stage.removeEventListener('pointerup', handlePointerUp);
        });
    })();
    </script>

    <section class="mx-auto w-full max-w-7xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8 lg:py-24" id="panduan" aria-labelledby="panduan-title">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
            <div>
                <p class="text-sm font-semibold tabular-nums text-ak-teal-dark">04 / Akses</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="panduan-title">Mulai dengan akun sekolah</h2>
                <p class="mt-3 max-w-md text-base leading-7 text-ak-muted">Tidak ada pendaftaran mandiri. Akun sekolah dibuatkan oleh admin, lalu dipakai untuk masuk.</p>
                <a class="mt-6 inline-flex min-h-12 items-center justify-center rounded-xl bg-ak-brand px-5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">Masuk ke AksesKelas</a>
            </div>
            <ol class="grid gap-6">
                <li class="flex gap-4 border-b border-ak-line pb-6">
                    <span class="text-2xl font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">01</span>
                    <div>
                        <h3 class="text-lg font-semibold text-ak-navy">Masuk dengan akun sekolah</h3>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Gunakan email dan kata sandi yang diberikan admin sekolah.</p>
                    </div>
                </li>
                <li class="flex gap-4 border-b border-ak-line pb-6">
                    <span class="text-2xl font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">02</span>
                    <div>
                        <h3 class="text-lg font-semibold text-ak-navy">Buka kelas aktif</h3>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Halaman kelas menampilkan tahun ajaran, wali kelas, dan mata pelajaran.</p>
                    </div>
                </li>
                <li class="flex gap-4">
                    <span class="text-2xl font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">03</span>
                    <div>
                        <h3 class="text-lg font-semibold text-ak-navy">Pilih materi</h3>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Daftar materi bisa disaring per mata pelajaran, lalu dibuka sesuai formatnya.</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>
</main>

<footer class="relative z-10 bg-ak-navy text-white">
    <div class="mx-auto w-full max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-8 md:flex-row md:items-start md:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="grid size-10 place-items-center rounded-xl bg-white/10 text-ak-teal" aria-hidden="true"><x-icon name="book-open" class="size-5" /></span>
                    <span class="font-semibold tracking-tight">AksesKelas</span>
                </div>
                <p class="mt-3 max-w-sm text-sm leading-6 text-blue-100">Ruang belajar digital untuk siswa, guru, dan admin sekolah.</p>
            </div>
            <nav class="flex flex-wrap gap-x-6 gap-y-2" aria-label="Navigasi footer">
                <a class="flex min-h-11 items-center text-sm font-medium text-white hover:text-ak-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="#beranda">Beranda</a>
                <a class="flex min-h-11 items-center text-sm font-medium text-white hover:text-ak-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="#fitur">Fitur</a>
                <a class="flex min-h-11 items-center text-sm font-medium text-white hover:text-ak-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="#materi">Materi</a>
                <a class="flex min-h-11 items-center text-sm font-medium text-white hover:text-ak-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="#panduan">Panduan</a>
                <a class="flex min-h-11 items-center text-sm font-medium text-white hover:text-ak-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="{{ route('login') }}">Masuk</a>
            </nav>
        </div>
        <div class="mt-10 border-t border-white/15 pt-6">
            <p class="text-sm text-blue-100">AksesKelas. Ruang belajar digital untuk sekolah.</p>
        </div>
    </div>
</footer>

<script>
(() => {
    const toggle = document.getElementById('menu-toggle');
    const panel = document.getElementById('menu-mobile');
    const label = document.getElementById('menu-label');
    const openIcon = document.getElementById('menu-icon-open');
    const closeIcon = document.getElementById('menu-icon-close');

    if (!toggle || !panel) {
        return;
    }

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        label.textContent = open ? 'Tutup' : 'Menu';
        openIcon.classList.toggle('hidden', open);
        closeIcon.classList.toggle('hidden', !open);
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    const handleEscape = (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    };
    document.addEventListener('keydown', handleEscape);
    window.akOnCleanup?.(() => document.removeEventListener('keydown', handleEscape));
})();
</script>
</body>
</html>
