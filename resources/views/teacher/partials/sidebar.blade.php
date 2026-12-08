@php
    $onMaterials = request()->routeIs('teacher.materials*') || (request()->routeIs('teacher.classes') && in_array($materialIntent ?? null, ['materials', 'create', 'draft', 'published'], true));
    $materialStatus = request()->query('status');
    $activeMaterialIntent = match (true) {
        request()->routeIs('teacher.materials.create') => 'create',
        request()->routeIs('teacher.materials.edit') => null,
        $materialStatus === 'draft' => 'draft',
        $materialStatus === 'published' => 'published',
        $materialStatus === 'archived' => null,
        default => ($materialIntent ?? null) === 'create' ? 'create' : (($materialIntent ?? null) === 'draft' ? 'draft' : (($materialIntent ?? null) === 'published' ? 'published' : 'all')),
    };
    $materialsSelectionUrl = route('teacher.classes', ['intent' => 'materials']);
    $createSelectionUrl = route('teacher.classes', ['intent' => 'create']);
    $draftSelectionUrl = route('teacher.classes', ['intent' => 'draft']);
    $publishedSelectionUrl = route('teacher.classes', ['intent' => 'published']);
    $onSubjects = request()->routeIs('teacher.subjects');
    $onEvaluations = request()->routeIs('teacher.evaluations.*');
@endphp

