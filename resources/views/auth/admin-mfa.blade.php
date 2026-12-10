<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Verifikasi Administrator · AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto flex min-h-screen w-full max-w-xl items-center px-4 py-10">
        <section class="w-full rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
            <p class="text-sm font-semibold text-blue-900">Keamanan akun Administrator</p>
            <h1 class="mt-2 text-2xl font-semibold">Verifikasi dengan authenticator</h1>
            @if ($enrollment)
                <p class="mt-3 text-sm text-slate-700">Pindai QR ini dengan aplikasi authenticator. Rahasia pendaftaran hanya ditampilkan selama proses ini.</p>
                <div class="my-5 flex justify-center rounded-lg border border-slate-200 bg-white p-4" role="img" aria-label="QR pendaftaran authenticator">
                    {!! $enrollment['qr_svg'] !!}
                </div>
                <details class="mb-5">
                    <summary class="cursor-pointer text-sm font-medium">Tidak dapat memindai QR?</summary>
                    <p class="mt-2 break-all rounded bg-slate-50 p-3 font-mono text-sm">{{ $enrollment['secret'] }}</p>
                </details>
            @else
                <p class="mt-3 text-sm text-slate-700">Masukkan kode terbaru dari aplikasi authenticator. Jika belum terdaftar, mulai lagi dari halaman login.</p>
            @endif
            <form method="post" action="{{ route('admin.mfa.verify') }}" class="mt-5 space-y-4">
                @csrf
                <label class="block text-sm font-medium" for="code">Kode verifikasi atau recovery code</label>
                <input id="code" name="code" autocomplete="one-time-code" required class="w-full rounded-lg border border-slate-300 px-4 py-3" aria-describedby="code-error">
                @error('code') <p id="code-error" class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                <button class="min-h-11 w-full rounded-lg bg-blue-900 px-4 py-3 font-semibold text-white" type="submit">Verifikasi dan lanjutkan</button>
            </form>
            <p class="mt-5 text-xs text-slate-600">QR dan kode setup bersifat rahasia. Jangan bagikan atau simpan pada perangkat bersama.</p>
        </section>
    </main>
</body>
</html>
