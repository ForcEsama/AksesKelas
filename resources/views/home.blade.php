<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AksesKelas | Ruang belajar digital untuk sekolah</title>
    <meta name="description" content="AksesKelas menyatukan kelas, materi, dan peran guru serta siswa dalam satu ruang belajar yang dibuka lewat browser.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-ak-ink">
@include('components.lucide-sprite')
<a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#konten">Lewati ke konten utama</a>

<header class="sticky top-0 z-40 border-b border-ak-line bg-white">
    <div class="mx-auto flex min-h-16 w-full max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
        <a class="flex min-h-11 items-center gap-2.5 rounded-lg text-ak-navy no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('home') }}" aria-label="AksesKelas, beranda">
            <span class="grid size-10 place-items-center rounded-xl bg-ak-teal-dark text-white" aria-hidden="true">
                <x-icon name="book-open" class="size-5" />
            </span>
            <span class="font-semibold tracking-tight">AksesKelas</span>
        </a>

        <nav class="ml-6 hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#beranda">Beranda</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#fitur">Fitur</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#materi">Materi</a>
            <a class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-teal-soft hover:text-ak-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#panduan">Panduan</a>
        </nav>

        <div class="ml-auto flex items-center gap-2">
            @auth
                <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('auth.success') }}">Buka dashboard</a>
            @else
                <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">Masuk</a>
            @endauth

            <button class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-ak-line px-3 text-sm font-medium text-ak-navy transition-colors hover:bg-ak-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand lg:hidden" id="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-mobile">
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

