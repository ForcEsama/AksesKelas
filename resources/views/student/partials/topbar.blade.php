@php
    $studentName = $studentName ?? auth()->user()?->name ?? 'Siswa';
    $studentFirstName = explode(' ', trim($studentName))[0] ?: 'Siswa';
    $studentInitials = collect(explode(' ', trim($studentName)))
        ->filter()
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $activeKey = $activePage ?? null;
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Beranda', 'route' => 'student.dashboard', 'matches' => ['dashboard']],
        ['key' => 'my-class', 'label' => 'Kelas Saya', 'route' => 'student.my-class', 'matches' => ['my-class']],
        ['key' => 'materials', 'label' => 'Materi & Evaluasi', 'route' => 'student.materials', 'matches' => ['materials', 'evaluations']],
        ['key' => 'progress', 'label' => 'Progres', 'route' => 'student.progress', 'matches' => ['progress']],
    ];
    $accountMenuItems = [
        ['key' => 'learning-plan', 'label' => 'Rencana Belajar', 'icon' => 'calendar-days', 'route' => 'student.learning-plan'],
        ['key' => 'bookmarks', 'label' => 'Bookmark Materi', 'icon' => 'bookmark', 'route' => 'student.bookmarks'],
        ['key' => 'profile', 'label' => 'Profil Saya', 'icon' => 'user-round', 'route' => 'student.profile'],
        ['key' => 'accessibility-settings', 'label' => 'Pengaturan Aksesibilitas', 'icon' => 'accessibility', 'route' => 'student.accessibility-settings'],
    ];
    $isAccountMenuActive = in_array($activeKey, ['learning-plan', 'bookmarks', 'profile', 'accessibility-settings'], true);
@endphp

<header class="ak-nav-shell z-30" data-ak-navbar>
    <div class="ak-nav-bar">
    <div class="mx-auto flex min-h-16 w-full max-w-7xl items-center gap-4 px-4 sm:px-7 lg:px-10">
        <a class="flex min-h-11 shrink-0 items-center rounded-lg no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.dashboard') }}" aria-label="AksesKelas, beranda siswa">
            <x-brand-logo />
        </a>

        <nav class="relative ml-6 hidden items-center gap-1 lg:flex" aria-label="Menu siswa" data-ak-nav-track>
            <span class="ak-nav-indicator" data-ak-nav-indicator aria-hidden="true"></span>
            @foreach ($navItems as $item)
                @php $isNavActive = in_array($activeKey, $item['matches'], true); @endphp
                <a
                    class="ak-nav-link flex min-h-11 items-center rounded-lg px-3.5 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $isNavActive ? 'font-semibold text-ak-brand' : 'font-medium text-ak-ink hover:text-ak-brand' }}"
                    href="{{ route($item['route']) }}"
                    @if ($isNavActive) aria-current="page" @endif
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
            <x-theme-toggle />
            <button
                type="button"
                class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activeKey === 'notifications' ? 'bg-ak-brand-soft font-semibold text-ak-brand' : '' }}"
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-controls="ak-student-notif-sheet"
                aria-label="Buka notifikasi"
                title="Notifikasi"
                data-ak-notif-trigger
            >
                <x-icon name="bell" class="size-5 shrink-0" />
                <span class="hidden absolute right-2.5 top-2.5 size-2 rounded-full bg-ak-brand ring-2 ring-ak-surface" data-ak-notif-dot aria-hidden="true"></span>
            </button>

            <div class="relative" data-ak-account-menu-root>
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-2 py-1 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $isAccountMenuActive ? 'border-ak-brand/30 bg-ak-brand-soft/80 text-ak-brand' : 'border-ak-line bg-ak-surface text-ak-navy hover:border-ak-brand/25 hover:bg-ak-brand-soft/50' }}"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    aria-controls="ak-student-account-menu"
                    aria-label="Menu akun {{ $studentName }}"
                    title="Menu akun"
                    data-ak-account-menu-trigger
                >
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-ak-brand-soft text-xs font-bold text-ak-brand" aria-hidden="true">{{ $studentInitials }}</span>
                    <span class="hidden max-w-28 truncate text-sm font-medium text-ak-navy sm:inline">{{ $studentFirstName }}</span>
                    <x-icon name="chevron-right" class="size-4 shrink-0 rotate-90 text-ak-muted transition-transform motion-reduce:transition-none" data-ak-account-menu-chevron />
                </button>

                <div
                    id="ak-student-account-menu"
                    class="absolute right-0 top-[calc(100%+0.5rem)] z-50 hidden w-64 rounded-2xl border border-ak-line bg-ak-surface p-1.5 shadow-lg shadow-ak-navy/10"
                    role="menu"
                    aria-label="Menu akun siswa"
                    data-ak-account-menu-panel
                >
                    <div class="border-b border-ak-line px-3 py-2.5">
                        <p class="truncate text-sm font-semibold text-ak-navy">{{ $studentName }}</p>
                        <p class="text-xs text-ak-muted">Akun Siswa</p>
                    </div>

                    <div class="py-1">
                        @foreach ($accountMenuItems as $menuItem)
                            <a
                                class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activeKey === $menuItem['key'] ? 'bg-ak-brand-soft font-semibold text-ak-brand' : 'font-medium text-ak-ink hover:bg-ak-brand-soft/70 hover:text-ak-brand' }}"
                                href="{{ route($menuItem['route']) }}"
                                role="menuitem"
                                @if ($activeKey === $menuItem['key']) aria-current="page" @endif
                            >
                                <x-icon :name="$menuItem['icon']" class="size-4 shrink-0" />
                                <span>{{ $menuItem['label'] }}</span>
                            </a>
                        @endforeach
                    </div>

                    <div class="border-t border-ak-line pt-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                class="flex min-h-11 w-full items-center gap-2.5 rounded-xl px-3 text-sm font-medium text-ak-muted transition-colors hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                                type="submit"
                                role="menuitem"
                            >
                                <x-icon name="log-out" class="size-4 shrink-0" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ak-nav-progress-track" aria-hidden="true">
        <span class="ak-nav-progress-fill" data-ak-nav-progress></span>
    </div>
    </div>
