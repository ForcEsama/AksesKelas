<aside class="student-sidebar" aria-label="Navigasi utama">
    <a class="dashboard-brand" href="{{ route('student.dashboard') }}" aria-label="AksesKelas, Beranda">
        <span class="dashboard-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 40 40" focusable="false">
                <path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor" />
                <path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor" />
                <path d="M20 10v23" stroke="#9FE7F5" stroke-width="2" />
            </svg>
        </span>
        <span><strong>AksesKelas</strong><small>Pembelajaran Digital Inklusif</small></span>
    </a>

    <nav class="dashboard-nav" aria-label="Menu siswa">
        <a class="dashboard-nav-item {{ $activePage === 'dashboard' ? 'is-active' : '' }}" href="{{ route('student.dashboard') }}" @if ($activePage === 'dashboard') aria-current="page" @endif>
            <x-icon name="house" /><span>Beranda</span>
        </a>
        <a class="dashboard-nav-item {{ $activePage === 'my-class' ? 'is-active' : '' }}" href="{{ route('student.my-class') }}" @if ($activePage === 'my-class') aria-current="page" @endif>
            <x-icon name="book-open" /><span>Kelas Saya</span>
        </a>
        <a class="dashboard-nav-item {{ $activePage === 'materials' ? 'is-active' : '' }}" href="{{ route('student.materials') }}" @if ($activePage === 'materials') aria-current="page" @endif><x-icon name="library" /><span>Materi Pembelajaran</span></a>
        <button type="button" class="dashboard-nav-item is-unavailable" disabled><x-icon name="chart-no-axes-combined" /><span>Progres Belajar</span></button>
        <button type="button" class="dashboard-nav-item is-unavailable" disabled><x-icon name="clipboard-list" /><span>Tugas &amp; Evaluasi</span></button>
        <button type="button" class="dashboard-nav-item is-unavailable" disabled><x-icon name="bookmark" /><span>Bookmark</span></button>
        <button type="button" class="dashboard-nav-item is-unavailable" disabled><x-icon name="bell" /><span>Notifikasi</span></button>
        <button type="button" class="dashboard-nav-item is-unavailable" disabled><x-icon name="user-round" /><span>Profil Saya</span></button>
        <button type="button" class="dashboard-nav-item is-unavailable" disabled><x-icon name="accessibility" /><span>Pengaturan Aksesibilitas</span></button>
    </nav>

    <form class="dashboard-sidebar-logout" method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"><x-icon name="log-out" /><span>Keluar</span></button>
    </form>
</aside>
