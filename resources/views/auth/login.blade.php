<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | AksesKelas</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo/akseskelas-icon.png') }}">
    <x-theme-init />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-ak-surface font-sans text-ak-ink antialiased">
@include('components.lucide-sprite')
<x-web-intro />
<a class="sr-only rounded-md bg-ak-surface px-4 py-3 text-sm font-semibold text-ak-brand focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-ak-brand" href="#login-form">Lewati ke formulir masuk</a>

<main class="min-h-screen bg-ak-surface lg:grid lg:grid-cols-[1.08fr_0.92fr]" aria-labelledby="login-title">
    <aside class="hidden min-h-screen flex-col border-r border-ak-line bg-ak-paper lg:flex" aria-label="Suasana belajar di lingkungan sekolah">
        <div class="flex min-h-16 items-center justify-between border-b border-ak-line px-8 xl:px-12">
            <a class="flex min-h-11 items-center rounded-lg no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('home') }}" aria-label="AksesKelas, kembali ke beranda">
                <x-brand-logo />
            </a>
            <div class="flex items-center gap-1">
                <x-theme-toggle />
                <a class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft" href="{{ route('home') }}">
                    <x-icon name="arrow-left" class="size-4" /><span>Beranda</span>
                </a>
            </div>
        </div>

        <div class="relative min-h-0 flex-1 overflow-hidden bg-ak-brand-soft">
            <img class="size-full object-cover object-left-bottom" src="{{ asset('images/login/login-illustration-desktop.png') }}" alt="Tiga siswa berbincang di halaman sekolah dengan pepohonan dan gedung belajar." width="2752" height="1536" fetchpriority="high">
        </div>

        <div class="ak-bg-header border-t border-ak-line px-8 py-7 xl:px-12 xl:py-8">
            <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">
                <span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span>
                <span>Pembelajaran digital inklusif</span>
            </p>
            <p class="mt-2.5 max-w-lg text-2xl font-semibold leading-snug tracking-tight text-ak-navy">Ruang belajar yang dirancang untuk semua.</p>
            <p class="mt-2 text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Siswa · Guru · Administrator</p>
        </div>
    </aside>

    <section class="ak-bg-canvas flex min-h-screen flex-col justify-between">
        <div class="ak-bg-header flex min-h-16 items-center justify-between border-b border-ak-line px-5 sm:px-10 lg:hidden">
            <a class="flex min-h-11 items-center rounded-lg no-underline" href="{{ route('home') }}" aria-label="AksesKelas, kembali ke beranda">
                <x-brand-logo />
            </a>
            <div class="flex items-center gap-1">
                <x-theme-toggle />
                <a class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-ak-brand" href="{{ route('home') }}">
                    <x-icon name="arrow-left" class="size-4" /><span>Beranda</span>
                </a>
            </div>
        </div>

        <div class="mx-auto flex w-full max-w-lg flex-1 flex-col justify-center px-5 py-10 sm:px-10 lg:px-12 xl:px-16">
            <header class="mb-8 border-b border-ak-line pb-7">
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                    <span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span>
                    <span>01 / Portal masuk</span>
                </p>
                <h1 class="mt-4 text-3xl font-semibold leading-[1.06] tracking-[-0.03em] text-ak-navy sm:text-4xl lg:text-[2.75rem]" id="login-title">Masuk ke akun Anda</h1>
                <p class="mt-3 text-base leading-7 text-ak-muted">Gunakan email akun sekolah Anda untuk melanjutkan pembelajaran.</p>
            </header>

            @if (session('status'))
                <div class="mb-6 border-y border-teal-300 bg-ak-teal-soft px-4 py-3.5 text-sm font-medium text-ak-teal-dark" role="status" aria-live="polite">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="mb-6 border-y border-red-300 bg-red-50 px-4 py-3.5 text-sm text-red-900" role="alert" aria-live="assertive">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="grid gap-5" id="login-form">
                @csrf
                <div class="grid gap-1.5">
                    <label class="text-sm font-semibold text-ak-navy" for="email">Email sekolah</label>
                    <input
                        class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3.5 text-base text-ak-ink placeholder:text-slate-500 transition-colors focus-visible:border-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        placeholder="nama@sekolah.sch.id"
                        required
                        autofocus
                    >
                </div>

                <div class="grid gap-1.5">
                    <label class="text-sm font-semibold text-ak-navy" for="password">Kata sandi</label>
                    <div class="flex min-h-12 items-center rounded-lg border border-ak-line bg-white pr-1.5 transition-colors focus-within:border-ak-brand focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ak-brand">
                        <input
                            class="min-w-0 flex-1 border-0 bg-transparent px-3.5 text-base text-ak-ink placeholder:text-slate-500 focus:outline-none focus-visible:outline-none"
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            required
                        >
                        <button
                            class="grid size-11 shrink-0 place-items-center rounded-lg text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                            id="toggle-password"
                            type="button"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <x-icon name="eye" class="size-5" />
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-medium text-ak-ink">
                        <input class="size-4 accent-ak-brand" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span>Ingat saya</span>
                    </label>
                    <p class="text-xs text-ak-muted">Lupa sandi? Hubungi admin sekolah.</p>
                </div>

                <button
                    class="mt-2 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:opacity-70"
                    type="submit"
                >
                    <span>Masuk</span>
                    <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>

            <footer class="mt-10 border-t border-ak-line pt-6 text-xs leading-6 text-ak-muted">
                <p>Akun dibuatkan oleh administrator sekolah. Dirancang untuk pengalaman belajar yang inklusif.</p>
            </footer>
        </div>
    </section>
</main>

<script>
(() => {
    const passwordInput = document.querySelector('#password');
    const visibilityButton = document.querySelector('#toggle-password');
    const loginForm = document.querySelector('#login-form');

    if (!passwordInput || !visibilityButton || !loginForm) {
        return;
    }

    visibilityButton.addEventListener('click', () => {
        const visible = passwordInput.type === 'password';
        passwordInput.type = visible ? 'text' : 'password';
        visibilityButton.innerHTML = '<svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#lucide-' + (visible ? 'eye-off' : 'eye') + '"></use></svg>';
        visibilityButton.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        visibilityButton.setAttribute('aria-pressed', String(visible));
    });

    loginForm.addEventListener('submit', () => {
        const submit = loginForm.querySelector('[type="submit"]');
        if (!submit) return;
        submit.disabled = true;
        const label = submit.querySelector('span');
        if (label) label.textContent = 'Memeriksa…';
    });
})();
</script>
</body>
</html>