</header>

<div class="fixed inset-0 z-50 hidden" id="ak-student-notif-sheet" role="dialog" aria-modal="true" aria-labelledby="ak-notif-sheet-title" data-ak-notif-sheet>
    <div class="fixed inset-0 bg-slate-950/45 backdrop-blur-[1px] transition-opacity motion-reduce:transition-none" data-ak-notif-backdrop></div>
    <div class="fixed inset-y-0 right-0 flex w-full max-w-md translate-x-full flex-col border-l border-ak-line bg-ak-surface shadow-2xl transition-transform duration-200 ease-out motion-reduce:transition-none" data-ak-notif-panel>
        <div class="flex items-center justify-between gap-3 border-b border-ak-line px-5 py-4">
            <div class="flex min-w-0 items-center gap-2.5">
                <h2 class="text-base font-semibold tracking-tight text-ak-navy" id="ak-notif-sheet-title">Notifikasi</h2>
                <span class="hidden rounded-full bg-ak-brand-soft px-2 py-0.5 text-xs font-semibold tabular-nums text-ak-brand" data-ak-notif-count>0</span>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <button
                    type="button"
                    class="hidden min-h-10 rounded-lg px-2.5 text-xs font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                    data-ak-notif-mark-all
                >
                    Tandai dibaca
                </button>
                <button
                    type="button"
                    class="inline-flex size-11 items-center justify-center rounded-lg text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                    aria-label="Tutup panel notifikasi"
                    title="Tutup"
                    data-ak-notif-close
                >
                    <x-icon name="x" class="size-5 shrink-0" />
                </button>
            </div>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4" data-ak-notif-body role="status" aria-live="polite">
            <p class="py-8 text-center text-sm text-ak-muted">Memuat notifikasi…</p>
        </div>

        <div class="border-t border-ak-line px-5 py-3">
            <a
                class="flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                href="{{ route('student.notifications') }}"
                data-ak-notif-full-link
            >
                <span>Buka halaman notifikasi</span>
                <x-icon name="arrow-right" class="size-4 shrink-0" />
            </a>
        </div>
    </div>
</div>

