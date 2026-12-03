const container = document.querySelector('#dashboard-materials');

if (container) {
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);

    const render = (items) => {
        container.setAttribute('aria-busy', 'false');

        if (items.length === 0) {
            container.innerHTML = '<div class="rounded-xl border border-ak-line bg-ak-surface p-6 md:col-span-2 xl:col-span-3"><h3 class="font-semibold text-ak-navy">Belum ada materi</h3><p class="mt-1 text-sm leading-6 text-ak-muted">Materi akan muncul setelah guru menerbitkannya untuk kelas Anda.</p><a class="mt-4 inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="' + escapeHtml(container.dataset.classUrl) + '">Lihat kelas</a></div>';
            return;
        }

        container.innerHTML = items.slice(0, 3).map((material) => {
            const type = String(material.content_type || 'text');
            const typeLabel = ({ text: 'Teks', pdf: 'PDF', image: 'Gambar', video: 'Video', link: 'Tautan' })[type] || 'Materi';
            const href = container.dataset.detailUrl + '/' + encodeURIComponent(material.id);

            return '<article class="flex min-h-48 flex-col rounded-xl border border-ak-line bg-ak-surface p-5 transition-colors hover:border-ak-brand"><p class="text-xs font-semibold text-ak-teal-dark">' + escapeHtml(material.subject?.name || 'Mata pelajaran') + '</p><h3 class="mt-2 text-base font-semibold leading-6 text-ak-navy">' + escapeHtml(material.title) + '</h3>' + (material.description ? '<p class="mt-2 line-clamp-3 text-sm leading-6 text-ak-muted">' + escapeHtml(material.description) + '</p>' : '') + '<div class="mt-auto flex items-center justify-between gap-3 pt-5"><span class="rounded-md bg-ak-brand-soft px-2.5 py-1 text-xs font-medium text-ak-brand">' + typeLabel + '</span><a class="inline-flex min-h-11 items-center gap-1 rounded-lg px-2 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="' + escapeHtml(href) + '">Buka materi</a></div></article>';
        }).join('');
    };

    const load = async () => {
        container.setAttribute('aria-busy', 'true');
        container.innerHTML = '<p class="rounded-xl border border-ak-line bg-ak-surface p-5 text-sm text-ak-muted">Memuat materi pembelajaran…</p>';

        try {
            const response = await fetch(container.dataset.endpoint + '?per_page=3', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Materi belum dapat dimuat. Coba lagi.');
            const body = await response.json();
            render(Array.isArray(body.data?.data) ? body.data.data : []);
        } catch (error) {
            container.setAttribute('aria-busy', 'false');
            container.innerHTML = '<div class="rounded-xl border border-red-200 bg-white p-6 md:col-span-2 xl:col-span-3" role="alert"><h3 class="font-semibold text-ak-navy">Materi belum dapat dimuat</h3><p class="mt-1 text-sm leading-6 text-ak-muted">' + escapeHtml(error.message) + '</p><button class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>Coba lagi</button></div>';
        }
    };

    container.addEventListener('click', (event) => {
        if (event.target.closest('[data-retry]')) load();
    });

    load();
}
