<x-student.layout title="Detail Mata Pelajaran" active-page="materials" :student-name="$studentName ?? null" :accessibility-preferences="$studentAccessibilityPreferences">
    <section class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-7 sm:py-10 lg:px-10">
        <nav class="mb-6 flex flex-wrap items-center gap-2 text-xs font-semibold text-ak-muted" aria-label="Breadcrumb">
            <a href="{{ route('student.materials') }}" class="inline-flex items-center gap-1.5 text-ak-brand hover:underline">
                <x-icon name="arrow-left" class="size-3.5" />
                <span>Semua Mata Pelajaran</span>
            </a>
            <span aria-hidden="true">/</span>
            <span id="ak-subject-breadcrumb-name" class="text-ak-navy">Memuat…</span>
        </nav>

        <div
            id="ak-subject-course-root"
            class="min-w-0"
            data-endpoint="{{ url('/api/student/lms/subjects/'.$subjectId) }}"
            data-api-base="{{ url('/api/student/lms') }}"
            data-material-base="{{ url('/materi') }}"
            data-evaluation-base="{{ url('/evaluasi') }}"
            data-csrf="{{ csrf_token() }}"
            role="status"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">
                Memuat alur pertemuan mata pelajaran…
            </div>
        </div>
    </section>

    <div id="ak-subject-assignment-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="ak-sa-modal-title">
        <div class="ak-surface-elevated max-h-[90dvh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-ak-line bg-ak-surface p-6 sm:p-8">
            <div class="flex items-start justify-between gap-4 border-b border-ak-line pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark" id="ak-sa-modal-type">Pekerjaan Rumah (PR)</p>
                    <h2 class="mt-1 text-xl font-semibold tracking-tight text-ak-navy" id="ak-sa-modal-title">Kumpulkan Tugas</h2>
                </div>
                <button type="button" id="ak-sa-modal-close" class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border border-ak-line text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand" aria-label="Tutup dialog">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
            <div id="ak-sa-modal-body" class="mt-5 space-y-5"></div>
        </div>
    </div>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const root = document.getElementById('ak-subject-course-root');
            const breadcrumbName = document.getElementById('ak-subject-breadcrumb-name');
            const modal = document.getElementById('ak-subject-assignment-modal');
            const modalClose = document.getElementById('ak-sa-modal-close');
            const modalTitle = document.getElementById('ak-sa-modal-title');
            const modalType = document.getElementById('ak-sa-modal-type');
            const modalBody = document.getElementById('ak-sa-modal-body');
            if (!root) return;

            const endpoint = root.dataset.endpoint;
            const apiBase = root.dataset.apiBase;
            const materialBase = root.dataset.materialBase;
            const evaluationBase = root.dataset.evaluationBase;
            const csrf = root.dataset.csrf;

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);
            const formatDate = (iso) => {
                if (!iso) return '—';
                const d = new Date(iso);
                if (Number.isNaN(d.getTime())) return esc(iso);
                return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
            };
            const weekTypeMeta = {
                regular: { short: 'P', label: 'Pertemuan Reguler', pill: 'bg-ak-brand-soft text-ak-brand' },
                uts_pts: { short: 'UTS', label: 'Ujian Tengah Semester (UTS/PTS)', pill: 'bg-amber-50 text-amber-800 border border-amber-200' },
                uas_pas: { short: 'UAS', label: 'Ujian Akhir Semester (UAS/PAS)', pill: 'bg-rose-50 text-rose-700 border border-rose-200' },
                project: { short: 'PRJ', label: 'Proyek Akhir Mapel', pill: 'bg-ak-teal-soft text-ak-teal-dark' },
                remedial_enrichment: { short: 'REM', label: 'Remedial & Pengayaan', pill: 'bg-ak-paper text-ak-navy border border-ak-line' },
            };
            const statusMeta = {
                completed: { label: 'Selesai', dot: 'bg-ak-teal-dark text-white', cls: 'bg-ak-teal-soft text-ak-teal-dark' },
                ongoing: { label: 'Berlangsung', dot: 'bg-ak-brand text-white', cls: 'bg-ak-brand-soft text-ak-brand' },
                upcoming: { label: 'Akan datang', dot: 'bg-ak-paper text-ak-muted border border-ak-line', cls: 'bg-ak-paper text-ak-muted' },
                overdue: { label: 'Terlambat', dot: 'bg-rose-600 text-white', cls: 'bg-rose-50 text-rose-700' },
            };
            const evalCategoryLabel = {
                practice: 'Latihan Mandiri',
                quiz: 'Kuis',
                homework: 'Pekerjaan Rumah (PR)',
                uts_pts: 'Ujian Tengah Semester (UTS/PTS)',
                uas_pas: 'Ujian Akhir Semester (UAS/PAS)',
                final_project: 'Proyek Akhir Mapel',
                remedial: 'Remedial',
                enrichment: 'Pengayaan',
            };
            const assignTypeLabel = {
                homework: 'Pekerjaan Rumah (PR)',
                final_project: 'Proyek Akhir Mapel',
                remedial: 'Remedial',
                enrichment: 'Pengayaan',
            };

            let data = null;
            let activeMeetingIndex = 0;
            const assignmentsById = new Map();

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };
            modalClose?.addEventListener('click', closeModal);
            modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

            const openAssignmentModal = (assignmentId) => {
                const item = assignmentsById.get(Number(assignmentId));
                if (!item) return;
                modalType.textContent = assignTypeLabel[item.assignment_type] || 'Tugas';
                modalTitle.textContent = item.title;

                const rubricHtml = Array.isArray(item.rubric) && item.rubric.length
                    ? `<div class="rounded-xl border border-ak-line bg-ak-paper/50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Rubrik Penilaian</p>
                        <ul class="mt-2 divide-y divide-ak-line text-sm">
                            ${item.rubric.map((r) => `<li class="flex items-center justify-between gap-3 py-2">
                                <span><strong class="text-ak-navy">${esc(r.criterion)}</strong>${r.description ? ` · <span class="text-ak-muted">${esc(r.description)}</span>` : ''}</span>
                                <span class="shrink-0 font-semibold tabular-nums text-ak-brand">${esc(r.max_points)} poin</span>
                            </li>`).join('')}
                        </ul>
                    </div>`
                    : '';

                const feedbackHtml = item.submission && (item.submission.score !== null || item.submission.teacher_feedback)
                    ? `<div class="rounded-xl border border-ak-teal-dark/25 bg-ak-teal-soft/60 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Nilai &amp; Umpan Balik Guru</p>
                            ${item.submission.score !== null ? `<span class="text-lg font-bold tabular-nums text-ak-navy">${esc(item.submission.score)} / ${esc(item.max_score)}</span>` : ''}
                        </div>
                        ${item.submission.teacher_feedback ? `<p class="mt-2 text-sm leading-6 text-ak-ink">${esc(item.submission.teacher_feedback)}</p>` : ''}
                    </div>`
                    : '';

                modalBody.innerHTML = `
                    ${item.instructions ? `<p class="text-sm leading-6 text-ak-ink">${esc(item.instructions)}</p>` : ''}
                    <div class="flex flex-wrap gap-3 text-xs text-ak-muted">
                        <span>Tenggat: <strong class="text-ak-navy">${formatDate(item.due_at)}</strong></span>
                        <span>Skor maks: <strong class="tabular-nums text-ak-navy">${esc(item.max_score)}</strong></span>
                    </div>
                    ${rubricHtml}
                    ${feedbackHtml}
                    <form id="ak-sa-submit-form" class="space-y-4 border-t border-ak-line pt-4">
                        <div>
                            <label for="ak-sa-text" class="block text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Jawaban / Tautan Hasil Kerja</label>
                            <textarea id="ak-sa-text" name="submission_text" rows="5" class="mt-1.5 w-full rounded-xl border border-ak-line bg-ak-surface px-3.5 py-2.5 text-sm text-ak-navy focus:border-ak-brand focus:outline-none" placeholder="Tulis jawaban atau tautan proyek Anda...">${esc(item.submission?.submission_text || '')}</textarea>
                        </div>
                        <div>
                            <label for="ak-sa-file" class="block text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Lampiran Berkas (opsional · PDF/DOC/Gambar/ZIP, maks 10MB)</label>
                            <input id="ak-sa-file" name="attachment" type="file" class="mt-1.5 block w-full text-xs text-ak-muted file:mr-3 file:rounded-lg file:border file:border-ak-line file:bg-ak-paper file:px-3 file:py-2 file:text-xs file:font-semibold file:text-ak-navy">
                            ${item.submission?.attachment_name ? `<p class="mt-1 text-xs text-ak-teal-dark">Berkas tersimpan: ${esc(item.submission.attachment_name)}</p>` : ''}
                        </div>
                        <p id="ak-sa-status" class="hidden text-xs font-medium"></p>
                        <div class="flex justify-end gap-3">
                            <button type="button" class="min-h-10 rounded-xl border border-ak-line px-4 text-sm font-semibold text-ak-muted hover:bg-ak-paper" data-close-modal>Batal</button>
                            <button type="submit" class="min-h-10 rounded-xl bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark">Kirim Pengumpulan</button>
                        </div>
                    </form>
                `;

                modalBody.querySelector('[data-close-modal]')?.addEventListener('click', closeModal);
                modalBody.querySelector('#ak-sa-submit-form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const statusEl = modalBody.querySelector('#ak-sa-status');
                    const btn = e.target.querySelector('button[type="submit"]');
                    btn.disabled = true;
                    statusEl.className = 'text-xs font-medium text-ak-muted';
                    statusEl.textContent = 'Mengirim pengumpulan…';
                    try {
                        const res = await fetch(`${apiBase}/assignments/${item.id}/submit`, {
                            method: 'POST',
                            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                            credentials: 'same-origin',
                            body: new FormData(e.target),
                        });
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.message || 'Gagal mengirim tugas.');
                        closeModal();
                        await load(true);
                    } catch (err) {
                        statusEl.className = 'text-xs font-semibold text-rose-700';
                        statusEl.textContent = err.message || 'Gagal mengirim tugas.';
                    } finally {
                        btn.disabled = false;
                    }
                });

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            const render = () => {
                if (!data) return;
                assignmentsById.clear();
                const subject = data.subject;
                const semester = data.semester;
                const progress = data.progress || {};
                const meetings = Array.isArray(data.meetings) ? data.meetings : [];
                const unscheduled = Array.isArray(data.unscheduled_materials) ? data.unscheduled_materials : [];
                const unscheduledEvals = Array.isArray(data.unscheduled_evaluations) ? data.unscheduled_evaluations : [];

                if (breadcrumbName) breadcrumbName.textContent = subject.name;
                meetings.forEach((m) => (m.assignments || []).forEach((a) => assignmentsById.set(Number(a.id), a)));

                if (activeMeetingIndex >= meetings.length) activeMeetingIndex = Math.max(0, meetings.length - 1);
                const active = meetings[activeMeetingIndex] || null;
                const pct = Math.min(100, Math.max(0, Number(progress.progress_percent || 0)));

                const firstUnlockedIdx = Math.max(0, meetings.findIndex((m) => !m.is_locked && m.timeline_status !== 'completed'));
                const lockSvg = '<svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';

                const sidebarItems = meetings.map((m, idx) => {
                    const isSelected = idx === activeMeetingIndex;
                    const isLocked = Boolean(m.is_locked);
                    const typeInfo = weekTypeMeta[m.week_type] || weekTypeMeta.regular;
                    const stInfo = statusMeta[m.timeline_status] || statusMeta.ongoing;
                    const badgeCode = m.week_type === 'uts_pts'
                        ? 'UTS'
                        : m.week_type === 'uas_pas'
                            ? 'UAS'
                            : `P${String(m.week_number).padStart(2, '0')}`;

                    return `<li>
                        <button
                            type="button"
                            data-select-meeting="${idx}"
                            aria-current="${isSelected ? 'step' : 'false'}"
                            class="flex w-full items-start gap-3 rounded-xl border px-3 py-3 text-left transition-colors ${isSelected ? 'border-ak-brand bg-ak-brand-soft/80' : 'border-transparent hover:border-ak-line hover:bg-ak-paper/60'} ${isLocked && !isSelected ? 'opacity-75' : ''}"
                        >
                            <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg text-[10px] font-bold tabular-nums ${m.timeline_status === 'completed' ? 'bg-ak-teal-dark text-white' : isLocked ? 'bg-ak-paper text-ak-muted border border-ak-line' : isSelected ? 'bg-ak-brand text-white' : stInfo.dot}">
                                ${m.timeline_status === 'completed' ? '✓' : isLocked ? lockSvg : badgeCode}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.08em] ${isLocked ? 'text-ak-muted' : isSelected ? 'text-ak-brand' : 'text-ak-teal-dark'}">
                                    Pertemuan ${String(m.week_number).padStart(2, '0')}${m.week_type !== 'regular' ? ` · ${typeInfo.short}` : ''}
                                </p>
                                <p class="mt-0.5 line-clamp-2 text-xs font-semibold leading-snug text-ak-navy">${esc(m.title)}</p>
                                <p class="mt-1 text-[10px] tabular-nums text-ak-muted">${isLocked ? 'Pratinjau · Terkunci' : `${m.progress_percent}% · ${stInfo.label}`}</p>
                            </div>
                        </button>
                    </li>`;
                }).join('');

                let mainDetailHtml = '';
                if (active) {
                    const isLocked = Boolean(active.is_locked);
                    const typeInfo = weekTypeMeta[active.week_type] || weekTypeMeta.regular;
                    const stInfo = statusMeta[active.timeline_status] || statusMeta.ongoing;
                    const prevIdx = activeMeetingIndex > 0 ? activeMeetingIndex - 1 : null;
                    const nextIdx = activeMeetingIndex < meetings.length - 1 ? activeMeetingIndex + 1 : null;

                    const lockBannerHtml = isLocked
                        ? `<div class="flex flex-wrap items-center justify-between gap-4 border-b border-amber-200/80 bg-amber-50/80 px-6 py-4 sm:px-8">
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-lg bg-amber-100 text-amber-800">${lockSvg}</span>
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.1em] text-amber-900">Mode Pratinjau · Pertemuan Terkunci</p>
                                    <p class="mt-0.5 text-xs leading-5 text-amber-800">${esc(active.lock_reason || 'Selesaikan pertemuan sebelumnya terlebih dahulu untuk membuka akses penuh.')}</p>
                                </div>
                            </div>
                            <button type="button" data-select-meeting="${firstUnlockedIdx}" class="min-h-9 shrink-0 rounded-lg bg-ak-brand px-3.5 text-xs font-semibold text-white hover:bg-ak-brand-dark">Ke Pertemuan Aktif →</button>
                        </div>`
                        : '';

                    mainDetailHtml = `
                        <article class="ak-surface-elevated overflow-hidden rounded-2xl border border-ak-line bg-ak-surface">
                            ${lockBannerHtml}
                            <div class="border-b border-ak-line p-6 sm:p-8">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-lg px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.08em] tabular-nums ${typeInfo.pill}">
                                            Pertemuan ${String(active.week_number).padStart(2, '0')} · ${typeInfo.label}
                                        </span>
                                        ${active.learning_unit ? `<span class="text-xs font-semibold text-ak-muted">Unit ${String(active.learning_unit.unit_number).padStart(2, '0')}</span>` : ''}
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ${isLocked ? 'bg-ak-paper text-ak-muted border border-ak-line' : stInfo.cls}">${isLocked ? `${lockSvg} Terkunci (Pratinjau)` : `${stInfo.label} · ${active.progress_percent}%`}</span>
                                </div>

                                <h2 class="mt-4 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">${esc(active.title)}</h2>
                                <p class="mt-1.5 text-xs tabular-nums text-ak-muted">${formatDate(active.start_date)} – ${formatDate(active.end_date)}${active.curriculum_outcome ? ` · ${esc(active.curriculum_outcome.tp_code)} (${esc(active.curriculum_outcome.cp_code)})` : ''}</p>
                                ${active.summary ? `<p class="mt-3 text-sm leading-6 text-ak-ink">${esc(active.summary)}</p>` : ''}
                            </div>

                            <div class="divide-y divide-ak-line ${isLocked ? 'opacity-80' : ''}">
                                ${active.objectives.length ? `<div class="p-6 sm:px-8">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">01 / Tujuan Pembelajaran</p>
                                    <ul class="mt-3 space-y-2">
                                        ${active.objectives.map((o) => `<li>
                                            <button type="button" ${isLocked ? 'disabled' : `data-toggle-objective data-week-id="${active.id}" data-obj-index="${o.index}"`} class="flex w-full items-start gap-3 rounded-xl border border-ak-line/80 bg-ak-paper/40 px-3.5 py-2.5 text-left text-sm transition-colors ${isLocked ? 'cursor-not-allowed' : 'hover:border-ak-brand/40'}">
                                                <span class="mt-0.5 grid size-4 shrink-0 place-items-center rounded border ${o.completed ? 'border-ak-teal-dark bg-ak-teal-dark text-white' : 'border-ak-line bg-ak-surface'}">${o.completed ? '✓' : ''}</span>
                                                <span class="${o.completed ? 'line-through text-ak-muted' : 'text-ak-navy'}">${esc(o.text)}</span>
                                            </button>
                                        </li>`).join('')}
                                    </ul>
                                </div>` : ''}

                                <div class="p-6 sm:px-8">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">02 / Materi Pembelajaran</p>
                                    ${active.materials.length ? `<div class="mt-3 grid gap-3 sm:grid-cols-2">
                                        ${active.materials.map((m) => isLocked
                                            ? `<div class="flex items-center justify-between gap-3 rounded-xl border border-dashed border-ak-line bg-ak-paper/45 p-4" aria-disabled="true">
                                                <div class="min-w-0">
                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-muted">${esc(m.content_type)}</p>
                                                    <p class="mt-0.5 truncate text-sm font-semibold text-ak-muted">${esc(m.title)}</p>
                                                </div>
                                                <span class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 py-1 text-[11px] font-semibold text-ak-muted">${lockSvg} Terkunci</span>
                                            </div>`
                                            : `<a href="${materialBase}/${m.id}" class="group flex items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-paper/35 p-4 transition-colors hover:border-ak-brand/45 hover:bg-ak-brand-soft/30">
                                                <div class="min-w-0">
                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-muted">${esc(m.content_type)}</p>
                                                    <p class="mt-0.5 truncate text-sm font-semibold text-ak-navy group-hover:text-ak-brand">${esc(m.title)}</p>
                                                </div>
                                                <span class="shrink-0 rounded-lg px-2.5 py-1 text-[11px] font-semibold ${m.is_completed ? 'bg-ak-teal-soft text-ak-teal-dark' : 'bg-ak-brand-soft text-ak-brand'}">${m.is_completed ? 'Selesai ✓' : 'Baca →'}</span>
                                            </a>`).join('')}
                                    </div>` : `<p class="mt-2 text-sm text-ak-muted">Tidak ada materi bacaan khusus pada pertemuan ini.</p>`}
                                </div>

                                ${active.evaluations.length ? `<div class="p-6 sm:px-8">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">03 / Latihan Mandiri, Kuis, UTS &amp; UAS</p>
                                    <div class="mt-3 space-y-2.5">
                                        ${active.evaluations.map((ev) => isLocked
                                            ? `<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-ak-line bg-ak-paper/45 p-4" aria-disabled="true">
                                                <div>
                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-muted">${esc(evalCategoryLabel[ev.assessment_category] || ev.assessment_category)} · Batas ${formatDate(ev.closes_at)}</p>
                                                    <p class="mt-0.5 text-sm font-semibold text-ak-muted">${esc(ev.title)}</p>
                                                </div>
                                                <span class="inline-flex items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-3 py-1.5 text-xs font-semibold text-ak-muted">${lockSvg} Terkunci</span>
                                            </div>`
                                            : `<a href="${evaluationBase}/${ev.id}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-surface p-4 hover:border-ak-brand/45">
                                                <div>
                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-brand">${esc(evalCategoryLabel[ev.assessment_category] || ev.assessment_category)} · Batas ${formatDate(ev.closes_at)}</p>
                                                    <p class="mt-0.5 text-sm font-semibold text-ak-navy">${esc(ev.title)}</p>
                                                </div>
                                                <span class="rounded-lg bg-ak-brand px-3.5 py-1.5 text-xs font-semibold text-white">${ev.attempt?.submitted_at ? (ev.attempt.results_published ? `Nilai ${ev.attempt.score}/${ev.attempt.max_score}` : 'Sudah dikerjakan') : 'Mulai kerjakan →'}</span>
                                            </a>`).join('')}
                                    </div>
                                </div>` : ''}

                                ${active.assignments.length ? `<div class="p-6 sm:px-8">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">04 / Pekerjaan Rumah (PR) &amp; Proyek Akhir</p>
                                    <div class="mt-3 space-y-2.5">
                                        ${active.assignments.map((a) => {
                                            if (isLocked) {
                                                return `<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-ak-line bg-ak-paper/45 p-4" aria-disabled="true">
                                                    <div class="min-w-0">
                                                        <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-muted">${esc(assignTypeLabel[a.assignment_type] || a.assignment_type)} · Tenggat ${formatDate(a.due_at)}</p>
                                                        <p class="mt-0.5 text-sm font-semibold text-ak-muted">${esc(a.title)}</p>
                                                    </div>
                                                    <span class="inline-flex items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-3 py-1.5 text-xs font-semibold text-ak-muted">${lockSvg} Terkunci</span>
                                                </div>`;
                                            }
                                            const sub = a.submission;
                                            const badge = sub?.status === 'graded'
                                                ? `Dinilai · ${sub.score}/${a.max_score}`
                                                : sub
                                                    ? 'Sudah dikumpulkan'
                                                    : a.is_overdue
                                                        ? 'Terlambat'
                                                        : 'Belum dikumpulkan';
                                            return `<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-paper/35 p-4">
                                                <div class="min-w-0">
                                                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">${esc(assignTypeLabel[a.assignment_type] || a.assignment_type)} · Tenggat ${formatDate(a.due_at)}</p>
                                                    <p class="mt-0.5 text-sm font-semibold text-ak-navy">${esc(a.title)}</p>
                                                    ${sub?.teacher_feedback ? `<p class="mt-1 text-xs text-ak-muted">Umpan balik guru: ${esc(sub.teacher_feedback)}</p>` : ''}
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span class="rounded-lg bg-ak-brand-soft px-2.5 py-1 text-[11px] font-semibold text-ak-brand">${esc(badge)}</span>
                                                    <button type="button" data-open-assignment="${a.id}" class="min-h-9 rounded-lg bg-ak-brand px-3.5 text-xs font-semibold text-white hover:bg-ak-brand-dark">${sub ? 'Lihat / Perbarui' : 'Kerjakan'}</button>
                                                </div>
                                            </div>`;
                                        }).join('')}
                                    </div>
                                </div>` : ''}
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ak-line bg-ak-paper/45 px-6 py-4 sm:px-8">
                                ${prevIdx !== null ? `<button type="button" data-select-meeting="${prevIdx}" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-4 text-xs font-semibold text-ak-navy hover:border-ak-brand hover:text-ak-brand">← Pertemuan ${String(meetings[prevIdx].week_number).padStart(2, '0')}</button>` : '<span></span>'}
                                ${nextIdx !== null ? `<button type="button" data-select-meeting="${nextIdx}" class="min-h-10 rounded-xl bg-ak-brand px-4 text-xs font-semibold text-white hover:bg-ak-brand-dark">Lanjut ke Pertemuan ${String(meetings[nextIdx].week_number).padStart(2, '0')} →</button>` : '<span class="text-xs font-semibold text-ak-teal-dark">Akhir alur semester mapel ini ✓</span>'}
                            </div>
                        </article>
                    `;
                } else {
                    mainDetailHtml = `<div class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-8">
                        <h2 class="text-xl font-semibold text-ak-navy">Alur pertemuan belum dijadwalkan</h2>
                        <p class="mt-2 text-sm text-ak-muted">Guru belum membagi jadwal pertemuan mingguan untuk mata pelajaran ini. Materi yang sudah terbit tetap dapat diakses di bawah.</p>
                    </div>`;
                }

                const unscheduledHtml = (unscheduled.length || unscheduledEvals.length)
                    ? `<section class="ak-surface-elevated mt-6 space-y-5 rounded-2xl border border-ak-line bg-ak-surface p-6">
                        ${unscheduled.length ? `<div>
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">Materi Mapel Tersedia</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                ${unscheduled.map((m) => `<a href="${materialBase}/${m.id}" class="flex items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-paper/35 p-4 hover:border-ak-brand/45">
                                    <span class="truncate text-sm font-semibold text-ak-navy">${esc(m.title)}</span>
                                    <span class="shrink-0 text-xs font-semibold text-ak-brand">${m.is_completed ? 'Selesai ✓' : 'Buka →'}</span>
                                </a>`).join('')}
                            </div>
                        </div>` : ''}
                        ${unscheduledEvals.length ? `<div>
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">Evaluasi Mapel Tersedia</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                ${unscheduledEvals.map((ev) => `<a href="${evaluationBase}/${ev.id}" class="flex items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-paper/35 p-4 hover:border-ak-brand/45">
                                    <span class="truncate text-sm font-semibold text-ak-navy">${esc(ev.title)}</span>
                                    <span class="shrink-0 text-xs font-semibold text-ak-brand">Kerjakan →</span>
                                </a>`).join('')}
                            </div>
                        </div>` : ''}
                    </section>`
                    : '';

                root.innerHTML = `
                    <header class="ak-surface-elevated mb-6 rounded-2xl border border-ak-line bg-ak-surface p-6 sm:p-8">
                        <div class="flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">${esc(data.class?.name || '')}${semester ? ` · ${esc(semester.name)}` : ''}${subject.code ? ` · ${esc(subject.code)}` : ''}</p>
                                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl">${esc(subject.name)}</h1>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-ak-muted">Progres Mapel</p>
                                <p class="text-2xl font-bold tabular-nums text-ak-brand">${pct}%</p>
                            </div>
                        </div>
                        <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-ak-brand-soft">
                            <div class="h-full rounded-full bg-ak-brand transition-all" style="width: ${pct}%"></div>
                        </div>
                    </header>

                    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
                        <aside class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-4 lg:sticky lg:top-24 lg:col-span-4" aria-label="Daftar pertemuan mata pelajaran">
                            <div class="mb-3 flex items-center justify-between border-b border-ak-line pb-3 px-1">
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-navy">Alur Pertemuan</p>
                                <span class="text-xs font-semibold tabular-nums text-ak-muted">${meetings.length} pertemuan</span>
                            </div>
                            ${meetings.length
                                ? `<ol class="space-y-1.5 max-h-[65dvh] overflow-y-auto pr-1">${sidebarItems}</ol>`
                                : `<p class="px-1 py-3 text-xs text-ak-muted">Belum ada jadwal pertemuan.</p>`}
                        </aside>

                        <div class="min-w-0 lg:col-span-8">
                            ${mainDetailHtml}
                            ${unscheduledHtml}
                        </div>
                    </div>
                `;
                root.setAttribute('aria-busy', 'false');
            };

            root.addEventListener('click', async (e) => {
                const selectBtn = e.target.closest('[data-select-meeting]');
                if (selectBtn) {
                    activeMeetingIndex = Number(selectBtn.dataset.selectMeeting);
                    render();
                    return;
                }
                const assignBtn = e.target.closest('[data-open-assignment]');
                if (assignBtn) {
                    openAssignmentModal(assignBtn.dataset.openAssignment);
                    return;
                }
                const objBtn = e.target.closest('[data-toggle-objective]');
                if (objBtn) {
                    objBtn.disabled = true;
                    try {
                        await fetch(`${apiBase}/weeks/${objBtn.dataset.weekId}/objectives/${objBtn.dataset.objIndex}/toggle`, {
                            method: 'POST',
                            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                            credentials: 'same-origin',
                        });
                        await load(true);
                    } finally {
                        objBtn.disabled = false;
                    }
                }
            });

            const load = async (preserveIndex = false) => {
                try {
                    const res = await fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Detail mata pelajaran belum dapat dimuat.');
                    data = json.data;
                    if (!preserveIndex) {
                        const meetings = Array.isArray(data.meetings) ? data.meetings : [];
                        const firstActive = meetings.findIndex((m) => m.timeline_status === 'ongoing' || m.timeline_status === 'overdue');
                        activeMeetingIndex = firstActive >= 0 ? firstActive : 0;
                    }
                    render();
                } catch (err) {
                    root.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-rose-200 p-6 text-sm text-rose-700">${esc(err.message)}</div>`;
                    root.setAttribute('aria-busy', 'false');
                }
            };

            load(false);
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