<main id="konten">
    <section class="relative scroll-mt-20 overflow-hidden bg-ak-teal" id="beranda" aria-labelledby="hero-title">
        <div class="mx-auto grid w-full max-w-7xl gap-12 px-4 pb-28 pt-12 sm:px-6 sm:pt-16 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:gap-12 lg:px-8 lg:pb-36 lg:pt-20">
            <div class="min-w-0">
                <h1 class="max-w-xl text-4xl font-semibold leading-[1.1] tracking-tight text-ak-navy sm:text-5xl lg:text-6xl" id="hero-title">Belajar <span class="text-ak-highlight">inklusif</span>, sesuai caramu</h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-ak-navy sm:text-lg sm:leading-8">AksesKelas menyatukan kelas, materi, dan peran guru serta siswa dalam satu ruang belajar yang dibuka lewat browser.</p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a class="inline-flex min-h-12 items-center justify-center rounded-xl bg-ak-navy px-5 text-sm font-semibold text-white transition-colors hover:bg-[#0f1b3d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="{{ route('login') }}">Masuk ke akun sekolah</a>
                    <a class="inline-flex min-h-12 items-center justify-center rounded-xl border border-ak-navy/25 bg-white/90 px-5 text-sm font-semibold text-ak-navy transition-colors hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="#fitur">Lihat fitur</a>
                </div>
                <p class="mt-4 text-sm font-medium text-ak-navy">Akun dibuatkan oleh admin sekolah.</p>
            </div>

            <div class="relative min-w-0">
                <span class="absolute -right-4 -top-4 size-32 rounded-full bg-white/25 sm:size-44" aria-hidden="true"></span>
                <img class="relative w-full max-w-full rounded-[2rem] border border-white/70 object-cover shadow-xl" src="{{ asset('images/login/login-illustration-desktop.png') }}" alt="Tiga siswa berbincang di halaman sekolah dengan pepohonan dan gedung belajar." width="2752" height="1536" fetchpriority="high">
                <div class="relative mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-white/70 bg-white/90 p-3 text-sm font-medium text-ak-navy">Materi teks, tautan, PDF, gambar, dan video</div>
                    <div class="rounded-xl border border-white/70 bg-white/90 p-3 text-sm font-medium text-ak-navy">Kelas, tahun ajaran, dan mata pelajaran</div>
                </div>
            </div>
        </div>
        <svg class="absolute inset-x-0 bottom-0 h-10 w-full text-white sm:h-16" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path d="M0,40 C360,100 1080,100 1440,40 L1440,100 L0,100 Z" fill="currentColor"></path>
        </svg>
    </section>

    <section class="mx-auto w-full max-w-7xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8 lg:py-24" id="fitur" aria-labelledby="fitur-title">
        <div class="max-w-2xl">
            <p class="text-sm font-semibold text-ak-teal-dark">Fitur</p>
            <h2 class="mt-2 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="fitur-title">Yang bisa dilakukan di AksesKelas</h2>
            <p class="mt-3 text-base leading-7 text-ak-muted">Tiga hal yang dipakai setiap hari: kelas yang jelas, materi yang lengkap, dan akses yang sesuai peran.</p>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
            <article class="flex flex-col rounded-2xl bg-ak-teal-soft p-6 sm:p-8">
                <span class="grid size-12 place-items-center rounded-xl bg-white text-ak-teal-dark" aria-hidden="true">
                    <x-icon name="book-open" class="size-6" />
                </span>
                <h3 class="mt-6 text-xl font-semibold text-ak-navy">Materi dalam berbagai format</h3>
                <p class="mt-2 max-w-lg text-base leading-7 text-ak-ink">Bacaan, tautan, PDF, gambar, dan video tersusun per mata pelajaran di kelas aktif. Siswa membuka semuanya dari satu daftar materi.</p>
                <a class="mt-6 inline-flex min-h-11 w-fit items-center gap-2 rounded-lg px-1 text-sm font-semibold text-ak-teal-dark hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="#materi">Lihat format materi <x-icon name="arrow-right" class="size-4" /></a>
            </article>

            <div class="grid gap-6">
                <article class="rounded-2xl border border-ak-line p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand" aria-hidden="true"><x-icon name="school" class="size-5" /></span>
                        <h3 class="text-lg font-semibold text-ak-navy">Kelas dan mata pelajaran</h3>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-ak-muted">Siswa melihat kelas aktif, tahun ajaran, wali kelas, dan mata pelajaran yang tersedia.</p>
                </article>
                <article class="rounded-2xl border border-ak-line p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand" aria-hidden="true"><x-icon name="shield-check" class="size-5" /></span>
                        <h3 class="text-lg font-semibold text-ak-navy">Akses sesuai peran</h3>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-ak-muted">Tampilan dan hak akses siswa, guru, serta admin sekolah dipisahkan sesuai perannya.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="scroll-mt-20 bg-ak-paper py-16 lg:py-24" id="tentang" aria-labelledby="tentang-title">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-[0.9fr_1.1fr] lg:items-end">
                <h2 class="text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="tentang-title">Satu ruang belajar, tiga peran</h2>
                <p class="max-w-xl text-base leading-7 text-ak-muted">Guru menyiapkan materi, siswa memakainya di kelas, dan admin sekolah mengelola akun serta kelas. Semuanya memakai data yang sama.</p>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-2">
                <article class="min-w-0 overflow-hidden rounded-2xl border border-ak-line bg-white">
                    <img class="aspect-[3/1] w-full max-w-full object-cover" src="{{ asset('images/dashboard/student-web.png') }}" alt="Ilustrasi siswa dan lingkungan sekolah dengan warna biru." width="2172" height="724" loading="lazy">
                    <div class="p-6 sm:p-8">
                        <p class="text-sm font-semibold text-ak-teal-dark">Siswa</p>
                        <h3 class="mt-1 text-xl font-semibold text-ak-navy">Buka kelas dan materi</h3>
                        <p class="mt-2 text-sm leading-6 text-ak-muted">Masuk dengan akun sekolah untuk melihat kelas aktif dan membaca materi yang diterbitkan guru.</p>
                        <a class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('login') }}">Masuk sebagai siswa</a>
                    </div>
                </article>

                <article class="flex min-w-0 flex-col rounded-2xl bg-ak-navy p-6 text-white sm:p-8">
                    <span class="grid size-12 place-items-center rounded-xl bg-white/10 text-ak-teal" aria-hidden="true">
                        <x-icon name="users-round" class="size-6" />
                    </span>
                    <p class="mt-6 text-sm font-semibold text-ak-teal">Guru dan admin</p>
                    <h3 class="mt-1 text-xl font-semibold">Kelola materi, akun, dan kelas</h3>
                    <p class="mt-2 max-w-md text-sm leading-6 text-blue-100">Guru menerbitkan materi untuk kelas yang diampu. Admin sekolah mengelola akun siswa, guru, kelas, dan mata pelajaran.</p>
                    <a class="mt-6 inline-flex min-h-11 w-fit items-center justify-center rounded-xl bg-white px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="{{ route('login') }}">Masuk sebagai guru</a>
                </article>
            </div>
        </div>
    </section>

    <section class="scroll-mt-20 bg-ak-teal-soft py-14 lg:py-20" id="materi" aria-labelledby="materi-title">
        <div class="mx-auto grid w-full max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[0.85fr_1.15fr] lg:gap-12 lg:px-8">
            <div>
                <p class="text-sm font-semibold text-ak-teal-dark">Materi</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="materi-title">Lima format materi</h2>
                <p class="mt-3 max-w-md text-base leading-7 text-ak-ink">Guru memilih format yang paling cocok untuk isi materi, bukan memaksa semuanya menjadi satu bentuk.</p>
            </div>
            <ul class="grid gap-3 sm:grid-cols-2">
                <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ak-teal-soft text-ak-teal-dark" aria-hidden="true"><x-icon name="book-open" class="size-4" /></span>
                    <span class="text-sm font-medium text-ak-navy">Bacaan</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ak-teal-soft text-ak-teal-dark" aria-hidden="true"><x-icon name="external-link" class="size-4" /></span>
                    <span class="text-sm font-medium text-ak-navy">Tautan</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ak-teal-soft text-ak-teal-dark" aria-hidden="true"><x-icon name="file-text" class="size-4" /></span>
                    <span class="text-sm font-medium text-ak-navy">Dokumen PDF</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ak-teal-soft text-ak-teal-dark" aria-hidden="true"><x-icon name="image" class="size-4" /></span>
                    <span class="text-sm font-medium text-ak-navy">Gambar</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ak-teal-soft text-ak-teal-dark" aria-hidden="true"><x-icon name="video" class="size-4" /></span>
                    <span class="text-sm font-medium text-ak-navy">Video</span>
                </li>
            </ul>
        </div>
    </section>

    <section class="mx-auto w-full max-w-7xl scroll-mt-20 px-4 py-16 sm:px-6 lg:px-8 lg:py-24" id="panduan" aria-labelledby="panduan-title">
        <div class="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
            <div>
                <p class="text-sm font-semibold text-ak-teal-dark">Panduan</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl" id="panduan-title">Mulai dalam tiga langkah</h2>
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
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });
})();
</script>
</body>
</html>
