<x-student.layout
    title="Notifikasi"
    active-page="notifications"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
>
    <x-student.page-header
        number="07"
        kicker="Pemberitahuan"
        title="Notifikasi"
        description="Pembaruan materi baru dan evaluasi yang diterbitkan untuk kelas aktif Anda."
    />

    <div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <div id="student-notifications-root" data-endpoint="{{ url('/api/student/notifications') }}" data-read-endpoint="{{ url('/api/student/notifications/read') }}" data-material-base="{{ url('/materi') }}" data-evaluation-base="{{ url('/evaluasi') }}" role="status" aria-live="polite" aria-busy="true">
            <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat notifikasi…</p>
        </div>
    </div>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const root = document.getElementById('student-notifications-root');
            if (!root) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
            let currentItems = [];

            const load = async () => {
                root.setAttribute('aria-busy', 'true');
                try {
                    const res = await fetch(root.dataset.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) throw new Error('Notifikasi belum dapat dimuat.');
                    const json = await res.json();
                    currentItems = Array.isArray(json.data?.items) ? json.data.items : [];
                    const unreadCount = Number(json.data?.unread_count ?? 0);
                    root.setAttribute('aria-busy', 'false');

                    if (!currentItems.length) {
                        root.innerHTML = `<section class="border-y border-ak-line py-12"><h2 class="text-2xl font-semibold text-ak-navy">Belum ada notifikasi</h2><p class="mt-2 text-sm text-ak-muted">Pemberitahuan materi, evaluasi, dan informasi darurat akan tampil di sini.</p></section>`;
                        return;
                    }

                    root.innerHTML = `
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">${unreadCount} belum dibaca</p>
                            ${unreadCount > 0 ? '<button class="min-h-11 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" type="button" data-mark-all>Tandai semua sudah dibaca</button>' : ''}
                        </div>
                        <ul class="divide-y divide-ak-line border-y border-ak-line">
                            ${currentItems.map((item) => {
                                const emergency = item.category === 'emergency';
                                const href = emergency
                                    ? root.dataset.materialBase
                                    : item.category === 'evaluation'
                                    ? `${root.dataset.evaluationBase}/${encodeURIComponent(item.target_id)}`
                                    : `${root.dataset.materialBase}/${encodeURIComponent(item.target_id)}`;
                                const category = emergency ? 'Pemberitahuan darurat' : item.category === 'evaluation' ? 'Evaluasi' : 'Materi';
                                const action = emergency
                                    ? `<button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" type="button" data-read-key="${esc(item.key)}">${item.is_read ? 'Sudah dibaca' : 'Tandai dibaca'}</button>`
                                    : `<a class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${esc(href)}" data-read-key="${esc(item.key)}">Buka</a>`;
                                return `<li class="flex flex-wrap items-start justify-between gap-4 py-5 ${item.is_read ? 'opacity-75' : ''}">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-semibold uppercase tracking-[0.08em] ${item.is_read ? 'text-ak-muted' : 'text-ak-brand'}">${item.is_read ? 'Sudah dibaca' : 'Baru'} · ${category}</p>
                                        <h2 class="mt-1 text-base font-semibold text-ak-navy">${esc(item.title)}</h2>
                                        <p class="mt-1 text-sm text-ak-muted">${esc(item.message)}</p>
                                    </div>
                                    ${action}
                                </li>`;
                            }).join('')}
                        </ul>`;
                } catch (err) {
                    root.setAttribute('aria-busy', 'false');
                    root.innerHTML = `<div class="border-y border-red-200 py-8" role="alert"><p class="text-sm text-red-900">${esc(err.message)}</p><button class="mt-4 min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" type="button" data-retry>Coba lagi</button></div>`;
                }
            };

            root.addEventListener('click', async (e) => {
                if (e.target.closest('[data-retry]')) { load(); return; }
                if (e.target.closest('[data-mark-all]')) {
                    const keys = currentItems.filter((i) => !i.is_read).map((i) => i.key);
                    if (!keys.length) return;
                    await fetch(root.dataset.readEndpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ keys }),
                    });
                    load();
                    return;
                }
                const link = e.target.closest('[data-read-key]');
                if (link) {
                    fetch(root.dataset.readEndpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ keys: [link.dataset.readKey] }),
                    }).catch(() => {});
                }
            });

            load();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
