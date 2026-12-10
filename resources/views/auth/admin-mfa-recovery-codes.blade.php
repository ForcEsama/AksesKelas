<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Kode pemulihan Administrator · AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto flex min-h-screen w-full max-w-xl items-center px-4 py-10">
        <section class="w-full rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
            <h1 class="text-2xl font-semibold">Simpan kode pemulihan</h1>
            <p class="mt-3 text-sm text-slate-700">Setiap kode hanya dapat digunakan sekali. Kode ini tidak akan ditampilkan lagi setelah Anda meninggalkan halaman.</p>
            <ul class="my-5 grid grid-cols-2 gap-2 rounded-lg bg-slate-50 p-4 font-mono text-sm" aria-label="Sepuluh kode pemulihan">
                @foreach ($codes as $code)<li>{{ $code }}</li>@endforeach
            </ul>
            <a class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-3 font-semibold text-white" href="{{ route('admin.dashboard') }}">Lanjutkan ke Admin</a>
        </section>
    </main>
</body>
</html>
