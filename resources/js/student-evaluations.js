const root = document.getElementById('student-evaluations');

if (root) {
    const mode = root.dataset.mode;
    const statusFilter = document.getElementById('evaluation-status');
    const summary = document.getElementById('evaluation-summary');
    const detailBase = root.dataset.detailBase;
    const apiEndpoint = root.dataset.endpoint;
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
    const labels = { upcoming: 'Akan datang', available: 'Bisa dikerjakan', in_progress: 'Sedang dikerjakan', submitted: 'Sudah dikirim', closed: 'Waktu berakhir', expired: 'Waktu berakhir', archived: 'Diarsipkan' };
    const date = (value) => {
        if (!value) return 'Belum dijadwalkan';
        const parsed = new Date(value);
        return Number.isNaN(parsed.getTime()) ? 'Jadwal belum tersedia' : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(parsed) + ' WIB';
    };
    const api = async (url, options = {}) => {
        let response;
        try {
            response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, ...(options.headers || {}) }, ...options });
        } catch (_) {
            throw new Error('Koneksi terputus. Periksa jaringan lalu coba lagi.');
        }
        let body;
        try { body = response.status === 204 ? {} : await response.json(); } catch (_) { throw new Error('Respons server tidak dapat dibaca. Coba lagi.'); }
        if (response.status === 401) throw new Error('Sesi Anda telah berakhir. Silakan masuk kembali.');
        if (response.status === 403) throw new Error('Akun ini tidak memiliki akses siswa atau sedang tidak aktif.');
        if (response.status === 404) throw new Error('Evaluasi tidak ditemukan atau tidak tersedia untuk kelas Anda.');
        if (response.status === 409) throw new Error(body.message || 'Evaluasi tidak dapat dilanjutkan pada status saat ini.');
        if (!response.ok) throw new Error(body.message || (response.status >= 500 ? 'Server mengalami kendala. Coba lagi beberapa saat.' : 'Permintaan tidak dapat diproses.'));
        return body;
    };
    const showError = (message, retry) => {
        root.setAttribute('aria-busy', 'false');
        root.innerHTML = `<section class="border-y border-red-200 bg-white px-5 py-7" role="alert"><h2 class="text-lg font-semibold text-ak-navy">Evaluasi belum dapat dimuat</h2><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(message)}</p><div class="mt-4 flex flex-wrap gap-3"><button class="min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>Coba lagi</button>${message.startsWith('Sesi Anda') ? `<a class="inline-flex min-h-11 items-center px-3 text-sm font-semibold text-ak-brand" href="${root.dataset.loginUrl}">Masuk kembali</a>` : ''}</div></section>`;
        root.querySelector('[data-retry]')?.addEventListener('click', retry);
    };
    const renderList = async () => {
        root.setAttribute('aria-busy', 'true');
        try {
            const url = new URL(apiEndpoint, window.location.origin);
            if (statusFilter?.value) url.searchParams.set('status', statusFilter.value);
            const body = await api(url);
            const data = body.data || {};
            const items = Array.isArray(data.items) ? data.items : [];
            const pagination = data.pagination || {};
            summary.textContent = `${pagination.total ?? items.length} evaluasi untuk kelas aktif`;
            if (!items.length) {
                root.innerHTML = '<section class="grid gap-3 border-y border-ak-line bg-white py-8"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">Evaluasi / Kosong</p><h2 class="text-xl font-semibold text-ak-navy">Belum ada evaluasi</h2><p class="max-w-2xl text-sm leading-6 text-ak-muted">Evaluasi yang dibagikan untuk kelas aktif Anda akan muncul di sini.</p></section>';
            } else {
                root.innerHTML = `<ol class="divide-y divide-ak-line border-y border-ak-line">${items.map((item, index) => {
                    const action = item.can_resume ? 'Lanjutkan' : item.can_start ? 'Lihat detail' : 'Lihat detail';
                    const resultLink = item.attempt?.submitted_at ? `<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${detailBase}/${encodeURIComponent(item.id)}/hasil">Lihat hasil</a>` : '';
                    return `<li class="grid gap-3 py-5 sm:grid-cols-[3rem_minmax(0,1fr)_auto] sm:items-start"><span class="text-sm font-semibold tabular-nums text-ak-teal-dark">${String(index + 1).padStart(2, '0')}</span><div class="min-w-0"><p class="text-xs font-medium text-ak-muted">${escapeHtml(item.subject?.name || 'Mata pelajaran belum tersedia')} · ${escapeHtml(item.class?.name || 'Kelas belum tersedia')}</p><h2 class="mt-1 text-lg font-semibold text-ak-navy"><a class="rounded-sm hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${detailBase}/${encodeURIComponent(item.id)}">${escapeHtml(item.title)}</a></h2><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(item.instructions || 'Petunjuk belum tersedia.')}</p><p class="mt-2 text-xs text-ak-muted">Guru: ${escapeHtml(item.teacher?.name || 'Belum tersedia')} · ${escapeHtml(item.question_count ?? 'Belum tersedia')} soal · ${escapeHtml(item.maximum_points ?? 'Belum tersedia')} poin</p><p class="mt-2 text-xs text-ak-muted">Mulai ${escapeHtml(date(item.opens_at))} · Batas ${escapeHtml(date(item.closes_at))}</p></div><div class="flex flex-wrap items-center gap-3 sm:justify-end"><span class="rounded-md border border-ak-line px-2.5 py-1 text-xs font-medium text-ak-navy">${escapeHtml(labels[item.student_status] || 'Status belum tersedia')}</span><a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${detailBase}/${encodeURIComponent(item.id)}">${action}</a>${resultLink}</div></li>`;
                }).join('')}</ol>`;
                let page = Number(pagination.current_page || 1);
                const last = Number(pagination.last_page || 1);
                if (page < last) {
                    const more = document.createElement('button');
                    more.className = 'mt-5 min-h-11 rounded-lg border border-ak-line bg-white px-4 text-sm font-semibold text-ak-brand';
                    more.textContent = 'Muat evaluasi berikutnya';
                    more.addEventListener('click', async () => {
                        more.disabled = true;
                        try {
                            page += 1;
                            url.searchParams.set('page', String(page));
                            const next = await api(url);
                            const nextItems = next.data?.items || [];
                            if (nextItems.length) {
                                const list = root.querySelector('ol');
                                list.insertAdjacentHTML('beforeend', nextItems.map((item, offset) => `<li class="grid gap-3 border-t border-ak-line py-5 sm:grid-cols-[3rem_minmax(0,1fr)_auto] sm:items-start"><span class="text-sm font-semibold tabular-nums text-ak-teal-dark">${(page - 1) * Number(pagination.per_page || 15) + offset + 1}</span><div><p class="text-xs text-ak-muted">${escapeHtml(item.subject?.name)} · ${escapeHtml(item.class?.name)}</p><h2 class="mt-1 text-lg font-semibold text-ak-navy"><a href="${detailBase}/${encodeURIComponent(item.id)}">${escapeHtml(item.title)}</a></h2><p class="mt-2 text-sm text-ak-muted">${escapeHtml(item.instructions || 'Petunjuk belum tersedia.')}</p></div><span class="text-xs text-ak-muted">${escapeHtml(labels[item.student_status] || 'Status belum tersedia')}</span></li>`).join(''));
                            }
                            if (page + 1 >= last) more.remove(); else more.disabled = false;
                        } catch (error) { more.disabled = false; more.textContent = error.message; }
                    });
                    root.append(more);
                }
            }
            root.setAttribute('aria-busy', 'false');
        } catch (error) { showError(error.message, renderList); }
    };
    const renderDetail = async () => {
        try {
            const body = await api(apiEndpoint);
            const data = body.data || {};
            const item = data.evaluation || {};
            const canEnter = item.can_start || item.can_resume;
            const action = item.can_resume ? 'Lanjutkan evaluasi' : 'Mulai evaluasi';
            const resultLink = item.attempt?.submitted_at ? `<a class="mt-5 inline-flex min-h-11 items-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand" href="${root.dataset.resultUrl}">Lihat status dan hasil</a>` : '';
            root.innerHTML = `<article class="max-w-3xl border-y border-ak-line bg-white px-5 py-7 sm:px-8"><p class="text-sm font-medium text-ak-teal-dark">${escapeHtml(item.subject?.name || 'Mata pelajaran belum tersedia')} · ${escapeHtml(item.class?.name || 'Kelas belum tersedia')}</p><h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">${escapeHtml(item.title || 'Evaluasi')}</h1><p class="mt-3 text-sm leading-6 text-ak-muted">${escapeHtml(data.instructions || 'Petunjuk belum tersedia.')}</p><dl class="mt-6 grid gap-4 border-y border-ak-line py-4 text-sm sm:grid-cols-2"><div><dt class="text-ak-muted">Guru</dt><dd class="mt-1 font-medium text-ak-navy">${escapeHtml(item.teacher?.name || 'Belum tersedia')}</dd></div><div><dt class="text-ak-muted">Jumlah soal</dt><dd class="mt-1 font-medium text-ak-navy">${escapeHtml(item.question_count ?? 'Belum tersedia')}</dd></div><div><dt class="text-ak-muted">Nilai maksimum</dt><dd class="mt-1 font-medium text-ak-navy">${escapeHtml(item.maximum_points ?? 'Belum tersedia')} poin</dd></div><div><dt class="text-ak-muted">Mulai</dt><dd class="mt-1 font-medium text-ak-navy">${escapeHtml(date(item.opens_at))}</dd></div><div><dt class="text-ak-muted">Batas pengiriman</dt><dd class="mt-1 font-medium text-ak-navy">${escapeHtml(date(item.closes_at))}</dd></div></dl><p class="mt-5 text-sm text-ak-muted">Status: <span class="font-semibold text-ak-navy">${escapeHtml(labels[item.student_status] || 'Belum tersedia')}</span></p>${canEnter ? `<a class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${root.dataset.attemptUrl}">${action}</a>` : ''}${resultLink}</article>`;
            root.setAttribute('aria-busy', 'false');
        } catch (error) { showError(error.message, renderDetail); }
    };
    const renderAttempt = async () => {
        try {
            const body = await api(apiEndpoint, { method: 'POST', body: '{}' });
            const attempt = body.data?.attempt;
            if (!attempt) throw new Error('Percobaan evaluasi belum tersedia.');
            if (attempt.status !== 'in_progress') {
                root.innerHTML = `<section class="border-y border-ak-line bg-white py-7"><h1 class="text-xl font-semibold text-ak-navy">Evaluasi tidak dapat dikerjakan</h1><p class="mt-2 text-sm text-ak-muted">Status: ${escapeHtml(labels[attempt.status] || attempt.status)}. Jawaban yang sudah tersimpan tetap tersedia.</p><a class="mt-4 inline-flex min-h-11 items-center px-3 text-sm font-semibold text-ak-brand" href="${root.dataset.detailUrl}">Kembali ke detail evaluasi</a></section>`;
                root.setAttribute('aria-busy', 'false'); return;
            }
            const questions = attempt.questions || [];
            const pending = new Map();
            const timers = new Map();
            const drafts = new Map();
            const saveChains = new Map();
            const saveErrors = new Map();
            const save = async (question, value) => {
                const key = String(question.id);
                clearTimeout(timers.get(key));
                const promise = api(`${root.dataset.endpoint.replace(/\/attempt$/, '')}/attempts/${attempt.id}/answers/${question.id}`, { method: 'PUT', body: JSON.stringify(value) });
                pending.set(key, promise);
                try { await promise; saveErrors.delete(key); }
                catch (error) { saveErrors.set(key, error.message); throw error; }
                finally { if (pending.get(key) === promise) pending.delete(key); }
            };
            const answerInput = (question) => {
                const current = question.answer || {};
                if (question.type === 'short_answer') return `<label class="mt-4 grid gap-2 text-sm font-medium text-ak-navy">Jawaban<textarea data-answer-text="${question.id}" class="min-h-28 rounded-lg border border-ak-line bg-white p-3 text-sm font-normal" maxlength="20000">${escapeHtml(current.answer_text || '')}</textarea></label>`;
                return `<fieldset class="mt-4 grid gap-2"><legend class="text-sm font-medium text-ak-navy">Pilih satu jawaban</legend>${(question.options || []).map((option) => `<label class="flex min-h-11 items-center gap-3 rounded-lg border border-ak-line px-3 text-sm text-ak-ink"><input type="radio" name="question-${question.id}" value="${option.id}" ${String(current.selected_option_id) === String(option.id) ? 'checked' : ''}><span>${escapeHtml(option.label)}</span></label>`).join('')}</fieldset>`;
            };
            root.innerHTML = `<header class="mb-6 border-b border-ak-line pb-5"><a class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-ak-brand" href="${root.dataset.detailUrl}">← Kembali ke detail</a><p class="mt-3 text-sm text-ak-teal-dark">${escapeHtml(attempt.evaluation?.subject?.name || '')} · ${escapeHtml(attempt.evaluation?.class?.name || '')}</p><h1 class="mt-1 text-2xl font-semibold text-ak-navy">${escapeHtml(attempt.evaluation?.title || 'Mengerjakan evaluasi')}</h1><p class="mt-2 text-sm text-ak-muted" aria-live="polite" data-save-status>Jawaban tersimpan di server akan ditandai di sini.</p></header><div class="mb-5 rounded-lg border border-ak-line bg-white p-4 text-sm text-ak-ink">Terjawab <strong data-progress>${attempt.progress?.answered || 0} dari ${attempt.progress?.total || questions.length}</strong>.</div><nav class="mb-4 flex flex-wrap gap-2" aria-label="Navigasi soal">${questions.map((question, index) => `<button class="min-h-11 rounded-md border border-ak-line bg-white px-3 text-sm font-medium text-ak-navy hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-question-link="${question.id}" aria-label="Soal ${index + 1}${question.is_required ? ', wajib dijawab' : ''}">Soal ${index + 1}<span class="sr-only" data-question-status="${question.id}">, belum dijawab</span></button>`).join('')}</nav><ol class="divide-y divide-ak-line border-y border-ak-line">${questions.map((question, index) => `<li id="question-${question.id}" class="scroll-mt-6 py-6" data-question="${question.id}"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">Soal ${index + 1}${question.is_required ? ' · Wajib dijawab' : ''}</p><h2 class="mt-2 text-base font-medium leading-7 text-ak-navy">${escapeHtml(question.prompt)}</h2>${(question.attachments || []).map((attachment) => `<img class="mt-4 h-auto max-h-80 max-w-full rounded-lg border border-ak-line object-contain" src="${escapeHtml(attachment.url)}" alt="${escapeHtml(attachment.alt_text || '')}" loading="lazy">`).join('')}${answerInput(question)}<p class="mt-2 text-sm text-red-800" data-question-error="${question.id}" aria-live="polite"></p></li>`).join('')}</ol><div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm text-ak-muted">Tinjau jumlah jawaban dan soal wajib sebelum mengirim. Pengiriman bersifat final.</p><button class="min-h-11 rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white disabled:opacity-60" type="button" data-submit>Kirim evaluasi</button></div>`;
            const saveStatus = root.querySelector('[data-save-status]');
            const readAnswer = (question) => question.type === 'short_answer'
                ? { answer_text: root.querySelector(`[data-answer-text="${question.id}"]`)?.value || '' }
                : { selected_option_id: Number(root.querySelector(`input[name="question-${question.id}"]:checked`)?.value) || null };
            const hasAnswer = (question) => question.type === 'short_answer'
                ? readAnswer(question).answer_text.trim().length > 0
                : readAnswer(question).selected_option_id !== null;
            const updateProgress = () => {
                const answered = questions.filter(hasAnswer).length;
                root.querySelector('[data-progress]').textContent = `${answered} dari ${questions.length}`;
                questions.forEach((question) => {
                    const status = root.querySelector(`[data-question-status="${question.id}"]`);
                    if (status) status.textContent = hasAnswer(question) ? ', sudah dijawab' : ', belum dijawab';
                });
            };
            root.querySelectorAll('[data-question-link]').forEach((button) => button.addEventListener('click', () => {
                root.querySelector(`#question-${button.dataset.questionLink}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }));
            const queueSave = (question, value, immediate = false) => {
                const key = String(question.id); drafts.set(key, { question, value }); saveStatus.textContent = 'Menyimpan jawaban…';
                clearTimeout(timers.get(key));
                timers.set(key, setTimeout(() => {
                    const previous = saveChains.get(key) || Promise.resolve();
                    const chain = previous.catch(() => {}).then(() => save(question, value));
                    saveChains.set(key, chain);
                    pending.set(key, chain);
                    chain.then(() => {
                        if (drafts.get(key)?.value === value) drafts.delete(key);
                        saveStatus.textContent = drafts.size ? 'Menyimpan perubahan berikutnya…' : 'Semua perubahan terakhir tersimpan.';
                    }).catch((error) => { saveErrors.set(key, error.message); saveStatus.textContent = error.message; }).finally(() => {
                        if (pending.get(key) === chain) pending.delete(key);
                    });
                }, immediate ? 0 : 350));
            };
            questions.forEach((question) => {
                const text = root.querySelector(`[data-answer-text="${question.id}"]`);
                if (text) text.addEventListener('input', () => { queueSave(question, { answer_text: text.value }); updateProgress(); });
                root.querySelectorAll(`input[name="question-${question.id}"]`).forEach((radio) => radio.addEventListener('change', () => { queueSave(question, { selected_option_id: Number(radio.value) }); updateProgress(); }));
            });
            updateProgress();
            root.querySelector('[data-submit]').addEventListener('click', async (event) => {
                const answered = questions.filter(hasAnswer).length;
                const missing = questions.filter((question) => question.is_required && !hasAnswer(question));
                if (missing.length) {
                    saveStatus.textContent = `${answered} dari ${questions.length} soal dijawab. ${missing.length} soal wajib harus dilengkapi sebelum pengiriman.`;
                    root.querySelector(`#question-${missing[0].id} input, #question-${missing[0].id} textarea`)?.focus();
                    root.querySelector(`#question-${missing[0].id}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }
                if (!window.confirm(`Tinjauan jawaban: ${answered} dari ${questions.length} soal telah dijawab; tidak ada soal wajib yang kosong. Kirim sekarang? Jawaban tidak dapat diubah setelah dikirim.`)) return;
                const button = event.currentTarget; button.disabled = true; saveStatus.textContent = 'Memastikan jawaban tersimpan…';
                try {
                    for (const timer of timers.values()) clearTimeout(timer);
                    for (const { question, value } of drafts.values()) queueSave(question, value, true);
                    await new Promise((resolve) => setTimeout(resolve, 0));
                    await Promise.all([...pending.values()]);
                    if (saveErrors.size) throw new Error('Ada jawaban yang belum tersimpan. Periksa koneksi dan coba lagi.');
                    const result = await api(`${root.dataset.endpoint.replace(/\/attempt$/, '')}/attempts/${attempt.id}/submit`, { method: 'POST', body: '{}' });
                    root.innerHTML = `<section class="border-y border-ak-line bg-white py-8" role="status"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">Evaluasi / Terkirim</p><h1 class="mt-2 text-2xl font-semibold text-ak-navy">Jawaban berhasil dikirim</h1><p class="mt-2 text-sm text-ak-muted">Waktu pengiriman: ${escapeHtml(date(result.data?.attempt?.submitted_at))}. Hasil akan tersedia setelah proses penilaian.</p><a class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" href="${root.dataset.listUrl}">Kembali ke evaluasi</a></section>`;
                } catch (error) { saveStatus.textContent = error.message; button.disabled = false; }
            });
            root.setAttribute('aria-busy', 'false');
        } catch (error) { showError(error.message, renderAttempt); }
    };
    const renderResult = async () => {
        root.setAttribute('aria-busy', 'true');
        try {
            const body = await api(apiEndpoint);
            const result = body.data || {};
            if (!result.available) {
                const message = result.status === 'awaiting_publication' ? 'Penilaian sudah lengkap. Guru masih perlu menerbitkan hasil.' : 'Jawaban sudah dikirim dan menunggu penilaian.';
                root.innerHTML = `<section class="max-w-3xl border-y border-ak-line bg-white py-8" role="status"><p class="text-xs font-semibold uppercase tracking-wide text-ak-teal-dark">Hasil evaluasi</p><h1 class="mt-2 text-2xl font-semibold text-ak-navy">Hasil belum tersedia</h1><p class="mt-2 text-sm leading-6 text-ak-muted">${message}</p></section>`;
            } else {
                root.innerHTML = `<article class="max-w-3xl border-y border-ak-line bg-white py-7"><p class="text-sm text-ak-teal-dark">${escapeHtml(result.evaluation?.subject)} · ${escapeHtml(result.evaluation?.class)}</p><h1 class="mt-2 text-2xl font-semibold text-ak-navy sm:text-3xl">${escapeHtml(result.evaluation?.title)}</h1><dl class="mt-6 grid gap-4 border-y border-ak-line py-5 text-sm sm:grid-cols-2"><div><dt class="text-ak-muted">Dikirim</dt><dd class="mt-1 font-medium">${escapeHtml(date(result.submitted_at))}</dd></div><div><dt class="text-ak-muted">Hasil diterbitkan</dt><dd class="mt-1 font-medium">${escapeHtml(date(result.published_at))}</dd></div><div><dt class="text-ak-muted">Nilai</dt><dd class="mt-1 text-xl font-semibold">${escapeHtml(result.earned_points)} / ${escapeHtml(result.maximum_points)}</dd></div><div><dt class="text-ak-muted">Persentase</dt><dd class="mt-1 text-xl font-semibold">${escapeHtml(result.percentage)}%</dd></div></dl><h2 class="mt-6 text-lg font-semibold">Rincian per soal</h2><ol class="mt-3 divide-y divide-ak-line border-y border-ak-line">${(result.questions || []).map((question) => `<li class="py-4"><h3 class="font-medium leading-6">Soal ${escapeHtml(question.position)} · ${escapeHtml(question.prompt)}</h3><p class="mt-2 text-sm">Nilai: ${escapeHtml(question.earned_points)} / ${escapeHtml(question.maximum_points)}</p>${question.feedback ? `<p class="mt-2 text-sm leading-6 text-ak-muted">Umpan balik guru: ${escapeHtml(question.feedback)}</p>` : ''}</li>`).join('')}</ol></article>`;
            }
            root.setAttribute('aria-busy', 'false');
        } catch (error) { showError(error.message, renderResult); }
    };
    if (mode === 'list') { statusFilter?.addEventListener('change', renderList); renderList(); }
    if (mode === 'detail') renderDetail();
    if (mode === 'attempt') renderAttempt();
    if (mode === 'result') renderResult();
}
