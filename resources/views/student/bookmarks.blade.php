<x-student.layout
    title="Bookmark Materi"
    active-page="bookmarks"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
>
    <x-student.page-header
        number="06"
        kicker="Tersinkronisasi"
        title="Bookmark materi"
        description="Daftar materi yang Anda tandai. Penanda tersimpan di akun Anda dan otomatis sinkron antara Website dan Android."
    />

    <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <div id="student-bookmarks-root" data-endpoint="{{ url('/api/student/bookmarks') }}" data-detail-base="{{ url('/materi') }}" data-materials-url="{{ route('student.materials') }}" role="status" aria-live="polite" aria-busy="true">
            <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat daftar bookmark…</p>
        </div>
    </div>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const root = document.getElementById('student-bookmarks-root');
            if (!root) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

            const load = async () => {
                root.setAttribute('aria-busy', 'true');
                try {
                    const res = await fetch(root.dataset.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) throw new Error('Daftar bookmark belum dapat dimuat.');
                    const json = await res.json();
                    const items = Array.isArray(json.data?.items) ? json.data.items : [];
                    root.setAttribute('aria-busy', 'false');

                    if (!items.length) {
                        root.innerHTML = `<section class="border-y border-ak-line py-12"><p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">Bookmark / Kosong</p><h2 class="mt-2 text-2xl font-semibold text-ak-navy">Belum ada materi ditandai</h2><p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">Tekan tombol Simpan penanda pada halaman detail materi untuk menyimpannya di sini.</p><a class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" href="${esc(root.dataset.materialsUrl)}">Jelajahi materi</a></section>`;
                        return;
                    }

                    root.innerHTML = `<ol class="divide-y divide-ak-line border-y border-ak-line">${items.map((item, i) => `
                        <li class="grid gap-4 py-6 sm:grid-cols-[3rem_minmax(0,1fr)_auto] sm:items-start sm:gap-6">
                            <span class="text-2xl font-semibold tabular-nums text-ak-brand">${String(i + 1).padStart(2, '0')}</span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-teal-dark">${esc(item.subject_name)} · ${esc(String(item.content_type || 'text').toUpperCase())}</p>
                                <h2 class="mt-1.5 text-xl font-semibold text-ak-navy"><a class="hover:text-ak-brand" href="${esc(root.dataset.detailBase)}/${encodeURIComponent(item.id)}">${esc(item.title)}</a></h2>
                                ${item.description ? `<p class="mt-1.5 line-clamp-2 text-sm text-ak-muted">${esc(item.description)}</p>` : ''}
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" href="${esc(root.dataset.detailBase)}/${encodeURIComponent(item.id)}">Buka</a>
                                <button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-3 text-sm font-semibold text-ak-muted hover:text-red-800" type="button" data-remove-bookmark="${esc(item.id)}">Hapus</button>
                            </div>
                        </li>`).join('')}</ol>`;
                } catch (err) {
                    root.setAttribute('aria-busy', 'false');
                    root.innerHTML = `<div class="border-y border-red-200 py-8" role="alert"><p class="text-sm text-red-900">${esc(err.message)}</p><button class="mt-4 min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" type="button" data-retry>Coba lagi</button></div>`;
                }
            };

            root.addEventListener('click', async (e) => {
                if (e.target.closest('[data-retry]')) { load(); return; }
                const removeBtn = e.target.closest('[data-remove-bookmark]');
                if (!removeBtn) return;
                removeBtn.disabled = true;
                await fetch(`/api/student/materials/${encodeURIComponent(removeBtn.dataset.removeBookmark)}/bookmark`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                });
                load();
            });

            load();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
