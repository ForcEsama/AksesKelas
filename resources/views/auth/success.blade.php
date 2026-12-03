<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Autentikasi {{ $roleLabel }} | AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@include('components.lucide-sprite')
<main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-4 py-10 sm:px-8">
    <a class="mb-8 flex min-h-11 w-fit items-center gap-3 rounded-lg text-ak-navy" href="{{ route('auth.success') }}" aria-label="AksesKelas"><span class="grid size-10 place-items-center rounded-xl bg-ak-brand text-white"><x-icon name="book-open" class="size-6" /></span><span><strong class="block">AksesKelas</strong><small class="text-ak-muted">Pembelajaran Digital Inklusif</small></span></a>
    <section class="max-w-2xl rounded-2xl border border-ak-line bg-ak-surface p-6 shadow-sm sm:p-10" aria-labelledby="success-title">
        <span class="grid size-12 place-items-center rounded-full bg-ak-teal-soft text-ak-teal-dark"><x-icon name="circle-check" class="size-6" /></span>
        <p class="mt-6 text-sm font-medium text-ak-teal-dark">Sesi aman dan aktif</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="success-title">Autentikasi {{ $roleLabel }} Berhasil</h1>
        <p class="mt-3 text-sm leading-6 text-ak-muted">Halo, {{ $user->name }}. Anda masuk sebagai <strong>{{ $roleLabel }}</strong>.</p>
        <p class="mt-4 rounded-lg bg-ak-brand-soft p-4 text-sm leading-6 text-ak-navy">Halaman ini sementara untuk memeriksa autentikasi.</p>
        <form class="mt-6" method="POST" action="{{ route('logout') }}">@csrf<button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark" type="submit">Keluar</button></form>
    </section>
</main>
</body>
</html>