<style>
    .teacher-sidebar-backdrop { display: none; }
    .teacher-sidebar { z-index: 40; min-width: 0; }
    .teacher-sidebar .teacher-nav-link { min-width: 0; max-width: 100%; }
    .teacher-sidebar button, .teacher-sidebar a { -webkit-tap-highlight-color: transparent; }
    .teacher-sidebar :focus-visible, [data-sidebar-open]:focus-visible { outline: 2px solid var(--color-ak-brand); outline-offset: 2px; }
    .teacher-sidebar .teacher-nav-link[aria-current="page"] { background: var(--color-ak-brand-soft); color: var(--color-ak-brand); font-weight: 600; }
    .teacher-sidebar .teacher-nav-link[aria-disabled="true"] { cursor: not-allowed; opacity: .72; }
    .teacher-sidebar .teacher-nav-label, .teacher-sidebar .teacher-brand-copy,
    .teacher-sidebar .teacher-section-label, .teacher-sidebar .teacher-submenu-label,
    .teacher-sidebar .teacher-disabled-label { transition: opacity .15s ease; }
    .teacher-sidebar .teacher-submenu[hidden] { display: none; }
    .teacher-app-shell[data-sidebar-collapsed="true"] { grid-template-columns: 5rem minmax(0, 1fr); }
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar { padding-inline: .75rem; }
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-brand-copy,
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-nav-label,
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-section-label,
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-submenu-label,
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-disabled-label { display: none; }
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-nav-link,
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-nav-toggle,
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-logout { justify-content: center; padding-inline: .5rem; }
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-submenu-label { display: inline; }
    .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-submenu { position: absolute; z-index: 50; top: 0; left: calc(100% + .5rem); width: 14rem; padding: .5rem; border: 1px solid var(--color-ak-line); border-radius: .75rem; background: var(--color-ak-surface); box-shadow: 0 12px 30px rgb(23 37 84 / 12%); }
    @media (max-width: 1023px) {
        .teacher-sidebar-backdrop[data-open="true"] { display: block; position: fixed; inset: 0; z-index: 39; background: rgb(5 30 45 / 42%); }
        .teacher-sidebar { position: fixed; inset: 0 auto 0 0; width: min(19rem, calc(100vw - 3rem)); height: 100dvh; max-height: none; transform: translateX(-105%); transition: transform .2s ease; box-shadow: 12px 0 32px rgb(5 63 92 / 15%); }
        .teacher-sidebar[data-open="true"] { transform: translateX(0); }
        .teacher-app-shell[data-sidebar-collapsed="true"] { grid-template-columns: minmax(0, 1fr); }
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-brand-copy,
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-nav-label,
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-section-label,
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-submenu-label,
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-disabled-label { display: inline; }
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-nav-link,
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-nav-toggle,
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-logout { justify-content: flex-start; padding-inline: .75rem; }
        .teacher-app-shell[data-sidebar-collapsed="true"] .teacher-sidebar .teacher-submenu { position: static; width: auto; padding: .25rem 0 .25rem 2.75rem; border: 0; box-shadow: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .teacher-sidebar *, [data-sidebar-open] { scroll-behavior: auto !important; transition-duration: .01ms !important; }
    }
</style>

<div class="teacher-sidebar-backdrop" data-sidebar-backdrop data-open="false" aria-hidden="true"></div>
<aside class="teacher-sidebar flex h-screen min-h-0 flex-col border-r border-ak-line bg-ak-surface px-4 py-5 lg:sticky lg:top-0 lg:h-screen lg:px-4 lg:py-6" aria-label="Navigasi Guru" id="teacher-sidebar" data-sidebar-drawer data-open="false">
    <div class="mb-5 flex min-h-11 shrink-0 items-center justify-between gap-2 px-1 lg:mb-7">
        <a class="flex min-h-11 min-w-0 items-center gap-3 font-semibold text-ak-navy" href="{{ route('teacher.dashboard') }}" aria-label="AksesKelas, Ringkasan Guru" title="AksesKelas, Ringkasan Guru">
            <img class="size-9 shrink-0 rounded-lg object-contain" src="{{ asset('images/logo/akseskelas-icon.png') }}" alt="" width="36" height="36">
            <span class="teacher-brand-copy min-w-0"><strong class="block text-sm font-semibold tracking-tight text-ak-navy">AksesKelas</strong><small class="block text-[11px] font-medium text-ak-muted">Ruang kerja guru</small></span>
        </a>
        <button class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-ak-navy hover:bg-ak-brand-soft lg:hidden" type="button" data-sidebar-close aria-label="Tutup navigasi" title="Tutup navigasi">
            <x-icon name="x" class="size-5" />
        </button>
        <button class="hidden size-11 shrink-0 items-center justify-center rounded-lg text-ak-navy hover:bg-ak-brand-soft lg:inline-flex" type="button" data-sidebar-collapse aria-expanded="true" aria-label="Ciutkan navigasi" title="Ciutkan navigasi">
            <x-icon name="menu" class="size-5" />
        </button>
    </div>

    <nav class="min-h-0 min-w-0 flex-1 space-y-5 overflow-y-auto overscroll-contain pr-1" aria-label="Menu Guru">
        <section aria-labelledby="teacher-nav-main">
            <h2 class="teacher-section-label mb-1 px-3 text-[11px] font-semibold tracking-wide text-ak-muted" id="teacher-nav-main">UTAMA</h2>
            <ul class="min-w-0 space-y-1">
                <li><a class="teacher-nav-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.dashboard') }}" @if (request()->routeIs('teacher.dashboard')) aria-current="page" @endif aria-label="Ringkasan" title="Ringkasan">
                    <x-icon name="house" class="size-5 shrink-0" /><span class="teacher-nav-label">Ringkasan</span>
                </a></li>
            </ul>
        </section>

        <section aria-labelledby="teacher-nav-learning">
            <h2 class="teacher-section-label mb-1 px-3 text-[11px] font-semibold tracking-wide text-ak-muted" id="teacher-nav-learning">PEMBELAJARAN</h2>
            <ul class="min-w-0 space-y-1">
                <li><a class="teacher-nav-link flex min-h-11 min-w-0 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.classes') }}" @if (request()->routeIs('teacher.classes') && ! $onMaterials) aria-current="page" @endif aria-label="Kelas Saya" title="Kelas Saya">
                    <x-icon name="school" class="size-5 shrink-0" /><span class="teacher-nav-label">Kelas Saya</span>
                </a></li>
                <li><a class="teacher-nav-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.subjects') }}" @if ($onSubjects) aria-current="page" @endif aria-label="Mata Pelajaran" title="Mata Pelajaran">
                    <x-icon name="library" class="size-5 shrink-0" /><span class="teacher-nav-label">Mata Pelajaran</span>
                </a></li>
                <li><button class="teacher-nav-link teacher-nav-toggle flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-left text-sm font-medium transition-colors hover:bg-ak-brand-soft hover:text-ak-brand {{ $onMaterials ? 'bg-ak-brand-soft text-ak-brand' : 'text-ak-muted' }}" type="button" data-submenu-toggle aria-expanded="{{ $onMaterials ? 'true' : 'false' }}" aria-controls="teacher-materials-submenu" aria-label="Materi Pembelajaran" title="Materi Pembelajaran">
                    <x-icon name="book-open" class="size-5 shrink-0" /><span class="teacher-nav-label min-w-0 flex-1">Materi Pembelajaran</span><x-icon name="chevron-right" class="teacher-nav-label size-4 shrink-0 transition-transform" data-chevron />
                </button>
                    <ul class="teacher-submenu min-w-0 space-y-1 pl-11 pt-1" id="teacher-materials-submenu" @if (!$onMaterials) hidden @endif>
                        @foreach ([['all', 'Semua Materi', $materialsSelectionUrl, 'book-open'], ['create', 'Buat Materi', $createSelectionUrl, 'file-text'], ['draft', 'Draf', $draftSelectionUrl, 'file-text'], ['published', 'Materi Terbit', $publishedSelectionUrl, 'external-link']] as [$intent, $label, $url, $icon])
                            <li class="min-w-0"><a class="teacher-nav-link flex min-h-11 min-w-0 items-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ $url }}" aria-label="{{ $label }}" title="{{ $label }}" @if ($onMaterials && $activeMaterialIntent === $intent) aria-current="page" @endif>
                                <x-icon :name="$icon" class="size-4 shrink-0" /><span class="teacher-submenu-label">{{ $label }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </li>
                <li><button class="teacher-nav-link teacher-nav-toggle flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-left text-sm font-medium text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand" type="button" data-submenu-toggle aria-expanded="false" aria-controls="teacher-accessibility-submenu" aria-label="AI dan Aksesibilitas" title="AI & Aksesibilitas">
                    <x-icon name="sparkles" class="size-5 shrink-0" /><span class="teacher-nav-label min-w-0 flex-1">AI &amp; Aksesibilitas</span><x-icon name="chevron-right" class="teacher-nav-label size-4 shrink-0" data-chevron />
                </button>
                    <ul class="teacher-submenu min-w-0 space-y-1 pl-11 pt-1" id="teacher-accessibility-submenu" hidden>
                        <li class="min-w-0"><button class="teacher-nav-link flex min-h-11 w-full min-w-0 items-center gap-2 rounded-lg px-3 text-left text-sm text-ak-muted" type="button" disabled aria-disabled="true" aria-label="Penyederhanaan Materi, segera hadir"><x-icon name="sparkles" class="size-4 shrink-0" /><span class="teacher-submenu-label min-w-0 flex-1"><span class="block break-words">Penyederhanaan Materi</span><span class="teacher-disabled-label block text-[11px]">Segera hadir</span></span></button></li>
                        <li class="min-w-0"><button class="teacher-nav-link flex min-h-11 w-full min-w-0 items-center gap-2 rounded-lg px-3 text-left text-sm text-ak-muted" type="button" disabled aria-disabled="true" aria-label="Accessibility Checker, segera hadir"><x-icon name="accessibility" class="size-4 shrink-0" /><span class="teacher-submenu-label min-w-0 flex-1"><span class="block break-words">Accessibility Checker</span><span class="teacher-disabled-label block text-[11px]">Segera hadir</span></span></button></li>
                    </ul>
                </li>
                <li><a class="teacher-nav-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand {{ $onEvaluations ? 'bg-ak-brand-soft text-ak-brand' : '' }}" href="{{ route('teacher.evaluations.index') }}" @if ($onEvaluations) aria-current="page" @endif aria-label="Evaluasi dan Penilaian" title="Evaluasi dan Penilaian">
                    <x-icon name="clipboard-list" class="size-5 shrink-0" /><span class="teacher-nav-label">Evaluasi &amp; Penilaian</span>
                </a></li>
                <li><a class="teacher-nav-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.student-progress') }}" @if (request()->routeIs('teacher.student-progress')) aria-current="page" @endif aria-label="Perkembangan Siswa" title="Perkembangan Siswa">
                    <x-icon name="chart-no-axes-combined" class="size-5 shrink-0" /><span class="teacher-nav-label">Perkembangan Siswa</span>
                </a></li>
                <li><a class="teacher-nav-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.notifications') }}" @if (request()->routeIs('teacher.notifications')) aria-current="page" @endif aria-label="Notifikasi" title="Notifikasi">
                    <x-icon name="bell" class="size-5 shrink-0" /><span class="teacher-nav-label">Notifikasi</span>
                </a></li>
                <li><a class="teacher-nav-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.profile') }}" @if (request()->routeIs('teacher.profile')) aria-current="page" @endif aria-label="Profil" title="Profil">
                    <x-icon name="user-round" class="size-5 shrink-0" /><span class="teacher-nav-label">Profil</span>
                </a></li>
            </ul>
        </section>
    </nav>

    <form class="mt-3 shrink-0 border-t border-ak-line pt-3" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="teacher-logout flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand" type="submit" aria-label="Keluar" title="Keluar">
            <x-icon name="log-out" class="size-5 shrink-0" /><span class="teacher-nav-label">Keluar</span>
        </button>
    </form>
</aside>

<script>
(() => {
    const shell = document.querySelector('.teacher-app-shell');
    const sidebar = document.querySelector('[data-sidebar-drawer]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const closeButton = document.querySelector('[data-sidebar-close]');
    const collapseButton = document.querySelector('[data-sidebar-collapse]');
    if (!shell || !sidebar || !backdrop) return;

    let previousFocus = null;
    const mobile = () => window.matchMedia('(max-width: 1023px)').matches;
    sidebar.inert = mobile();
    const openDrawer = () => {
        previousFocus = document.activeElement;
        sidebar.dataset.open = 'true';
        backdrop.dataset.open = 'true';
        sidebar.inert = false;
        document.body.classList.add('overflow-hidden');
        closeButton?.focus();
    };
    const closeDrawer = (restoreFocus = true) => {
        sidebar.dataset.open = 'false';
        backdrop.dataset.open = 'false';
        sidebar.inert = true;
        document.body.classList.remove('overflow-hidden');
        document.querySelector('[data-sidebar-open][aria-expanded="true"]')?.setAttribute('aria-expanded', 'false');
        if (restoreFocus && previousFocus instanceof HTMLElement) previousFocus.focus();
    };

    const handleOpenClick = (event) => {
        const trigger = event.target.closest('[data-sidebar-open]');
        if (!trigger) return;
        trigger.setAttribute('aria-expanded', 'true');
        openDrawer();
    };
    document.addEventListener('click', handleOpenClick);
    closeButton?.addEventListener('click', () => closeDrawer());
    backdrop.addEventListener('click', () => closeDrawer());
    sidebar.addEventListener('click', (event) => {
        if (mobile() && event.target.closest('a, form button')) closeDrawer(false);
    });

    collapseButton?.addEventListener('click', () => {
        const collapsed = shell.dataset.sidebarCollapsed !== 'true';
        shell.dataset.sidebarCollapsed = String(collapsed);
        collapseButton.setAttribute('aria-expanded', String(!collapsed));
        collapseButton.setAttribute('aria-label', collapsed ? 'Perluas navigasi' : 'Ciutkan navigasi');
        collapseButton.title = collapsed ? 'Perluas navigasi' : 'Ciutkan navigasi';
    });

    sidebar.querySelectorAll('[data-submenu-toggle]').forEach((button) => {
        const submenu = document.getElementById(button.getAttribute('aria-controls'));
        button.querySelector('[data-chevron]')?.classList.toggle('rotate-90', button.getAttribute('aria-expanded') === 'true');
        button.addEventListener('click', () => {
            if (!submenu) return;
            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!expanded));
            submenu.hidden = expanded;
            button.querySelector('[data-chevron]')?.classList.toggle('rotate-90', !expanded);
        });
    });

    const handleKeydown = (event) => {
        if (!mobile() || sidebar.dataset.open !== 'true') return;
        if (event.key === 'Escape') {
            closeDrawer();
            return;
        }
        if (event.key !== 'Tab') return;
        const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')].filter((element) => !element.closest('[hidden]'));
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    };
    document.addEventListener('keydown', handleKeydown);

    const handleResize = () => {
        if (!mobile()) {
            closeDrawer(false);
            sidebar.inert = false;
        } else if (sidebar.dataset.open !== 'true') {
            sidebar.inert = true;
        }
    };
    window.addEventListener('resize', handleResize);

    window.akOnCleanup?.(() => {
        document.removeEventListener('click', handleOpenClick);
        document.removeEventListener('keydown', handleKeydown);
        window.removeEventListener('resize', handleResize);
        document.body.classList.remove('overflow-hidden');
    });
})();
</script>
