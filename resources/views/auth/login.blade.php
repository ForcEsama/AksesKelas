<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@include('components.lucide-sprite')
<main class="min-h-screen bg-ak-surface lg:grid lg:grid-cols-[1.1fr_0.9fr]" aria-labelledby="login-title">
    <aside class="relative hidden min-h-screen overflow-hidden bg-ak-brand-soft lg:block" aria-label="Suasana belajar di lingkungan sekolah">
        <img class="absolute inset-0 size-full object-cover" src="{{ asset('images/login/login-illustration-desktop.png') }}" alt="Tiga siswa berbincang di halaman sekolah dengan pepohonan dan gedung belajar." width="2752" height="1536" fetchpriority="high">
        <div class="absolute inset-x-8 bottom-8 max-w-lg rounded-xl border border-white/70 bg-white/95 p-6 shadow-lg backdrop-blur-sm xl:inset-x-12 xl:bottom-12"><p class="text-sm font-semibold text-ak-teal-dark">Belajar bersama</p><p class="mt-1 text-lg font-semibold text-ak-navy">Ruang belajar yang dirancang untuk semua.</p></div>
    </aside>
    <section class="mx-auto flex min-h-screen w-full max-w-2xl flex-col justify-center px-5 py-8 sm:px-10 lg:px-14 xl:px-20">
        <a class="mb-10 flex min-h-11 w-fit items-center gap-3 rounded-lg text-ak-navy" href="{{ route('login') }}" aria-label="AksesKelas"><span class="grid size-10 place-items-center rounded-xl bg-ak-brand text-white"><x-icon name="book-open" class="size-6" /></span><span><strong class="block">AksesKelas</strong><small class="text-ak-muted">Pembelajaran Digital Inklusif</small></span></a>
        <div class="mb-7"><p class="text-sm font-medium text-ak-teal-dark">Selamat datang di AksesKelas</p><h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="login-title">Masuk ke akun Anda</h1><p class="mt-2 text-sm leading-6 text-ak-muted">Gunakan email akun sekolah Anda untuk melanjutkan pembelajaran.</p></div>
        @if (session('status'))<div class="mb-4 rounded-lg border border-teal-200 bg-ak-teal-soft p-4 text-sm text-ak-teal-dark" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert" aria-live="assertive">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form method="POST" action="{{ route('login.submit') }}" class="grid gap-4" id="login-form">
            @csrf
            <div class="grid gap-1.5"><label class="text-sm font-medium text-ak-navy" for="email">Email sekolah</label><input class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-ink placeholder:text-slate-500 focus-visible:border-ak-brand" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@sekolah.sch.id" required autofocus></div>
            <div class="grid gap-1.5"><label class="text-sm font-medium text-ak-navy" for="password">Kata sandi</label><div class="flex min-h-12 items-center rounded-lg border border-ak-line bg-white pr-2 focus-within:border-ak-brand"><input class="min-w-0 flex-1 border-0 bg-transparent px-3 text-sm focus:outline-none focus-visible:outline-none" id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required><button class="grid size-10 place-items-center rounded-lg text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand" id="toggle-password" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false"><x-icon name="eye" class="size-5" /></button></div></div>
            <div class="flex flex-wrap items-center justify-between gap-3"><label class="flex min-h-11 items-center gap-2 text-sm text-ak-ink"><input class="size-4 accent-ak-brand" type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ingat saya</span></label><span class="py-2 text-sm text-ak-muted" aria-disabled="true" aria-label="Lupa kata sandi belum tersedia">Lupa kata sandi?</span></div>
            <button class="mt-1 inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark disabled:opacity-70" type="submit">Masuk</button>
        </form>
        <p class="mt-8 text-sm text-ak-muted">Dirancang untuk belajar yang lebih inklusif</p>
    </section>
</main>
<script>
const passwordInput = document.querySelector('#password');
const visibilityButton = document.querySelector('#toggle-password');
const loginForm = document.querySelector('#login-form');
visibilityButton.addEventListener('click', () => {
    const visible = passwordInput.type === 'password';
    passwordInput.type = visible ? 'text' : 'password';
    visibilityButton.innerHTML = '<svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#lucide-' + (visible ? 'eye-off' : 'eye') + '"></use></svg>';
    visibilityButton.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    visibilityButton.setAttribute('aria-pressed', String(visible));
});
loginForm.addEventListener('submit', () => {
    const submit = loginForm.querySelector('[type="submit"]');
    submit.disabled = true;
    submit.textContent = 'Memeriksa…';
});
</script>
</body>
</html>
