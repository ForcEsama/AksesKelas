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
<div class="ak-home-grid-bg" aria-hidden="true">
    <div class="ak-home-grid-bg__glow"></div>
    <div class="ak-home-grid-bg__lines"></div>
</div>

<main class="relative z-10 mx-auto flex min-h-screen w-full max-w-2xl flex-col justify-between px-4 py-8 sm:px-6 sm:py-12">
    <div>
        <header class="flex items-center justify-between gap-4 border-b border-ak-border/80 pb-5">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ak-accent">
                <img
                    src="{{ asset('images/logo/akseskelas-icon.png') }}"
                    alt="Logo AksesKelas"
                    class="h-8 w-8 rounded-lg object-contain select-none"
                    draggable="false"
                >
                <span class="text-base font-bold tracking-tight text-ak-ink">AksesKelas</span>
            </a>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-ak-border bg-ak-surface/90 px-3 py-1 text-xs font-semibold text-ak-muted">
                <span class="h-1.5 w-1.5 rounded-full bg-teal-600 dark:bg-teal-400" aria-hidden="true"></span>
                Demo Pameran
            </span>
        </header>

        <section class="mt-8 sm:mt-10" aria-labelledby="demo-heading">
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-teal-700 dark:text-teal-300">
                01 / Akses Cepat Pengunjung
            </p>
            <h1 id="demo-heading" class="mt-2.5 text-3xl font-bold tracking-tight text-ak-ink sm:text-4xl">
                Coba AksesKelas langsung dari perangkat Anda.
            </h1>
            <p class="mt-3 max-w-xl text-sm leading-relaxed text-ak-muted sm:text-base">
                Ruang belajar digital SMP Kurikulum Merdeka Fase D dengan alur 10 pertemuan progresif, mode baca adaptif, evaluasi terstruktur, dan pemantauan progres belajar.
            </p>

            <div class="mt-7 grid gap-3 sm:grid-cols-2">
                <a
                    href="{{ route('login') }}"
                    class="inline-flex min-h-12 items-center justify-between gap-3 rounded-xl bg-ak-accent px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-ak-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-accent"
                >
                    <span>Masuk Demo Website</span>
                    <span aria-hidden="true" class="text-base leading-none">&rarr;</span>
                </a>

                @if (filled($apkDownloadUrl))
                    <a
                        href="{{ $apkDownloadUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-12 items-center justify-between gap-3 rounded-xl border border-ak-border bg-ak-surface px-5 py-3.5 text-sm font-semibold text-ak-ink transition hover:border-ak-accent/50 hover:bg-ak-surface-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-accent"
                    >
                        <span>Unduh APK Android</span>
                        <span aria-hidden="true" class="text-base leading-none">&darr;</span>
                    </a>
                @else
                    <div
                        class="inline-flex min-h-12 items-center justify-between gap-3 rounded-xl border border-dashed border-ak-border bg-ak-surface/75 px-5 py-3.5 text-sm text-ak-muted"
                        role="status"
                    >
                        <span>APK Android tersedia di stan pameran</span>
                    </div>
                @endif
            </div>

            <div class="mt-3">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-ak-muted underline-offset-4 hover:text-ak-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-accent"
                >
                    Lihat halaman pengenalan AksesKelas terlebih dahulu
                </a>
            </div>
        </section>

        <section class="mt-9 rounded-2xl border border-ak-border bg-ak-surface/95 p-5 shadow-xs sm:p-6" aria-labelledby="demo-steps-heading">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-ak-muted">
                02 / Alur Demo 2 Menit
            </p>
            <h2 id="demo-steps-heading" class="mt-1.5 text-lg font-bold tracking-tight text-ak-ink">
                Yang bisa Anda uji sekarang
            </h2>

            <ol class="mt-4 space-y-3.5 text-sm text-ak-ink">
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-ak-accent/10 font-mono text-xs font-bold text-ak-accent">
                        01
                    </span>
                    <div>
                        <p class="font-semibold">Masuk sebagai siswa demo</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ak-muted">
                            @if (filled($demoStudentEmail))
                                Gunakan email <code class="rounded bg-ak-surface-soft px-1.5 py-0.5 font-mono text-ak-ink">{{ $demoStudentEmail }}</code> dengan kata sandi pada kartu demo di stan pameran.
                            @else
                                Gunakan akun siswa demo yang tertera pada kartu panduan di stan pameran.
                            @endif
                        </p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-ak-accent/10 font-mono text-xs font-bold text-ak-accent">
                        02
                    </span>
                    <div>
                        <p class="font-semibold">Buka Materi &amp; Evaluasi 10 Pertemuan</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ak-muted">
                            Pilih mata pelajaran di Kelas VII B untuk melihat alur progresif dari Pertemuan 01 hingga UTS (P05) dan UAS (P10), lengkap dengan video dan mode baca sederhana.
                        </p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-ak-accent/10 font-mono text-xs font-bold text-ak-accent">
                        03
                    </span>
                    <div>
                        <p class="font-semibold">Cek Progres Belajar &amp; Mode Aksesibilitas</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-ak-muted">
                            Lihat ringkasan capaian semester serta aktifkan mode gelap, ukuran huruf adaptif, atau mode disleksia sesuai kenyamanan baca.
                        </p>
                    </div>
                </li>
            </ol>
        </section>
    </div>

    <footer class="mt-10 flex flex-wrap items-center justify-between gap-2 border-t border-ak-border/80 pt-5 text-xs text-ak-muted">
        <span>AksesKelas &middot; LMS Inklusif SMP Fase D</span>
        <a href="{{ route('login') }}" class="font-semibold text-ak-accent hover:underline">
            Buka Halaman Masuk
        </a>
    </footer>
</main>
</body>
</html>
