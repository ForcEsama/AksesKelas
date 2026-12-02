<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="auth-page">
    @include('components.lucide-sprite')
    <main class="auth-layout" aria-labelledby="login-title">
        <section class="login-panel" aria-labelledby="login-title">
            <a class="brand login-brand" href="{{ route('login') }}" aria-label="AksesKelas">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40" focusable="false">
                        <path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor" />
                        <path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor" />
                        <path d="M20 10v23" stroke="#F7AD19" stroke-width="2" />
                    </svg>
                </span>
                <span>
                    <strong>AksesKelas</strong>
                    <small>Pembelajaran Digital Inklusif</small>
                </span>
            </a>

            <div class="login-heading">
                <p class="eyebrow">Selamat datang kembali</p>
                <h1 id="login-title">Masuk ke AksesKelas</h1>
                <p>Silakan masuk dengan akun Anda.</p>
            </div>

            @if (session('status'))
                <div class="notice success-notice" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="notice error-notice" role="alert" aria-live="assertive">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="login-form">
                @csrf
                <label for="email">Email atau Nomor Induk</label>
                <div class="input-wrap">
                    <span class="input-icon" aria-hidden="true"><x-icon name="mail" /></span>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        placeholder="Email atau Nomor Induk"
                        required
                        autofocus
                    >
                </div>

                <label for="password">Kata sandi</label>
                <div class="input-wrap">
                    <span class="input-icon" aria-hidden="true"><x-icon name="lock-keyhole" /></span>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        required
                    >
                    <button
                        class="visibility-toggle"
                        type="button"
                        aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                    ><x-icon name="eye" class="visibility-icon" /></button>
                </div>

                <div class="form-options">
                    <label class="remember-option">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span>Ingat saya</span>
                    </label>
                    <span class="unavailable" aria-disabled="true" aria-label="Lupa kata sandi belum tersedia">
                        Lupa kata sandi?
                    </span>
                </div>

                <button class="primary-button" type="submit">Masuk</button>
            </form>

            <p class="access-note">Dirancang untuk belajar yang lebih inklusif</p>
        </section>

        <aside class="login-visual" aria-label="Suasana belajar di lingkungan sekolah">
            <img
                src="{{ asset('images/login/login-illustration-desktop.png') }}"
                alt="Tiga siswa berbincang di halaman sekolah dengan pepohonan dan gedung belajar."
                width="2752"
                height="1536"
                fetchpriority="high"
            >
            <span class="visual-accent" aria-hidden="true"></span>
        </aside>
    </main>

    <script>
        const passwordInput = document.querySelector('#password');
        const visibilityButton = document.querySelector('.visibility-toggle');
        const loginForm = document.querySelector('.login-form');

        visibilityButton.addEventListener('click', () => {
            const visible = passwordInput.type === 'password';
            passwordInput.type = visible ? 'text' : 'password';
            visibilityButton.innerHTML = `<svg class="lucide-icon visibility-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-${visible ? 'eye-off' : 'eye'}"></use></svg>`;
            visibilityButton.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            visibilityButton.setAttribute('aria-pressed', String(visible));
        });

        loginForm.addEventListener('submit', () => {
            const submit = loginForm.querySelector('[type="submit"]');
            submit.disabled = true;
            submit.innerHTML = '<span class="spinner" aria-hidden="true"></span> Memeriksa…';
        });
    </script>
</body>
</html>
