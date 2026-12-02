<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Autentikasi {{ $roleLabel }} — AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="auth-page success-page">
    @include('components.lucide-sprite')
    <main class="success-shell">
        <a class="brand" href="{{ route('auth.success') }}" aria-label="AksesKelas"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40" focusable="false"><path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor"/><path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor"/><path d="M20 10v23M8 13c3-.5 6 0 9 1.5M32 13c-3-.5-6 0-9 1.5" fill="none" stroke="#0871e8" stroke-width="1.7" stroke-linecap="round"/></svg></span><span><strong>AksesKelas</strong><small>Pembelajaran Digital Inklusif</small></span></a>
        <section class="success-card" aria-labelledby="success-title">
            <span class="success-check" aria-hidden="true"><x-icon name="circle-check" /></span>
            <span class="eyebrow">Sesi aman dan aktif</span>
            <h1 id="success-title">Autentikasi {{ $roleLabel }} Berhasil</h1>
            <p>Halo, {{ $user->name }}. Anda masuk sebagai <strong>{{ $roleLabel }}</strong>.</p>
            <p class="temporary-note">Halaman ini sementara untuk memeriksa autentikasi.</p>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="primary-button" type="submit">Keluar</button></form>
        </section>
    </main>
</body>
</html>
