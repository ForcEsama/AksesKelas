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
<body class="bg-ak-surface text-ak-ink">
@include('components.lucide-sprite')
<x-web-intro />
<a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#konten">Lewati ke konten utama</a>

<header class="sticky top-0 z-40 border-b border-ak-line bg-white/90 backdrop-blur-md">
    <div class="mx-auto flex min-h-16 w-full max-w-7xl min-w-0 items-center justify-between gap-2 px-4 sm:gap-4 sm:px-6 lg:px-8">
        <a class="flex min-h-11 min-w-0 shrink items-center rounded-lg no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('home') }}" aria-label="AksesKelas, beranda">
            <x-brand-logo />
        </a>

        <nav class="ml-6 hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#beranda">Beranda</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#fitur">Fitur</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#materi">Materi</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#panduan">Panduan</a>
        </nav>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <x-theme-toggle />
            @auth
                <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-3 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:px-4" href="{{ route('auth.success') }}">Buka dashboard</a>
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

    <div class="border-t border-ak-line bg-white lg:hidden" id="menu-mobile" hidden>
        <nav class="mx-auto grid w-full max-w-7xl gap-1 px-4 py-3 sm:px-6" aria-label="Navigasi utama seluler">
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#beranda">Beranda</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#fitur">Fitur</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#materi">Materi</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink hover:bg-ak-teal-soft hover:text-ak-teal-dark" href="#panduan">Panduan</a>
        </nav>
    </div>
</header>

<main class="min-w-0" id="konten">
    <section class="ak-bg-hero relative w-full min-w-0 max-w-full scroll-mt-20 overflow-hidden border-b border-ak-line" id="beranda" aria-labelledby="hero-title">
        <div class="mx-auto grid w-full max-w-7xl grid-cols-1 items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[0.92fr_1.08fr] lg:gap-14 lg:px-8 lg:py-20">
            <div class="min-w-0">
                <p class="mb-5 flex items-center gap-3 text-sm font-semibold text-ak-teal-dark"><span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span>Ruang belajar digital sekolah</p>
                <h1 class="max-w-2xl break-words text-4xl font-semibold leading-[1.08] tracking-tight text-ak-navy sm:text-5xl lg:text-6xl" id="hero-title">Belajar <span class="text-ak-highlight">inklusif</span>, sesuai caramu</h1>
                <p class="mt-6 max-w-xl break-words text-base leading-7 text-ak-ink sm:text-lg sm:leading-8">Kelas, materi, dan peran guru serta siswa terhubung dalam satu ruang belajar yang dibuka lewat browser.</p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a class="inline-flex min-h-12 items-center justify-center rounded-lg bg-ak-navy px-5 text-sm font-semibold text-white transition-colors hover:bg-[#0f1b3d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">Masuk ke akun sekolah</a>
                    <a class="inline-flex min-h-12 items-center justify-center rounded-lg border border-ak-line bg-white px-5 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#fitur">Lihat fitur</a>
                </div>
                <p class="mt-4 text-sm font-medium text-ak-muted">Akun dibuatkan oleh admin sekolah.</p>
            </div>

            <div class="min-w-0">
                <img class="mx-auto block h-auto w-full max-w-xl object-contain lg:ml-auto" src="{{ asset('images/illustrations/hero-student-learning.webp') }}" alt="Siswa sedang menulis di meja belajar dengan buku dan laptop." width="505" height="277" fetchpriority="high">
            </div>
        </div>
    </section>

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

    <section class="scroll-mt-20 bg-ak-paper py-14 lg:py-20" id="tentang" aria-labelledby="tentang-title">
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

    <section class="scroll-mt-20 bg-ak-teal-soft py-14 lg:py-20" id="materi" aria-labelledby="materi-title">
        <div class="mx-auto grid w-full max-w-7xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[0.85fr_1.15fr] lg:gap-12 lg:px-8">
            <div>
                <p class="text-sm font-semibold tabular-nums text-ak-teal-dark">03 / Materi &amp; mode belajar</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="materi-title">Satu materi, empat cara belajar</h2>
                <p class="mt-3 max-w-md text-base leading-7 text-ak-ink">Guru menyiapkan materi dalam format bacaan, tautan, dokumen PDF, gambar, atau video. Siswa membukanya lewat empat mode belajar inklusif sesuai kebutuhan.</p>
                <img class="mt-6 h-auto w-full max-w-sm object-contain" src="{{ asset('images/illustrations/learning-books.png') }}" alt="Buku-buku pelajaran yang tersusun untuk kegiatan belajar." width="450" height="330" loading="lazy">
            </div>
            <ul class="divide-y divide-ak-line border-y border-ak-line">
                <li class="flex min-h-16 items-start gap-4 py-4">
                    <span class="w-10 shrink-0 pt-0.5 text-sm font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">01</span>
                    <div>
                        <p class="text-base font-semibold text-ak-navy">Mode Standar</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Penjelasan lengkap dalam bagian terstruktur, mulai dari tujuan, ringkasan, contoh, hingga latihan.</p>
                    </div>
                </li>
                <li class="flex min-h-16 items-start gap-4 py-4">
                    <span class="w-10 shrink-0 pt-0.5 text-sm font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">02</span>
                    <div>
                        <p class="text-base font-semibold text-ak-navy">Mode Sederhana</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Bahasa yang lebih ringkas dan mudah diikuti sambil tetap menjaga tujuan pembelajaran.</p>
                    </div>
                </li>
                <li class="flex min-h-16 items-start gap-4 py-4">
                    <span class="w-10 shrink-0 pt-0.5 text-sm font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">03</span>
                    <div>
                        <p class="text-base font-semibold text-ak-navy">Mode Audio (TTS)</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Dengarkan bacaan materi dengan kontrol putar, jeda, lanjutkan, ulangi, dan pengatur kecepatan.</p>
                    </div>
                </li>
                <li class="flex min-h-16 items-start gap-4 py-4">
                    <span class="w-10 shrink-0 pt-0.5 text-sm font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">04</span>
                    <div>
                        <p class="text-base font-semibold text-ak-navy">Mode Visual &amp; Video</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Tampilkan gambar pendukung, dokumen PDF, tautan referensi, serta video pembelajaran.</p>
                    </div>
                </li>
                <li class="flex min-h-16 items-start gap-4 py-4">
                    <span class="w-10 shrink-0 pt-0.5 text-sm font-semibold tabular-nums text-ak-teal-dark" aria-hidden="true">05</span>
                    <div>
                        <p class="text-base font-semibold text-ak-navy">Bookmark, Progres &amp; Evaluasi</p>
                        <p class="mt-1 text-sm leading-6 text-ak-muted">Simpan materi penting, pantau progres belajar kelas, dan kerjakan tugas atau evaluasi.</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>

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

<footer class="bg-ak-navy text-white">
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
