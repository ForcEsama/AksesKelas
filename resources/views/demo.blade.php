<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo Pameran | AksesKelas</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo/akseskelas-icon.png') }}">
    <meta name="description" content="Halaman akses cepat demo Website dan aplikasi Android AksesKelas untuk pengunjung pameran.">
    <x-theme-init />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen bg-transparent text-ak-ink antialiased">
<div class="ak-home-grid-bg" data-ak-home-grid-bg aria-hidden="true">
    <div class="ak-home-grid-bg__glow"></div>
    <div class="ak-home-grid-bg__lines"></div>
    <div class="ak-home-grid-bg__spotlight"></div>
</div>
@include('components.lucide-sprite')

<a class="sr-only rounded-md bg-ak-surface px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#konten-demo">Lewati ke konten utama</a>

<header class="ak-nav-shell z-40" data-ak-navbar>
    <div class="ak-nav-bar">
        <div class="mx-auto flex min-h-16 w-full max-w-5xl min-w-0 items-center justify-between gap-2 px-4 sm:gap-4 sm:px-6 lg:px-8">
            <a class="flex min-h-11 min-w-0 shrink items-center rounded-lg no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('home') }}" aria-label="AksesKelas, beranda">
                <x-brand-logo />
            </a>

            <div class="flex shrink-0 items-center gap-2">
                <a class="hidden min-h-11 items-center rounded-xl px-3.5 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:inline-flex" href="{{ route('home') }}">
                    Beranda
                </a>
                <x-theme-toggle />
                <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-3.5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:px-4" href="{{ route('login') }}">
                    Masuk
                </a>
            </div>
        </div>
    </div>
</header>

