import { registerPage } from './ak-lifecycle';

registerPage('student-recommendations', () => {
    const root = document.querySelector('#student-recommendations-page');
    const subjectSelect = document.querySelector('#recommendation-subject');
    if (!root || !subjectSelect) return;

    const labels = {
        continue_learning: 'Lanjutkan belajar',
        bookmarked: 'Materi tersimpan',
        simplified: 'Versi sederhana tersedia',
        review: 'Tinjau kembali',
        recently_published: 'Baru diterbitkan',
        recommended: 'Disarankan untuk Anda',
    };
    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);

    const render = (payload) => {
        const sections = payload?.sections ?? {};
        root.setAttribute('aria-busy', 'false');
        for (const subject of payload?.subjects ?? []) {
            if ([...subjectSelect.options].some((option) => option.value === String(subject.id))) continue;
            subjectSelect.add(new Option(subject.name, subject.id));
        }
        const content = Object.entries(labels).map(([key, title]) => {
            const items = sections[key] ?? [];
            if (!items.length) return '';
            return `<section aria-labelledby="rec-${key}"><h2 id="rec-${key}" class="border-b border-ak-line pb-3 text-xl font-semibold text-ak-navy">${title}</h2><ol class="divide-y divide-ak-line">${items.map((item, index) => {
                const href = `${root.dataset.detailUrl}/${encodeURIComponent(item.id)}`;
                const format = ({ text: 'Teks', pdf: 'PDF', image: 'Gambar', video: 'Video', link: 'Tautan' })[item.content_type] ?? 'Materi';
                const progress = item.is_completed ? 'Selesai' : 'Belum selesai';
                return `<li class="grid gap-3 py-5 sm:grid-cols-[2.5rem_minmax(0,1fr)_auto] sm:items-start"><span class="text-lg font-semibold tabular-nums text-ak-brand">${String(index + 1).padStart(2, '0')}</span><div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">${escape(item.subject_name)} · ${format}${item.simplified_available ? ' · Versi sederhana' : ''}</p><h3 class="mt-1 text-lg font-semibold text-ak-navy"><a class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escape(href)}">${escape(item.title)}</a></h3><p class="mt-1 text-sm leading-6 text-ak-muted">${escape(item.reason)}</p><p class="mt-1 text-xs text-ak-muted">Progres: ${progress}</p></div><a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escape(href)}">Buka materi</a></li>`;
            }).join('')}</ol></section>`;
        }).join('');
        root.innerHTML = content || '<section class="border-y border-ak-line py-10"><h2 class="text-xl font-semibold text-ak-navy">Belum ada rekomendasi</h2><p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">Materi yang diterbitkan untuk kelas aktif akan muncul di sini.</p></section>';
    };

    const load = async () => {
        root.setAttribute('aria-busy', 'true');
        root.innerHTML = '<p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat rekomendasi…</p>';
        const params = new URLSearchParams();
        if (subjectSelect.value) params.set('subject_id', subjectSelect.value);
        try {
            const response = await fetch(`${root.dataset.endpoint}${params.size ? `?${params}` : ''}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Rekomendasi belum dapat dimuat. Silakan coba lagi.');
            const body = await response.json();
            render(body.data);
        } catch (error) {
            root.setAttribute('aria-busy', 'false');
            root.innerHTML = `<div class="border-y border-red-200 py-8" role="alert"><h2 class="text-lg font-semibold text-ak-navy">Rekomendasi belum dapat dimuat</h2><p class="mt-1 text-sm text-ak-muted">${escape(error.message)}</p><button class="mt-4 min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>Coba lagi</button></div>`;
        }
    };

    subjectSelect.addEventListener('change', load);
    document.querySelector('[data-refresh]')?.addEventListener('click', load);
    root.addEventListener('click', (event) => { if (event.target.closest('[data-retry]')) load(); });
    load();
});
