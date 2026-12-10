import { registerPage } from './ak-lifecycle';

registerPage('student-dashboard', () => {
const container = document.querySelector('#dashboard-materials');
const recommendationRoot = document.querySelector('#dashboard-recommendations');

if (!container) return;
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
            container.innerHTML = '<div class="border-y border-ak-line py-10"><p class="text-xs font-semibold uppercase tracking-[0.1em] tabular-nums text-ak-teal-dark">Materi / Kosong</p><h3 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy">Belum ada materi</h3><p class="mt-2 max-w-xl text-sm leading-7 text-ak-muted">Materi akan muncul setelah guru menerbitkannya untuk kelas Anda.</p><a class="mt-5 inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="' + escapeHtml(container.dataset.classUrl) + '">Lihat kelas</a></div>';
            return;
        }

        const rows = items.slice(0, 3).map((material, index) => {
            const type = String(material.content_type || 'text');
            const typeLabel = ({ text: 'Teks', pdf: 'PDF', image: 'Gambar', video: 'Video', link: 'Tautan' })[type] || 'Materi';
            const href = container.dataset.detailUrl + '/' + encodeURIComponent(material.id);
            const number = String(index + 1).padStart(2, '0');

            return '<li class="grid gap-4 py-7 transition-colors sm:grid-cols-[3.5rem_minmax(0,1fr)_auto] sm:items-start sm:gap-6"><span class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-ak-brand sm:pt-1">' + number + '</span><div class="min-w-0"><div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold uppercase tracking-[0.06em] text-ak-teal-dark"><span>' + escapeHtml(material.subject?.name || 'Mata pelajaran') + '</span><span aria-hidden="true">·</span><span class="text-ak-muted">' + typeLabel + '</span></div><h3 class="mt-2 text-xl font-semibold leading-snug tracking-tight text-ak-navy sm:text-2xl"><a class="rounded-sm transition-colors hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="' + escapeHtml(href) + '">' + escapeHtml(material.title) + '</a></h3>' + (material.description ? '<p class="mt-2 max-w-2xl line-clamp-2 text-sm leading-6 text-ak-muted">' + escapeHtml(material.description) + '</p>' : '') + '</div><div class="sm:pt-1"><a class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="' + escapeHtml(href) + '">Buka materi</a></div></li>';
        }).join('');

        container.innerHTML = '<ol class="divide-y divide-ak-line border-y border-ak-line">' + rows + '</ol>';
    };

    const load = async () => {
        container.setAttribute('aria-busy', 'true');
        container.innerHTML = '<p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat materi pembelajaran…</p>';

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
            container.innerHTML = '<div class="border-y border-red-200 bg-ak-surface py-8" role="alert"><h3 class="text-lg font-semibold text-ak-navy">Materi belum dapat dimuat</h3><p class="mt-1 text-sm leading-6 text-ak-muted">' + escapeHtml(error.message) + '</p><button class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>Coba lagi</button></div>';
        }
    };

    container.addEventListener('click', (event) => {
        if (event.target.closest('[data-retry]')) load();
    });

    load();

    const loadRecommendations = async () => {
        if (!recommendationRoot) return;
        recommendationRoot.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(recommendationRoot.dataset.endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Rekomendasi belum dapat dimuat.');
            const body = await response.json();
            const data = body.data ?? {};
            const sections = data.sections ?? {};
            const items = [
                ...(sections.continue_learning ?? []),
                ...(sections.recently_published ?? []),
                ...(sections.recommended ?? []),
                ...(sections.simplified ?? []),
                ...(sections.bookmarked ?? []),
            ].slice(0, 3);
            recommendationRoot.setAttribute('aria-busy', 'false');
            if (!items.length) {
                recommendationRoot.innerHTML = '<p class="border-y border-ak-line py-8 text-sm leading-6 text-ak-muted">Belum ada materi yang dapat disarankan. Materi terbit untuk kelas aktif akan muncul di sini.</p>';
                return;
            }
            recommendationRoot.innerHTML = `<ol class="divide-y divide-ak-line border-y border-ak-line">${items.map((item, index) => {
                const href = `${recommendationRoot.dataset.detailUrl}/${encodeURIComponent(item.id)}`;
                return `<li class="grid gap-3 py-5 sm:grid-cols-[2rem_minmax(0,1fr)_auto] sm:items-start"><span class="text-lg font-semibold tabular-nums text-ak-brand">${String(index + 1).padStart(2, '0')}</span><div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">${escapeHtml(item.subject_name)}${item.simplified_available ? ' · Versi sederhana tersedia' : ''}</p><h3 class="mt-1 text-lg font-semibold text-ak-navy"><a class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(href)}">${escapeHtml(item.title)}</a></h3><p class="mt-1 text-sm leading-6 text-ak-muted">${escapeHtml(item.reason)}</p></div><a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(href)}">Buka materi</a></li>`;
            }).join('')}</ol>`;
        } catch (error) {
            recommendationRoot.setAttribute('aria-busy', 'false');
            recommendationRoot.innerHTML = `<div class="border-y border-red-200 py-6" role="alert"><p class="text-sm text-ak-muted">${escapeHtml(error.message)}</p><button type="button" data-recommendation-retry class="mt-3 min-h-11 rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand">Coba lagi</button></div>`;
        }
    };
    recommendationRoot?.addEventListener('click', (event) => {
        if (event.target.closest('[data-recommendation-retry]')) loadRecommendations();
    });
    loadRecommendations();
});
