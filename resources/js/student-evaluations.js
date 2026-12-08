import { registerPage } from './ak-lifecycle';

registerPage('student-evaluations', () => {
const root = document.getElementById('student-evaluations');

if (!root) return;
    const mode = root.dataset.mode;
    const statusFilter = document.getElementById('evaluation-status');
    const summary = document.getElementById('evaluation-summary');
    const detailBase = root.dataset.detailBase;
    const apiEndpoint = root.dataset.endpoint;
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
    const formatMathHtml = (value) => escapeHtml(value)
        .replace(/\bpi\b/g, 'π')
        .replace(/!=/g, '≠')
        .replace(/&gt;=/g, '≥')
        .replace(/&lt;=/g, '≤')
        .replace(/-&gt;/g, '→')
        .replace(/\bderajat\s*C\b/g, '°C')
        .replace(/([A-Za-z0-9)\]])\^([0-9]+)/g, '$1<sup>$2</sup>')
        .replace(/([0-9)\]]|cm|m|F|W|π)\s+x\s+([0-9(\[]|s|r|t|π)/g, '$1 × $2');
    const labels = { upcoming: 'Akan datang', available: 'Bisa dikerjakan', in_progress: 'Sedang dikerjakan', submitted: 'Sudah dikirim', closed: 'Waktu berakhir', expired: 'Waktu berakhir', archived: 'Diarsipkan' };
    const statusTone = (status) => ({
        available: 'border-ak-brand/30 bg-ak-brand-soft text-ak-brand',
        in_progress: 'border-ak-teal/40 bg-ak-teal-soft text-ak-teal-dark',
        submitted: 'border-green-300 bg-green-50 text-green-900',
        upcoming: 'border-ak-line bg-ak-paper text-ak-navy',
        closed: 'border-ak-line bg-ak-paper text-ak-muted',
        expired: 'border-ak-line bg-ak-paper text-ak-muted',
        archived: 'border-ak-line bg-ak-paper text-ak-muted',
    })[status] || 'border-ak-line bg-ak-paper text-ak-navy';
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
        const wrapStart = mode === 'list' ? '' : '<div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10">';
        const wrapEnd = mode === 'list' ? '' : '</div>';
        root.innerHTML = `${wrapStart}<section class="border-y border-red-200 py-10" role="alert"><h2 class="text-2xl font-semibold text-ak-navy">Evaluasi belum dapat dimuat</h2><p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">${escapeHtml(message)}</p><div class="mt-5 flex flex-wrap gap-3"><button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>Coba lagi</button>${message.startsWith('Sesi Anda') ? `<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${escapeHtml(root.dataset.loginUrl)}">Masuk kembali</a>` : ''}</div></section>${wrapEnd}`;
        root.querySelector('[data-retry]')?.addEventListener('click', retry);
    };
    const renderEvaluationRow = (item, number) => {
        const action = item.can_resume ? 'Lanjutkan' : 'Lihat detail';
        const resultLink = item.attempt?.submitted_at
            ? `<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft" href="${detailBase}/${encodeURIComponent(item.id)}/hasil">Lihat hasil</a>`
            : '';
        return `<li class="grid gap-4 py-7 transition-colors sm:grid-cols-[3.5rem_minmax(0,1fr)_auto] sm:items-start sm:gap-6"><span class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-ak-brand sm:pt-1">${String(number).padStart(2, '0')}</span><div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-[0.06em] text-ak-teal-dark">${escapeHtml(item.subject?.name || 'Mata pelajaran belum tersedia')} · ${escapeHtml(item.class?.name || 'Kelas belum tersedia')}</p><h2 class="mt-2 text-xl font-semibold leading-snug tracking-tight text-ak-navy sm:text-2xl"><a class="rounded-sm transition-colors hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${detailBase}/${encodeURIComponent(item.id)}">${escapeHtml(item.title)}</a></h2><p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">${escapeHtml(item.instructions || 'Petunjuk belum tersedia.')}</p><p class="mt-3 text-xs font-medium text-ak-muted">Guru: ${escapeHtml(item.teacher?.name || 'Belum tersedia')} · ${escapeHtml(item.question_count ?? 'Belum tersedia')} soal · ${escapeHtml(item.maximum_points ?? 'Belum tersedia')} poin</p><p class="mt-1 text-xs tabular-nums text-ak-muted">Mulai ${escapeHtml(date(item.opens_at))} · Batas ${escapeHtml(date(item.closes_at))}</p></div><div class="flex flex-wrap items-center gap-2.5 sm:justify-end sm:pt-1"><span class="rounded-md border px-2.5 py-1 text-xs font-semibold ${statusTone(item.student_status)}">${escapeHtml(labels[item.student_status] || 'Status belum tersedia')}</span><a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft" href="${detailBase}/${encodeURIComponent(item.id)}">${action}</a>${resultLink}</div></li>`;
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
                root.innerHTML = '<section class="border-b border-ak-line py-12"><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">Evaluasi / Kosong</p><h2 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy">Belum ada evaluasi</h2><p class="mt-3 max-w-xl text-base leading-7 text-ak-muted">Evaluasi yang dibagikan untuk kelas aktif Anda akan muncul di sini.</p></section>';
            } else {
                root.innerHTML = `<ol class="divide-y divide-ak-line border-b border-ak-line">${items.map((item, index) => renderEvaluationRow(item, index + 1)).join('')}</ol>`;
                let page = Number(pagination.current_page || 1);
                const last = Number(pagination.last_page || 1);
                if (page < last) {
                    const wrap = document.createElement('div');
                    wrap.className = 'mt-8 flex justify-center';
                    const more = document.createElement('button');
                    more.type = 'button';
                    more.className = 'inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-5 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand';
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
                                const offsetBase = (page - 1) * Number(pagination.per_page || 15);
                                list.insertAdjacentHTML('beforeend', nextItems.map((item, offset) => renderEvaluationRow(item, offsetBase + offset + 1)).join(''));
                            }
                            if (page >= last) wrap.remove(); else more.disabled = false;
                        } catch (error) { more.disabled = false; more.textContent = error.message; }
                    });
                    wrap.append(more);
                    root.append(wrap);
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
            const resultLink = item.attempt?.submitted_at ? `<a class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-5 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft" href="${escapeHtml(root.dataset.resultUrl)}">Lihat status dan hasil</a>` : '';
            root.innerHTML = `<article class="min-w-0">` +
                `<header class="border-b border-ak-line bg-ak-paper"><div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10 lg:py-14">` +
                `<p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark"><span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span><span>${escapeHtml(item.subject?.name || 'Mata pelajaran belum tersedia')} · ${escapeHtml(item.class?.name || 'Kelas belum tersedia')}</span></p>` +
                `<h1 class="mt-4 max-w-4xl text-3xl font-semibold leading-[1.06] tracking-[-0.025em] text-ak-navy sm:text-5xl">${escapeHtml(item.title || 'Evaluasi')}</h1>` +
                `<p class="mt-4 max-w-[65ch] text-base leading-7 text-ak-ink">${escapeHtml(data.instructions || 'Petunjuk belum tersedia.')}</p>` +
                `</div></header>` +
                `<div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10">` +
                `<section class="grid gap-6 border-b border-ak-line pb-10 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" aria-label="Informasi evaluasi">` +
                `<div><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">01 / Ringkasan</p><h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy">Detail pengerjaan</h2></div>` +
                `<dl class="grid gap-6 divide-y divide-ak-line border-y border-ak-line py-2 text-sm sm:grid-cols-2 sm:divide-y-0">` +
                `<div class="py-3"><dt class="text-xs font-medium text-ak-muted">Guru</dt><dd class="mt-1 text-base font-semibold text-ak-navy">${escapeHtml(item.teacher?.name || 'Belum tersedia')}</dd></div>` +
                `<div class="py-3"><dt class="text-xs font-medium text-ak-muted">Status</dt><dd class="mt-1.5"><span class="inline-block rounded-md border px-2.5 py-0.5 text-xs font-semibold ${statusTone(item.student_status)}">${escapeHtml(labels[item.student_status] || 'Belum tersedia')}</span></dd></div>` +
                `<div class="py-3"><dt class="text-xs font-medium text-ak-muted">Jumlah soal</dt><dd class="mt-1 text-base font-semibold tabular-nums text-ak-navy">${escapeHtml(item.question_count ?? 'Belum tersedia')}</dd></div>` +
                `<div class="py-3"><dt class="text-xs font-medium text-ak-muted">Nilai maksimum</dt><dd class="mt-1 text-base font-semibold tabular-nums text-ak-navy">${escapeHtml(item.maximum_points ?? 'Belum tersedia')} poin</dd></div>` +
                `<div class="py-3"><dt class="text-xs font-medium text-ak-muted">Mulai</dt><dd class="mt-1 text-base font-semibold tabular-nums text-ak-navy">${escapeHtml(date(item.opens_at))}</dd></div>` +
                `<div class="py-3"><dt class="text-xs font-medium text-ak-muted">Batas pengiriman</dt><dd class="mt-1 text-base font-semibold tabular-nums text-ak-navy">${escapeHtml(date(item.closes_at))}</dd></div>` +
                `</dl></section>` +
                `<div class="mt-8 flex flex-wrap items-center gap-3">${canEnter ? `<a class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-6 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(root.dataset.attemptUrl)}">${action}</a>` : ''}${resultLink}</div>` +
                `</div></article>`;
            root.setAttribute('aria-busy', 'false');
        } catch (error) { showError(error.message, renderDetail); }
    };
    const renderAttempt = async () => {
        try {
            const body = await api(apiEndpoint, { method: 'POST', body: '{}' });
            const attempt = body.data?.attempt;
            if (!attempt) throw new Error('Percobaan evaluasi belum tersedia.');
            if (attempt.status !== 'in_progress') {
                root.innerHTML = `<div class="mx-auto w-full max-w-5xl px-4 py-12 sm:px-7 lg:px-10"><section class="border-y border-ak-line py-10"><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">Evaluasi / Status</p><h1 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy">Evaluasi tidak dapat dikerjakan</h1><p class="mt-3 text-base leading-7 text-ak-muted">Status: ${escapeHtml(labels[attempt.status] || attempt.status)}. Jawaban yang sudah tersimpan tetap tersedia.</p><a class="mt-6 inline-flex min-h-11 items-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${escapeHtml(root.dataset.detailUrl)}">Kembali ke detail evaluasi</a></section></div>`;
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
                if (question.type === 'short_answer') return `<label class="mt-5 grid gap-2 text-sm font-semibold text-ak-navy">Jawaban<textarea data-answer-text="${question.id}" class="min-h-36 rounded-lg border border-ak-line bg-white p-4 text-base font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" maxlength="20000">${escapeHtml(current.answer_text || '')}</textarea></label>`;
                return `<fieldset class="mt-5 grid gap-2.5"><legend class="text-sm font-semibold text-ak-navy">Pilih satu jawaban</legend>${(question.options || []).map((option) => `<label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-ak-line bg-ak-surface px-4 py-2.5 text-sm text-ak-ink transition-colors hover:border-ak-brand has-checked:border-ak-brand has-checked:bg-ak-brand-soft has-checked:font-semibold has-checked:text-ak-navy"><input class="size-4 accent-ak-brand" type="radio" name="question-${question.id}" value="${option.id}" ${String(current.selected_option_id) === String(option.id) ? 'checked' : ''}><span>${formatMathHtml(option.label)}</span></label>`).join('')}</fieldset>`;
            };
            root.innerHTML = `<header class="border-b border-ak-line bg-ak-paper"><div class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-7 sm:py-10 lg:px-10">` +
                `<a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${escapeHtml(root.dataset.detailUrl)}">← Kembali ke detail</a>` +
                `<p class="mt-4 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark"><span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span><span>${escapeHtml(attempt.evaluation?.subject?.name || '')} · ${escapeHtml(attempt.evaluation?.class?.name || '')}</span></p>` +
                `<h1 class="mt-3 text-3xl font-semibold leading-[1.08] tracking-[-0.025em] text-ak-navy sm:text-4xl">${escapeHtml(attempt.evaluation?.title || 'Mengerjakan evaluasi')}</h1>` +
                `<div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-ak-line pt-4 text-sm">` +
                `<p class="text-ak-muted" aria-live="polite" data-save-status>Jawaban tersimpan di server akan ditandai di sini.</p>` +
                `<p class="font-medium text-ak-ink">Terjawab <strong class="tabular-nums text-ak-navy" data-progress>${attempt.progress?.answered || 0} dari ${attempt.progress?.total || questions.length}</strong></p>` +
                `</div></div></header>` +
                `<div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-7 lg:px-10">` +
                `<nav class="mb-8 flex flex-wrap gap-2 border-b border-ak-line pb-6" aria-label="Navigasi soal">${questions.map((question, index) => `<button class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm font-medium tabular-nums text-ak-navy transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-question-link="${question.id}" aria-label="Soal ${index + 1}${question.is_required ? ', wajib dijawab' : ''}"><span>Soal ${index + 1}</span><span class="hidden text-xs font-semibold" data-question-check="${question.id}" aria-hidden="true">✓</span><span class="sr-only" data-question-status="${question.id}">, belum dijawab</span></button>`).join('')}</nav>` +
                `<ol class="divide-y divide-ak-line border-b border-ak-line">${questions.map((question, index) => `<li id="question-${question.id}" class="grid scroll-mt-24 gap-4 py-9 lg:grid-cols-[7.5rem_minmax(0,1fr)] lg:gap-8" data-question="${question.id}"><div><span class="text-3xl font-semibold leading-none tracking-tight tabular-nums text-ak-brand">${String(index + 1).padStart(2, '0')}</span>${question.is_required ? '<p class="mt-2 text-xs font-semibold uppercase tracking-[0.08em] text-ak-teal-dark">Wajib</p>' : ''}</div><div class="min-w-0"><h2 class="max-w-[65ch] text-lg font-semibold leading-7 text-ak-navy sm:text-xl">${formatMathHtml(question.prompt)}</h2>${(question.attachments || []).map((attachment) => `<img class="mt-4 h-auto max-h-80 max-w-full border border-ak-line object-contain" src="${escapeHtml(attachment.url)}" alt="${escapeHtml(attachment.alt_text || '')}" loading="lazy">`).join('')}${answerInput(question)}<p class="mt-2 text-sm text-red-800" data-question-error="${question.id}" aria-live="polite"></p></div></li>`).join('')}</ol>` +
                `<div class="mt-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><p class="max-w-xl text-sm leading-6 text-ak-muted">Tinjau jumlah jawaban dan soal wajib sebelum mengirim. Pengiriman bersifat final.</p><button class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-ak-brand px-6 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:opacity-60" type="button" data-submit>Kirim evaluasi</button></div></div>`;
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
                    const answeredNow = hasAnswer(question);
                    const status = root.querySelector(`[data-question-status="${question.id}"]`);
                    const navButton = root.querySelector(`[data-question-link="${question.id}"]`);
                    const check = root.querySelector(`[data-question-check="${question.id}"]`);
                    if (status) status.textContent = answeredNow ? ', sudah dijawab' : ', belum dijawab';
                    if (check) check.classList.toggle('hidden', !answeredNow);
                    if (navButton) {
                        navButton.classList.toggle('border-ak-brand', answeredNow);
                        navButton.classList.toggle('bg-ak-brand-soft', answeredNow);
                        navButton.classList.toggle('text-ak-brand', answeredNow);
                        navButton.classList.toggle('border-ak-line', !answeredNow);
                        navButton.classList.toggle('bg-ak-surface', !answeredNow);
                    }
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
                    root.innerHTML = `<div class="mx-auto w-full max-w-5xl px-4 py-12 sm:px-7 lg:px-10"><section class="border-y border-ak-line py-12" role="status"><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">Evaluasi / Terkirim</p><h1 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl">Jawaban berhasil dikirim</h1><p class="mt-3 max-w-xl text-base leading-7 text-ak-muted">Waktu pengiriman: ${escapeHtml(date(result.data?.attempt?.submitted_at))}. Hasil akan tersedia setelah proses penilaian.</p><a class="mt-7 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark" href="${escapeHtml(root.dataset.listUrl)}">Kembali ke evaluasi</a></section></div>`;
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
                root.innerHTML = `<div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10"><section class="border-y border-ak-line py-12" role="status"><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">Hasil evaluasi</p><h1 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl">Hasil belum tersedia</h1><p class="mt-3 max-w-xl text-base leading-7 text-ak-muted">${message}</p></section></div>`;
            } else {
                root.innerHTML = `<article class="min-w-0">` +
                    `<header class="ak-bg-header border-b border-ak-line"><div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10 lg:py-14">` +
                    `<p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark"><span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span><span>${escapeHtml(result.evaluation?.subject)} · ${escapeHtml(result.evaluation?.class)}</span></p>` +
                    `<h1 class="mt-4 max-w-4xl text-3xl font-semibold leading-[1.06] tracking-[-0.025em] text-ak-navy sm:text-5xl">${escapeHtml(result.evaluation?.title)}</h1>` +
                    `<dl class="mt-8 grid gap-6 border-t border-ak-line pt-6 sm:grid-cols-4">` +
                    `<div><dt class="text-xs font-medium text-ak-muted">Nilai</dt><dd class="mt-1 text-3xl font-semibold tracking-tight tabular-nums text-ak-navy sm:text-4xl">${escapeHtml(result.earned_points)} / ${escapeHtml(result.maximum_points)}</dd></div>` +
                    `<div><dt class="text-xs font-medium text-ak-muted">Persentase</dt><dd class="mt-1 text-3xl font-semibold tracking-tight tabular-nums text-ak-brand sm:text-4xl">${escapeHtml(result.percentage)}%</dd></div>` +
                    `<div><dt class="text-xs font-medium text-ak-muted">Dikirim</dt><dd class="mt-2 text-sm font-semibold tabular-nums text-ak-navy">${escapeHtml(date(result.submitted_at))}</dd></div>` +
                    `<div><dt class="text-xs font-medium text-ak-muted">Hasil diterbitkan</dt><dd class="mt-2 text-sm font-semibold tabular-nums text-ak-navy">${escapeHtml(date(result.published_at))}</dd></div>` +
                    `</dl></div></header>` +
                    `<div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10">` +
                    `<section class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" aria-labelledby="result-breakdown-title">` +
                    `<div><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">01 / Evaluasi butir</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy" id="result-breakdown-title">Rincian per soal</h2></div>` +
                    `<ol class="divide-y divide-ak-line border-y border-ak-line">${(result.questions || []).map((question) => `<li class="grid gap-3 py-6 sm:grid-cols-[3.5rem_minmax(0,1fr)_auto] sm:items-start sm:gap-6"><span class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-ak-brand">${String(question.position).padStart(2, '0')}</span><div class="min-w-0"><h3 class="text-base font-semibold leading-6 text-ak-navy">${formatMathHtml(question.prompt)}</h3>${question.feedback ? `<p class="mt-2 text-sm leading-6 text-ak-muted">Umpan balik guru: ${escapeHtml(question.feedback)}</p>` : ''}</div><p class="text-sm font-semibold tabular-nums text-ak-navy sm:text-right">${escapeHtml(question.earned_points)} / ${escapeHtml(question.maximum_points)}</p></li>`).join('')}</ol>` +
                    `</section></div></article>`;
            }
            root.setAttribute('aria-busy', 'false');
        } catch (error) { showError(error.message, renderResult); }
    };
    if (mode === 'list') { statusFilter?.addEventListener('change', renderList); renderList(); }
    if (mode === 'detail') renderDetail();
    if (mode === 'attempt') renderAttempt();
    if (mode === 'result') renderResult();
});