<script>
(() => {
    const notifTrigger = document.querySelector('[data-ak-notif-trigger]');
    const notifSheet = document.querySelector('[data-ak-notif-sheet]');
    const notifPanel = notifSheet?.querySelector('[data-ak-notif-panel]');
    const notifBackdrop = notifSheet?.querySelector('[data-ak-notif-backdrop]');
    const notifClose = notifSheet?.querySelector('[data-ak-notif-close]');
    const notifBody = notifSheet?.querySelector('[data-ak-notif-body]');
    const notifDot = notifTrigger?.querySelector('[data-ak-notif-dot]');
    const notifCount = notifSheet?.querySelector('[data-ak-notif-count]');
    const notifMarkAll = notifSheet?.querySelector('[data-ak-notif-mark-all]');
    const notifFullLink = notifSheet?.querySelector('[data-ak-notif-full-link]');

    const listUrl = @json(url('/api/student/notifications'));
    const readUrl = @json(url('/api/student/notifications/read'));
    const materialBaseUrl = @json(url('/materi'));
    const notificationsUrl = @json(route('student.notifications'));
    const evaluationsUrl = @json(route('student.evaluations'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let notifItems = [];
    let notifOpen = false;
    let closeTimer = null;

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatTime = (iso) => {
        if (!iso) return '';
        const date = new Date(iso);
        if (Number.isNaN(date.getTime())) return '';
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    };

    const updateBadge = () => {
        const unread = notifItems.filter((item) => !item.is_read).length;
        notifDot?.classList.toggle('hidden', unread === 0);
        if (notifCount) {
            notifCount.textContent = String(unread);
            notifCount.classList.toggle('hidden', unread === 0);
        }
        notifMarkAll?.classList.toggle('hidden', unread === 0);
    };

    const renderNotifications = () => {
        if (!notifBody) return;
        updateBadge();

        if (notifItems.length === 0) {
            notifBody.innerHTML = `
                <div class="rounded-2xl border border-ak-line bg-ak-paper/50 p-6 text-center">
                    <p class="text-sm font-semibold text-ak-navy">Belum ada notifikasi</p>
                    <p class="mt-1 text-xs leading-5 text-ak-muted">Pembaruan materi dan evaluasi kelas Anda akan muncul di sini.</p>
                </div>
            `;
            return;
        }

        notifBody.innerHTML = `<div class="grid gap-2.5">${notifItems.map((item) => {
            const href = item.category === 'emergency'
                ? notificationsUrl
                : item.category === 'evaluation'
                ? evaluationsUrl
                : `${materialBaseUrl}/${encodeURIComponent(item.target_id ?? '')}`;
            const badge = item.category === 'emergency' ? 'Darurat' : item.category === 'evaluation' ? 'Evaluasi' : 'Materi';
            return `
                <a
                    href="${escapeHtml(href)}"
                    data-ak-notif-item-key="${escapeHtml(item.key)}"
                    class="block rounded-xl border p-3.5 transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand ${item.is_read ? 'border-ak-line bg-ak-surface opacity-85' : 'border-ak-brand/30 bg-ak-brand-soft/30'}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.08em] text-ak-brand">
                            ${!item.is_read ? '<span class="size-2 rounded-full bg-ak-brand" aria-hidden="true"></span>' : ''}
                            <span>${escapeHtml(badge)}</span>
                        </span>
                        <span class="text-[11px] text-ak-muted">${escapeHtml(formatTime(item.timestamp))}</span>
                    </div>
                    <p class="mt-1.5 text-sm font-semibold text-ak-navy">${escapeHtml(item.title)}</p>
                    <p class="mt-1 text-xs leading-5 text-ak-muted">${escapeHtml(item.message)}</p>
                </a>
            `;
        }).join('')}</div>`;
    };

    const NOTIF_CACHE_KEY = 'ak_student_notifs_cache_v1';
    const NOTIF_CACHE_TTL_MS = 45000;

    const loadNotifications = async (force = false) => {
        if (!notifBody) return;
        if (!force) {
            try {
                const raw = window.sessionStorage.getItem(NOTIF_CACHE_KEY);
                if (raw) {
                    const cached = JSON.parse(raw);
                    if (cached && Date.now() - cached.ts < NOTIF_CACHE_TTL_MS && Array.isArray(cached.items)) {
                        notifItems = cached.items;
                        renderNotifications();
                        return;
                    }
                }
            } catch (_) {}
        }
        try {
            const response = await fetch(listUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload?.message || 'Gagal memuat notifikasi.');
            }
            notifItems = Array.isArray(payload?.data?.items) ? payload.data.items : [];
            try {
                window.sessionStorage.setItem(NOTIF_CACHE_KEY, JSON.stringify({ ts: Date.now(), items: notifItems }));
            } catch (_) {}
            renderNotifications();
        } catch (error) {
            notifBody.innerHTML = `
                <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-xs text-red-900" role="alert">
                    ${escapeHtml(error.message || 'Tidak dapat memuat notifikasi.')}
                </div>
            `;
        }
    };

    const markReadKeys = async (keys) => {
        if (!Array.isArray(keys) || keys.length === 0) return;
        notifItems = notifItems.map((item) => keys.includes(item.key) ? { ...item, is_read: true } : item);
        try {
            window.sessionStorage.setItem(NOTIF_CACHE_KEY, JSON.stringify({ ts: Date.now(), items: notifItems }));
        } catch (_) {}
        renderNotifications();
        try {
            await fetch(readUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ keys }),
            });
        } catch (_) {
            // Keep optimistic UI state on transient network errors.
        }
    };

    const openNotifSheet = () => {
        if (!notifSheet || !notifPanel || !notifTrigger) return;
        window.clearTimeout(closeTimer);
        notifOpen = true;
        notifSheet.classList.remove('hidden');
        notifTrigger.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        window.requestAnimationFrame(() => {
            notifPanel.classList.remove('translate-x-full');
        });
        loadNotifications();
        notifClose?.focus();
    };

    const closeNotifSheet = (restoreFocus = true) => {
        if (!notifSheet || !notifPanel || !notifTrigger || !notifOpen) return;
        notifOpen = false;
        notifTrigger.setAttribute('aria-expanded', 'false');
        notifPanel.classList.add('translate-x-full');
        document.body.classList.remove('overflow-hidden');
        closeTimer = window.setTimeout(() => {
            if (!notifOpen) {
                notifSheet.classList.add('hidden');
            }
        }, 210);
        if (restoreFocus) {
            notifTrigger.focus();
        }
    };

    const handleNotifTrigger = (event) => {
        event.stopPropagation();
        if (notifOpen) {
            closeNotifSheet();
        } else {
            openNotifSheet();
        }
    };

    const handleNotifKeyDown = (event) => {
        if (event.key === 'Escape' && notifOpen) {
            closeNotifSheet();
        }
    };

    const handleNotifBodyClick = (event) => {
        const link = event.target.closest('[data-ak-notif-item-key]');
        if (!link) return;
        const key = link.getAttribute('data-ak-notif-item-key');
        if (key) {
            markReadKeys([key]);
        }
        closeNotifSheet(false);
    };

    notifTrigger?.addEventListener('click', handleNotifTrigger);
    notifBackdrop?.addEventListener('click', () => closeNotifSheet());
    notifClose?.addEventListener('click', () => closeNotifSheet());
    notifFullLink?.addEventListener('click', () => closeNotifSheet(false));
    notifBody?.addEventListener('click', handleNotifBodyClick);
    notifMarkAll?.addEventListener('click', () => {
        const unreadKeys = notifItems.filter((item) => !item.is_read).map((item) => item.key);
        markReadKeys(unreadKeys);
    });
    document.addEventListener('keydown', handleNotifKeyDown);

    window.akOnCleanup?.(() => {
        window.clearTimeout(closeTimer);
        document.body.classList.remove('overflow-hidden');
        document.removeEventListener('keydown', handleNotifKeyDown);
    });
})();
</script>