<main id="konten-demo" class="relative z-10 mx-auto w-full max-w-5xl px-4 pb-16 pt-8 sm:px-6 sm:pt-12 lg:px-8">
    <section class="border-b border-ak-line pb-10 sm:pb-12" aria-labelledby="demo-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.14em] text-ak-teal-dark">
                <span class="inline-block h-px w-5 bg-ak-teal" aria-hidden="true"></span>
                01 / Akses Cepat Pameran
            </p>
            <span class="inline-flex items-center gap-2 rounded-full border border-ak-line bg-ak-surface px-3 py-1 text-xs font-semibold text-ak-navy">
                <span class="h-2 w-2 rounded-full bg-ak-teal" aria-hidden="true"></span>
                SMP Kurikulum Merdeka Fase D
            </span>
        </div>

        <h1 id="demo-heading" class="mt-4 max-w-3xl text-3xl font-extrabold leading-[1.12] tracking-tight text-ak-navy sm:text-5xl">
            Coba AksesKelas langsung dari perangkat Anda.
        </h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-ak-muted sm:text-base">
            Ruang belajar digital inklusif dengan alur 10 pertemuan progresif hingga UTS &amp; UAS, mode baca sederhana, audio teks, evaluasi terstruktur, dan pemantauan progres belajar.
        </p>

        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            <article class="flex flex-col justify-between rounded-2xl border border-ak-line bg-ak-surface p-5 shadow-xs sm:p-6">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-ak-brand-soft text-ak-brand" aria-hidden="true">
                            <x-icon name="book-open" class="size-5" />
                        </span>
                        <span class="rounded-full bg-ak-brand-soft px-2.5 py-1 text-[11px] font-semibold text-ak-brand">
                            Tanpa instalasi
                        </span>
                    </div>
                    <h2 class="mt-4 text-lg font-bold tracking-tight text-ak-navy">
                        Demo Website
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-ak-muted">
                        Buka langsung lewat browser HP atau laptop untuk mencoba alur belajar siswa, materi 10 pertemuan, evaluasi, dan mode aksesibilitas.
                    </p>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-11 flex-1 items-center justify-between gap-2 rounded-xl bg-ak-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                    >
                        <span>Buka Demo Website</span>
                        <x-icon name="arrow-right" class="size-4 shrink-0" />
                    </a>
                </div>
            </article>

            <article class="flex flex-col justify-between rounded-2xl border border-ak-line bg-ak-surface p-5 shadow-xs sm:p-6">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-ak-teal-soft text-ak-teal-dark" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="2" width="14" height="20" rx="2" ry="2" />
                                <line x1="12" y1="18" x2="12.01" y2="18" />
                            </svg>
                        </span>
                        <span class="rounded-full bg-ak-teal-soft px-2.5 py-1 text-[11px] font-semibold text-ak-teal-dark">
                            Android APK
                        </span>
                    </div>
                    <h2 class="mt-4 text-lg font-bold tracking-tight text-ak-navy">
                        Aplikasi Mobile Android
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-ak-muted">
                        Pasang aplikasi Flutter AksesKelas di ponsel Android untuk mencoba pengalaman mobile native beserta simpan materi offline.
                    </p>
                </div>

                <div class="mt-6">
                    @if (filled($apkDownloadUrl))
                        <a
                            href="{{ $apkDownloadUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 w-full items-center justify-between gap-2 rounded-xl border border-ak-line bg-ak-brand-soft px-4 py-2.5 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                        >
                            <span>Unduh APK Android</span>
                            <x-icon name="external-link" class="size-4 shrink-0" />
                        </a>
                    @else
                        <div
                            class="inline-flex min-h-11 w-full items-center justify-between gap-2 rounded-xl border border-dashed border-ak-line bg-ak-paper/70 px-4 py-2.5 text-sm font-medium text-ak-muted"
                            role="status"
                        >
                            <span>APK Android tersedia di stan pameran</span>
                            <x-icon name="info" class="size-4 shrink-0" />
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </section>

    <section class="mt-10 sm:mt-12" aria-labelledby="demo-steps-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.14em] text-ak-teal-dark">
                    <span class="inline-block h-px w-5 bg-ak-teal" aria-hidden="true"></span>
                    02 / Panduan Uji 2 Menit
                </p>
                <h2 id="demo-steps-heading" class="mt-2 text-2xl font-bold tracking-tight text-ak-navy">
                    Alur yang disarankan saat mencoba demo
                </h2>
            </div>

            <a
                href="{{ route('login') }}"
                class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-ak-brand underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
            >
                <span>Langsung ke halaman masuk</span>
                <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>

        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            <li class="rounded-2xl border border-ak-line bg-ak-surface p-5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-ak-brand-soft font-mono text-xs font-bold text-ak-brand">
                    01
                </span>
                <h3 class="mt-4 text-base font-bold text-ak-navy">
                    Masuk sebagai siswa demo
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-ak-muted">
                    @if (filled($demoStudentEmail))
                        Gunakan email
                        <code class="rounded-md border border-ak-line bg-ak-paper px-1.5 py-0.5 font-mono text-xs font-semibold text-ak-navy">{{ $demoStudentEmail }}</code>
                        dengan kata sandi pada kartu panduan di stan pameran.
                    @else
                        Gunakan akun siswa demo yang tertera pada kartu panduan di stan pameran.
                    @endif
                </p>
            </li>

            <li class="rounded-2xl border border-ak-line bg-ak-surface p-5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-ak-teal-soft font-mono text-xs font-bold text-ak-teal-dark">
                    02
                </span>
                <h3 class="mt-4 text-base font-bold text-ak-navy">
                    Jelajahi Materi 10 Pertemuan
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-ak-muted">
                    Buka menu Materi &amp; Evaluasi di Kelas VII B untuk melihat alur progresif Pertemuan 01 hingga UTS (P05) dan UAS (P10), lengkap dengan video pembelajaran.
                </p>
            </li>

            <li class="rounded-2xl border border-ak-line bg-ak-surface p-5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-ak-brand-soft font-mono text-xs font-bold text-ak-brand">
                    03
                </span>
                <h3 class="mt-4 text-base font-bold text-ak-navy">
                    Uji Progres &amp; Aksesibilitas
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-ak-muted">
                    Pantau diagram capaian belajar per mata pelajaran dan coba mode gelap, mode baca sederhana, serta pengaturan ramah disleksia.
                </p>
            </li>
        </ol>
    </section>

    <footer class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-ak-line pt-6 text-xs text-ak-muted">
        <span>AksesKelas &middot; LMS Inklusif SMP Fase D</span>
        <div class="flex items-center gap-4">
            <a href="{{ route('home') }}" class="font-medium text-ak-ink hover:text-ak-brand hover:underline">Beranda</a>
            <a href="{{ route('login') }}" class="font-semibold text-ak-brand hover:underline">Buka Halaman Masuk</a>
        </div>
    </footer>
</main>
</body>
</html>
