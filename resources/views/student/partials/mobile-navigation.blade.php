<nav class="student-mobile-nav" aria-label="Navigasi siswa">
    <a class="student-mobile-nav-item {{ $activePage === 'dashboard' ? 'is-active' : '' }}" href="{{ route('student.dashboard') }}" @if ($activePage === 'dashboard') aria-current="page" @endif>
        <x-icon name="house" /><span>Beranda</span>
    </a>
    <a class="student-mobile-nav-item {{ $activePage === 'my-class' ? 'is-active' : '' }}" href="{{ route('student.my-class') }}" @if ($activePage === 'my-class') aria-current="page" @endif>
        <x-icon name="book-open" /><span>Kelas Saya</span>
    </a>
    <a class="student-mobile-nav-item {{ $activePage === 'materials' ? 'is-active' : '' }}" href="{{ route('student.materials') }}" @if ($activePage === 'materials') aria-current="page" @endif><x-icon name="library" /><span>Materi</span></a>
    <button type="button" class="student-mobile-nav-item is-unavailable" disabled><x-icon name="chart-no-axes-combined" /><span>Progres Belajar</span></button>
    <button type="button" class="student-mobile-nav-item is-unavailable" disabled><x-icon name="clipboard-list" /><span>Tugas &amp; Evaluasi</span></button>
    <button type="button" class="student-mobile-nav-item is-unavailable" disabled><x-icon name="bookmark" /><span>Bookmark</span></button>
    <button type="button" class="student-mobile-nav-item is-unavailable" disabled><x-icon name="bell" /><span>Notifikasi</span></button>
    <button type="button" class="student-mobile-nav-item is-unavailable" disabled><x-icon name="user-round" /><span>Profil Saya</span></button>
    <button type="button" class="student-mobile-nav-item is-unavailable" disabled><x-icon name="accessibility" /><span>Pengaturan Aksesibilitas</span></button>
    <form class="student-mobile-nav-logout" method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="student-mobile-nav-item"><x-icon name="log-out" /><span>Keluar</span></button>
    </form>
</nav>