<script>
(() => {
    const root = document.querySelector('[data-ak-account-menu-root]');
    if (!root) {
        return;
    }

    const trigger = root.querySelector('[data-ak-account-menu-trigger]');
    const panel = root.querySelector('[data-ak-account-menu-panel]');
    const chevron = root.querySelector('[data-ak-account-menu-chevron]');
    if (!trigger || !panel) {
        return;
    }

    const setOpen = (isOpen) => {
        panel.classList.toggle('hidden', !isOpen);
        trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (chevron) {
            chevron.classList.toggle('rotate-90', !isOpen);
            chevron.classList.toggle('-rotate-90', isOpen);
        }
    };

    const handleTriggerClick = (event) => {
        event.stopPropagation();
        const currentlyOpen = trigger.getAttribute('aria-expanded') === 'true';
        setOpen(!currentlyOpen);
    };

    const handleDocumentClick = (event) => {
        if (!root.contains(event.target)) {
            setOpen(false);
        }
    };

    const handleKeyDown = (event) => {
        if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            trigger.focus();
        }
    };

    const handlePanelClick = (event) => {
        if (event.target.closest('a[href]')) {
            setOpen(false);
        }
    };

    trigger.addEventListener('click', handleTriggerClick);
    panel.addEventListener('click', handlePanelClick);
    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleKeyDown);

    window.akOnCleanup?.(() => {
        trigger.removeEventListener('click', handleTriggerClick);
        panel.removeEventListener('click', handlePanelClick);
        document.removeEventListener('click', handleDocumentClick);
        document.removeEventListener('keydown', handleKeyDown);
    });
})();
</script>
