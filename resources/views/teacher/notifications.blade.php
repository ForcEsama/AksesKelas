<x-teacher.layout title="Notifikasi Guru" :teacher-name="$teacherName">
    <x-teacher.page-header
        number="05"
        kicker="Aktivitas kelas"
        title="Notifikasi Guru"
        description="Pantau pengumpulan evaluasi siswa dan publikasi materi terbaru pada kelas yang Anda ampu."
    />

    <section class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10" aria-labelledby="teacher-notifications-heading">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-ak-line pb-5">
            <div class="flex items-center gap-2" role="group" aria-label="Filter notifikasi">
                <button class="min-h-11 rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white transition-colors" type="button" data-filter="all">Semua</button>
                <button class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-4 text-sm font-medium text-ak-navy transition-colors hover:bg-ak-brand-soft" type="button" data-filter="unread">Belum dibaca</button>
            </div>
            <button class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft hover:text-ak-brand disabled:opacity-50" type="button" id="teacher-mark-all-read" disabled>
                <x-icon name="circle-check" class="size-4 shrink-0" />
                <span>Tandai semua dibaca</span>
            </button>
        </div>

        <h2 class="sr-only" id="teacher-notifications-heading">Daftar notifikasi guru</h2>

        <div id="teacher-notifications-state" role="status" aria-live="polite" aria-busy="true">
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-6 text-sm text-ak-muted">Memuat notifikasi…</div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const listUrl = @json(url('/api/teacher/notifications'));
            const readUrl = @json(url('/api/teacher/notifications/read'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const stateEl = document.getElementById('teacher-notifications-state');
            const markAllBtn = document.getElementById('teacher-mark-all-read');
            const filterButtons = Array.from(document.querySelectorAll('[data-filter]'));

            let allItems = [];
            let currentFilter = 'all';

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const formatTime = (iso) => {
                if (!iso) return '';
                const parsed = new Date(iso);
                if (Number.isNaN(parsed.getTime())) return '';
                return new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }).format(parsed);
            };

            const syncFilterUi = () => {
                filterButtons.forEach((button) => {
                    const active = button.dataset.filter === currentFilter;
                    button.className = active
                        ? 'min-h-11 rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white transition-colors'
                        : 'min-h-11 rounded-xl border border-ak-line bg-ak-surface px-4 text-sm font-medium text-ak-navy transition-colors hover:bg-ak-brand-soft';
                });
            };

            const renderList = () => {
                const visibleItems = currentFilter === 'unread'
                    ? allItems.filter((item) => !item.is_read)
                    : allItems;

                const unreadKeys = allItems.filter((item) => !item.is_read).map((item) => item.key);
                if (markAllBtn) {
                    markAllBtn.disabled = unreadKeys.length === 0;
                }

                if (visibleItems.length === 0) {
                    stateEl.innerHTML = `
                        <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-center">
                            <p class="text-base font-semibold text-ak-navy">${currentFilter === 'unread' ? 'Semua notifikasi sudah dibaca' : 'Belum ada notifikasi kelas'}</p>
                    <p class="mt-2 text-sm text-ak-muted">Pengumpulan evaluasi, materi terbit, dan pemberitahuan darurat untuk akun Anda akan muncul di sini.</p>
                        </div>
                    `;
                    return;
                }

                stateEl.innerHTML = `<div class="grid gap-3">${visibleItems.map((item) => {
                    const badge = item.category === 'emergency' ? 'Pemberitahuan darurat' : item.category === 'submission' ? 'Pengumpulan Tugas' : 'Materi Terbit';
                    return `
                        <article class="ak-surface-elevated flex flex-col gap-4 rounded-2xl border border-ak-line p-5 sm:flex-row sm:items-center sm:justify-between ${item.is_read ? 'opacity-85' : ''}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    ${!item.is_read ? '<span class="size-2.5 rounded-full bg-ak-brand" aria-label="Belum dibaca"></span>' : ''}
                                    <span class="rounded-full bg-ak-brand-soft px-2.5 py-0.5 text-xs font-semibold text-ak-brand">${escapeHtml(badge)}</span>
                                    <span class="text-xs text-ak-muted">${escapeHtml(formatTime(item.timestamp))}</span>
                                </div>
                                <h3 class="mt-2 text-base font-semibold text-ak-navy">${escapeHtml(item.title)}</h3>
                                <p class="mt-1 text-sm text-ak-muted">${escapeHtml(item.message)}</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                ${!item.is_read ? `<button type="button" class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-3.5 text-xs font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft" data-mark-one="${escapeHtml(item.key)}">Tandai dibaca</button>` : ''}
                                ${item.action_url ? `<a class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-ak-brand px-4 text-xs font-semibold text-white transition-colors hover:bg-ak-brand-dark" href="${escapeHtml(item.action_url)}">${escapeHtml(item.action_label || 'Buka')}</a>` : ''}
                            </div>
                        </article>
                    `;
                }).join('')}</div>`;
            };

            const markRead = async (keys) => {
                if (!Array.isArray(keys) || keys.length === 0) return;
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
                allItems = allItems.map((item) => keys.includes(item.key) ? { ...item, is_read: true } : item);
                renderList();
            };

            const loadNotifications = async () => {
                stateEl.setAttribute('aria-busy', 'true');
                try {
                    const response = await fetch(listUrl, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();
                    if (!response.ok) {
                        throw new Error(payload?.message || 'Gagal memuat notifikasi.');
                    }
                    allItems = Array.isArray(payload?.data?.items) ? payload.data.items : [];
                    renderList();
                } catch (error) {
                    stateEl.innerHTML = `
                        <div class="rounded-2xl border border-red-300 bg-red-50 p-6 text-sm text-red-900" role="alert">
                            <p class="font-semibold">Tidak dapat memuat notifikasi</p>
                            <p class="mt-1">${escapeHtml(error.message || 'Terjadi kesalahan saat menghubungi server.')}</p>
                        </div>
                    `;
                } finally {
                    stateEl.setAttribute('aria-busy', 'false');
                }
            };

            filterButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    currentFilter = button.dataset.filter || 'all';
                    syncFilterUi();
                    renderList();
                });
            });

            markAllBtn?.addEventListener('click', () => {
                const unreadKeys = allItems.filter((item) => !item.is_read).map((item) => item.key);
                markRead(unreadKeys);
            });

            stateEl?.addEventListener('click', (event) => {
                const button = event.target.closest('[data-mark-one]');
                if (!button) return;
                markRead([button.getAttribute('data-mark-one')]);
            });

            syncFilterUi();
            loadNotifications();
        })();
        </script>
    </x-slot:bodyEnd>
</x-teacher.layout>
