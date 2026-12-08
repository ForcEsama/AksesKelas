import { registerPage } from './ak-lifecycle';

registerPage('teacher-evaluation-grading', () => {
const root = document.getElementById('evaluation-grading');

if (!root) return;
    const apiBase = root.dataset.apiBase;
    const feedback = document.getElementById('grading-feedback');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
    const request = async (url, method = 'GET', body = null) => {
        const response = await fetch(url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body === null ? undefined : JSON.stringify(body) });
        const payload = await response.json().catch(() => null);
        if (response.status === 401) window.location.assign('/login');
        if (!response.ok) throw new Error(payload?.message || 'Permintaan belum dapat diproses.');
        return payload?.data;
    };
    const announce = (message, failed = false) => {
        feedback.textContent = message;
        feedback.className = `rounded-lg border p-4 text-sm ${failed ? 'border-red-300 bg-red-50 text-red-900' : 'border-ak-line bg-white text-ak-navy'}`;
        feedback.focus();
    };
    let currentPage = 1;
    const renderList = async (targetPage = 1) => {
        currentPage = targetPage;
        root.setAttribute('aria-busy', 'true');
        const params = new URLSearchParams({ per_page: '20', page: String(currentPage) });
        const grading = document.getElementById('grading-filter')?.value;
        const publication = document.getElementById('publication-filter')?.value;
        const search = document.getElementById('grading-search')?.value.trim();
        if (grading) params.set('grading_status', grading);
        if (publication) params.set('publication_status', publication);
        if (search) params.set('search', search);
        try {
            const data = await request(`${apiBase}/submissions?${params}`);
            const rows = data.items || [];
            const eligibleIds = rows.filter((row) => row.grading_status === 'complete' && row.publication_status === 'unpublished').map((row) => row.id);
            root.innerHTML = `<dl class="grid gap-3 border-y border-ak-line py-4 text-sm sm:grid-cols-2 xl:grid-cols-5"><div><dt class="text-ak-muted">Kiriman terkirim</dt><dd class="mt-1 text-xl font-semibold">${data.summary?.submitted_count ?? 0}</dd></div><div><dt class="text-ak-muted">Jawaban uraian menunggu nilai</dt><dd class="mt-1 text-xl font-semibold">${data.summary?.pending_manual_answers ?? 0}</dd></div><div><dt class="text-ak-muted">Penilaian lengkap</dt><dd class="mt-1 text-xl font-semibold">${data.summary?.fully_graded_submissions ?? 0}</dd></div><div><dt class="text-ak-muted">Hasil terbit</dt><dd class="mt-1 text-xl font-semibold">${data.summary?.published_results ?? 0}</dd></div><div><dt class="text-ak-muted">Menunggu penerbitan</dt><dd class="mt-1 text-xl font-semibold">${data.summary?.awaiting_publication ?? 0}</dd></div></dl><div class="flex flex-wrap items-end justify-between gap-4 border-b border-ak-line pb-4"><div><h2 class="text-xl font-semibold">Kiriman siswa</h2><p class="mt-1 text-sm text-ak-muted">${data.pagination?.total ?? rows.length} kiriman sesuai filter</p></div><div class="flex flex-wrap gap-3"><label class="grid gap-1 text-sm" for="grading-search">Cari siswa<input id="grading-search" class="min-h-11 rounded-lg border border-ak-line bg-white px-3" type="search" maxlength="120" value="${esc(search)}"></label><label class="grid gap-1 text-sm" for="grading-filter">Penilaian<select id="grading-filter" class="min-h-11 rounded-lg border border-ak-line bg-white px-3"><option value="">Semua</option><option value="pending" ${grading === 'pending' ? 'selected' : ''}>Menunggu nilai</option><option value="complete" ${grading === 'complete' ? 'selected' : ''}>Lengkap</option></select></label><label class="grid gap-1 text-sm" for="publication-filter">Hasil<select id="publication-filter" class="min-h-11 rounded-lg border border-ak-line bg-white px-3"><option value="">Semua</option><option value="unpublished" ${publication === 'unpublished' ? 'selected' : ''}>Belum diterbitkan</option><option value="published" ${publication === 'published' ? 'selected' : ''}>Diterbitkan</option></select></label></div></div>${rows.length ? `<div class="overflow-x-auto"><table class="w-full min-w-[44rem] text-left text-sm"><thead class="border-b border-ak-line text-ak-muted"><tr><th class="py-3 pr-4">Siswa</th><th class="py-3 pr-4">Dikirim</th><th class="py-3 pr-4">Penilaian</th><th class="py-3 pr-4">Hasil</th><th class="py-3">Tindakan</th></tr></thead><tbody>${rows.map((row) => `<tr class="border-b border-ak-line"><td class="py-4 pr-4 font-medium">${esc(row.student?.name)}</td><td class="py-4 pr-4">${esc(new Date(row.submitted_at).toLocaleString('id-ID'))}</td><td class="py-4 pr-4">${row.grading_status === 'complete' ? 'Lengkap' : `${row.ungraded_count} jawaban belum dinilai`}</td><td class="py-4 pr-4">${row.publication_status === 'published' ? 'Diterbitkan' : 'Belum diterbitkan'}</td><td class="py-4"><a class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${root.dataset.listUrl}/${row.id}">Periksa jawaban</a></td></tr>`).join('')}</tbody></table></div>${data.pagination?.last_page > 1 ? `<nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Halaman kiriman"><span>Halaman ${data.pagination.current_page} dari ${data.pagination.last_page}</span><div class="flex gap-2">${data.pagination.current_page > 1 ? '<button class="min-h-11 rounded-lg border border-ak-line px-3" data-page="-1">Sebelumnya</button>' : ''}${data.pagination.current_page < data.pagination.last_page ? '<button class="min-h-11 rounded-lg border border-ak-line px-3" data-page="1">Berikutnya</button>' : ''}</div></nav>` : ''}${eligibleIds.length ? `<button class="min-h-11 rounded-lg bg-ak-brand px-4 font-semibold text-white" data-publish-selected>Terbitkan ${eligibleIds.length} hasil lengkap pada halaman ini</button>` : ''}` : '<div class="border-y border-ak-line py-10"><h2 class="text-lg font-semibold">Belum ada kiriman</h2><p class="mt-2 text-sm text-ak-muted">Kiriman siswa akan tampil setelah evaluasi dikerjakan.</p></div>'}`;
            root.setAttribute('aria-busy', 'false');
            for (const id of ['grading-search', 'grading-filter', 'publication-filter']) document.getElementById(id)?.addEventListener('change', () => renderList(1));
            root.querySelectorAll('[data-page]').forEach((button) => button.addEventListener('click', async () => {
                await renderList(Number(data.pagination.current_page) + Number(button.dataset.page));
            }));
            root.querySelector('[data-publish-selected]')?.addEventListener('click', async () => {
                if (!window.confirm('Terbitkan hasil untuk semua kiriman yang sudah dinilai lengkap? Kiriman yang belum lengkap tetap tidak diterbitkan.')) return;
                try { await request(`${apiBase}/results/publish`, 'POST', { confirmed: true, attempt_ids: eligibleIds }); announce('Hasil yang memenuhi syarat pada halaman ini telah diterbitkan.'); await renderList(currentPage); } catch (error) { announce(error.message, true); }
            });
        } catch (error) { root.innerHTML = `<div class="border-y border-red-200 py-8" role="alert"><p>${esc(error.message)}</p><button class="mt-3 min-h-11 rounded-lg border border-ak-line px-4" data-retry>Coba lagi</button></div>`; root.querySelector('[data-retry]')?.addEventListener('click', renderList); root.setAttribute('aria-busy', 'false'); }
    };
    const renderSubmission = async (id) => {
        try {
            const data = await request(`${apiBase}/submissions/${id}`);
            const submission = data.submission;
            root.innerHTML = `<a class="inline-flex min-h-11 items-center text-sm font-semibold text-ak-brand" href="${root.dataset.listUrl}">Kembali ke kiriman</a><header class="my-5 border-b border-ak-line pb-4"><h2 class="text-2xl font-semibold">${esc(submission.student.name)}</h2><p class="mt-2 text-sm text-ak-muted">Dikirim ${esc(new Date(submission.submitted_at).toLocaleString('id-ID'))} · ${esc(submission.grading_status === 'complete' ? 'Penilaian lengkap' : `${submission.ungraded_count} jawaban belum dinilai`)}</p></header>${submission.pending_objective_count > 0 && submission.publication_status === 'unpublished' ? '<button class="mb-4 min-h-11 rounded-lg border border-ak-line px-4 font-semibold" data-initialize-objective>Siapkan nilai otomatis untuk kiriman lama</button>' : ''}<ol class="divide-y divide-ak-line">${data.questions.map((q) => `<li class="py-6"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">Soal ${q.position} · ${q.type === 'short_answer' ? 'Jawaban singkat' : 'Objektif'}</p><h3 class="mt-2 font-medium leading-7">${esc(q.prompt)}</h3><p class="mt-3 text-sm text-ak-muted">Jawaban siswa: ${esc(q.student_response.answer_text ?? q.student_response.selected_option ?? 'Tidak dijawab')}</p>${q.type === 'short_answer' ? `<form class="mt-4 grid max-w-xl gap-3" data-grade="${q.id}"><label class="grid gap-1 text-sm" for="points-${q.id}">Nilai (maksimal ${esc(q.max_points)})<input id="points-${q.id}" name="points" type="number" min="0" max="${esc(q.max_points)}" step="0.01" required value="${esc(q.points_awarded ?? '')}" class="min-h-11 rounded-lg border border-ak-line bg-white px-3"></label><label class="grid gap-1 text-sm" for="feedback-${q.id}">Umpan balik<textarea id="feedback-${q.id}" name="feedback" maxlength="5000" class="min-h-24 rounded-lg border border-ak-line bg-white p-3">${esc(q.teacher_feedback ?? '')}</textarea></label><button class="min-h-11 justify-self-start rounded-lg bg-ak-brand px-4 font-semibold text-white">Simpan nilai</button></form>` : `<p class="mt-3 text-sm">Nilai otomatis: ${esc(q.automatic_points ?? 'Belum tersedia')} / ${esc(q.max_points)}</p>`}</li>`).join('')}</ol><p class="mt-5 text-sm">Total saat ini: ${esc(submission.earned_points)} / ${esc(submission.maximum_points)}</p>${submission.grading_status === 'complete' && submission.publication_status === 'unpublished' ? '<button class="mt-4 min-h-11 rounded-lg bg-ak-brand px-4 font-semibold text-white" data-publish-one>Terbitkan hasil untuk siswa</button>' : ''}`;
            root.querySelectorAll('ol > li').forEach((item, index) => {
                for (const attachment of data.questions[index]?.attachments || []) {
                    const image = document.createElement('img');
                    image.src = attachment.url;
                    image.alt = attachment.alt_text || '';
                    image.loading = 'lazy';
                    image.className = 'my-3 h-auto max-h-80 max-w-full rounded-lg border border-ak-line object-contain';
                    item.querySelector('h3')?.after(image);
                }
            });
            root.querySelectorAll('[data-grade]').forEach((form) => form.addEventListener('submit', async (event) => { event.preventDefault(); const values = new FormData(form); try { await request(`${apiBase}/submissions/${id}/answers/${form.dataset.grade}`, 'PATCH', { points: values.get('points'), feedback: values.get('feedback') || null }); announce('Nilai tersimpan di server.'); await renderSubmission(id); } catch (error) { announce(error.message, true); } }));
            root.querySelector('[data-initialize-objective]')?.addEventListener('click', async () => { if (!window.confirm('Siapkan nilai objektif untuk kiriman ini menggunakan kunci jawaban yang sudah tersimpan?')) return; try { await request(`${apiBase}/submissions/${id}/initialize-objective-grades`, 'POST', {}); announce('Nilai objektif untuk kiriman ini sudah disiapkan.'); await renderSubmission(id); } catch (error) { announce(error.message, true); } });
            root.querySelector('[data-publish-one]')?.addEventListener('click', async () => { if (!window.confirm('Terbitkan hasil ini kepada siswa? Setelah diterbitkan, hasil tidak dapat diubah.')) return; try { await request(`${apiBase}/submissions/${id}/publish`, 'POST', { confirmed: true }); announce('Hasil telah diterbitkan.'); await renderSubmission(id); } catch (error) { announce(error.message, true); } });
            root.setAttribute('aria-busy', 'false');
        } catch (error) { root.innerHTML = `<p role="alert" class="border-y border-red-200 py-8">${esc(error.message)}</p>`; root.setAttribute('aria-busy', 'false'); }
    };
    root.dataset.attemptId ? renderSubmission(root.dataset.attemptId) : renderList();
});
