<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['title'] }} | AksesKelas Admin</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="admin-page" data-admin-section="{{ $section }}">
    @include('components.lucide-sprite')
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-navigation">
            <a class="brand admin-brand" href="{{ route('admin.dashboard') }}" aria-label="AksesKelas, beranda admin">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40" focusable="false">
                        <path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor" />
                        <path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor" />
                        <path d="M20 10v23" stroke="#F7AD19" stroke-width="2" />
                    </svg>
                </span>
                <span><strong>AksesKelas</strong><small>Panel administrator</small></span>
            </a>

            <p class="admin-nav-heading">Administrasi</p>
            <nav class="admin-nav" aria-label="Navigasi administrator">
                @foreach ($navigation as $key => $item)
                    <a href="{{ $key === 'overview' ? route('admin.dashboard') : route('admin.section', ['section' => $key]) }}"
                       @if ($section === $key) aria-current="page" @endif>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <p class="admin-nav-heading admin-monitoring-heading">Monitoring · baca saja</p>
            <nav class="admin-nav" aria-label="Monitoring Guru dan Siswa">
                @foreach ($monitoringNavigation as $key => $item)
                    <a href="{{ route('admin.section', ['section' => $key]) }}"
                       @if ($section === $key) aria-current="page" @endif>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="admin-sidebar-note">
                <strong>Kelola dengan hati-hati</strong>
                <p>Perubahan akses akun berlaku untuk seluruh platform AksesKelas.</p>
            </div>
        </aside>

        <div class="admin-main-column">
            <header class="admin-topbar">
                <div class="admin-topbar-copy">
                    <p>Administrator</p>
                    <strong>{{ $admin->name }}</strong>
                </div>
                <span class="admin-role-pill">Admin aktif</span>
                <form method="POST" action="{{ route('logout') }}" class="admin-topbar-logout">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            </header>

            <main class="admin-content" id="admin-content" data-section="{{ $section }}">
                <div class="admin-page-heading">
                    <div>
                        <p class="admin-breadcrumb">AksesKelas <span>/</span> {{ $page['label'] }}</p>
                        <h1>{{ $page['title'] }}</h1>
                        <p>{{ $page['description'] }}</p>
                    </div>
                    <div class="admin-heading-actions" id="admin-heading-actions"></div>
                </div>
                <div id="admin-feedback" class="admin-feedback" role="status" aria-live="polite" hidden></div>
                <section id="admin-view" aria-live="polite" aria-busy="true">
                    <div class="admin-loading"><span class="admin-spinner" aria-hidden="true"></span> Memuat data…</div>
                </section>
            </main>
        </div>
    </div>

    <dialog class="admin-dialog" id="admin-dialog" aria-labelledby="dialog-title">
        <form method="dialog" class="admin-dialog-dismiss"><button type="submit" aria-label="Tutup">×</button></form>
        <div id="admin-dialog-content"></div>
    </dialog>
</body>
</html>
