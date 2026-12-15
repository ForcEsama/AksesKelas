<x-student.layout title="Rencana Belajar" active-page="learning-plan" :student-name="$studentName ?? null" :accessibility-preferences="$studentAccessibilityPreferences">
    <x-student.page-header
        number="02"
        kicker="Kurikulum Merdeka · Fase D"
        title="Rencana Belajar Semester"
        description="Ikuti linimasa mingguan, tujuan pembelajaran, materi, tugas, asesmen tengah/akhir semester, dan ringkasan kelulusan semester Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-7 sm:py-10 lg:px-10">
        <div
            id="ak-student-lms-root"
            class="min-w-0 space-y-8"
            data-timeline-endpoint="{{ url('/api/student/lms/timeline') }}"
            data-api-base="{{ url('/api/student/lms') }}"
            data-material-base="{{ url('/materi') }}"
            data-evaluation-base="{{ url('/evaluasi') }}"
            data-csrf="{{ csrf_token() }}"
            role="status"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">
                Memuat linimasa pembelajaran semester…
            </div>
        </div>
    </section>

    <div id="ak-assignment-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="ak-assignment-modal-title">
        <div class="ak-surface-elevated max-h-[90dvh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-ak-line bg-ak-surface p-6 sm:p-8">
            <div class="flex items-start justify-between gap-4 border-b border-ak-line pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark" id="ak-assignment-modal-type">Tugas</p>
                    <h2 class="mt-1 text-xl font-semibold tracking-tight text-ak-navy" id="ak-assignment-modal-title">Kumpulkan Tugas</h2>
                </div>
                <button type="button" id="ak-assignment-modal-close" class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border border-ak-line text-ak-muted hover:bg-ak-brand-soft hover:text-ak-brand" aria-label="Tutup dialog">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
            <div id="ak-assignment-modal-body" class="mt-5 space-y-5"></div>
        </div>
    </div>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const root = document.getElementById('ak-student-lms-root');
            const modal = document.getElementById('ak-assignment-modal');
            const modalClose = document.getElementById('ak-assignment-modal-close');
            const modalTitle = document.getElementById('ak-assignment-modal-title');
            const modalType = document.getElementById('ak-assignment-modal-type');
            const modalBody = document.getElementById('ak-assignment-modal-body');
            if (!root) return;

            const timelineEndpoint = root.dataset.timelineEndpoint;
            const apiBase = root.dataset.apiBase;
            const materialBase = root.dataset.materialBase;
            const evaluationBase = root.dataset.evaluationBase;
            const csrf = root.dataset.csrf;

            const state = {
                semesterId: '',
                subjectId: '',
                status: 'all',
                payload: null,
                assignmentsById: new Map(),
            };

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);
            const formatDate = (iso) => {
                if (!iso) return '—';
                const d = new Date(iso);
                if (Number.isNaN(d.getTime())) return esc(iso);
                return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
            };
            const statusMeta = {
                ongoing: { label: 'Sedang berlangsung', cls: 'bg-ak-brand-soft text-ak-brand border-ak-brand/20' },
                upcoming: { label: 'Akan datang', cls: 'bg-ak-paper text-ak-muted border-ak-line' },
                completed: { label: 'Selesai', cls: 'bg-ak-teal-soft text-ak-teal-dark border-ak-teal-dark/20' },
                overdue: { label: 'Terlambat', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
            };
            const weekTypeLabel = {
                regular: 'Minggu Pembelajaran',
                uts_pts: 'Ujian Tengah Semester',
                uas_pas: 'Ujian Akhir Semester',
                project: 'Proyek Akhir Mapel',
                remedial_enrichment: 'Remedial & Pengayaan',
            };
            const assignTypeLabel = {
                homework: 'Pekerjaan Rumah (PR)',
                final_project: 'Proyek Akhir Mapel',
                remedial: 'Remedial',
                enrichment: 'Pengayaan',
            };
            const evalCategoryLabel = {
                practice: 'Latihan Mandiri',
                quiz: 'Kuis',
                homework: 'Pekerjaan Rumah (PR)',
                uts_pts: 'Ujian Tengah Semester',
                uas_pas: 'Ujian Akhir Semester',
                final_project: 'Proyek Akhir Mapel',
                remedial: 'Remedial',
                enrichment: 'Pengayaan',
            };
            const completionLabel = {
                completed: 'Selesai Semester',
                needs_remedial: 'Perlu Remedial',
                in_progress: 'Sedang Berjalan',
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };
            modalClose?.addEventListener('click', closeModal);
            modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

            const openAssignmentModal = (assignmentId) => {
                const item = state.assignmentsById.get(Number(assignmentId));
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
                    <form id="ak-assignment-submit-form" class="space-y-4 border-t border-ak-line pt-4">
                        <div>
                            <label for="ak-sub-text" class="block text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Jawaban / Tautan Hasil Kerja</label>
                            <textarea id="ak-sub-text" name="submission_text" rows="5" class="mt-1.5 w-full rounded-xl border border-ak-line bg-ak-surface px-3.5 py-2.5 text-sm text-ak-navy focus:border-ak-brand focus:outline-none" placeholder="Tulis jawaban, ringkasan langkah pengerjaan, atau tautan proyek Anda...">${esc(item.submission?.submission_text || '')}</textarea>
                        </div>
                        <div>
                            <label for="ak-sub-file" class="block text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Lampiran Berkas (opsional · PDF/DOC/Gambar/ZIP, maks 10MB)</label>
                            <input id="ak-sub-file" name="attachment" type="file" class="mt-1.5 block w-full text-xs text-ak-muted file:mr-3 file:rounded-lg file:border file:border-ak-line file:bg-ak-paper file:px-3 file:py-2 file:text-xs file:font-semibold file:text-ak-navy">
                            ${item.submission?.attachment_name ? `<p class="mt-1 text-xs text-ak-teal-dark">Berkas tersimpan: ${esc(item.submission.attachment_name)}</p>` : ''}
                        </div>
                        <p id="ak-sub-status" class="hidden text-xs font-medium"></p>
                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button type="button" class="min-h-10 rounded-xl border border-ak-line px-4 text-sm font-semibold text-ak-muted hover:bg-ak-paper" data-close-modal>Batal</button>
                            <button type="submit" class="min-h-10 rounded-xl bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark">Kirim Pengumpulan</button>
                        </div>
                    </form>
                `;

                modalBody.querySelector('[data-close-modal]')?.addEventListener('click', closeModal);
                modalBody.querySelector('#ak-assignment-submit-form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const statusEl = modalBody.querySelector('#ak-sub-status');
                    const btn = e.target.querySelector('button[type="submit"]');
                    btn.disabled = true;
                    statusEl.className = 'text-xs font-medium text-ak-muted';
                    statusEl.textContent = 'Mengirim pengumpulan…';
                    try {
                        const fd = new FormData(e.target);
                        const res = await fetch(`${apiBase}/assignments/${item.id}/submit`, {
                            method: 'POST',
                            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                            credentials: 'same-origin',
                            body: fd,
                        });
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.message || 'Gagal mengirim tugas.');
                        closeModal();
                        await load();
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

            const render = (data) => {
                state.payload = data;
                state.assignmentsById.clear();

                if (!data.has_class) {
                    root.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8">
                        <h2 class="text-2xl font-semibold text-ak-navy">Belum ada kelas aktif</h2>
                        <p class="mt-2 text-sm text-ak-muted">Rencana belajar mingguan akan tampil setelah sekolah menempatkan Anda ke kelas aktif.</p>
                    </div>`;
                    root.setAttribute('aria-busy', 'false');
                    return;
                }

                if (!data.semester) {
                    root.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">${esc(data.class?.name)} · ${esc(data.class?.academic_year)}</p>
                        <h2 class="mt-2 text-2xl font-semibold text-ak-navy">Kalender semester belum dijadwalkan</h2>
                        <p class="mt-2 text-sm text-ak-muted">Guru atau sekolah belum menetapkan semester aktif pada tahun ajaran ini.</p>
                    </div>`;
                    root.setAttribute('aria-busy', 'false');
                    return;
                }

                const summary = data.semester_summary || {};
                const semester = data.semester;
                const next = data.next_activity;

                const weeksHtml = data.weeks.length
                    ? data.weeks.map((week) => {
                        const meta = statusMeta[week.timeline_status] || statusMeta.ongoing;
                        week.assignments.forEach((a) => state.assignmentsById.set(Number(a.id), a));

                        const objectivesHtml = week.objectives.length
                            ? `<div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Tujuan Pembelajaran</p>
                                <ul class="mt-2 space-y-2">
                                    ${week.objectives.map((o) => `<li>
                                        <button type="button" data-toggle-objective data-week-id="${week.id}" data-obj-index="${o.index}" class="flex w-full items-start gap-2.5 rounded-xl border border-ak-line/80 bg-ak-paper/40 px-3 py-2 text-left text-sm transition-colors hover:border-ak-brand/40">
                                            <span class="mt-0.5 grid size-4 shrink-0 place-items-center rounded border ${o.completed ? 'border-ak-teal-dark bg-ak-teal-dark text-white' : 'border-ak-line bg-ak-surface'}">${o.completed ? '✓' : ''}</span>
                                            <span class="${o.completed ? 'line-through text-ak-muted' : 'text-ak-navy'}">${esc(o.text)}</span>
                                        </button>
                                    </li>`).join('')}
                                </ul>
                            </div>`
                            : '';

                        const activitiesHtml = week.activities.length
                            ? `<div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Aktivitas Terpandu</p>
                                <ol class="mt-1.5 list-decimal space-y-1 pl-5 text-sm text-ak-ink">
                                    ${week.activities.map((a) => `<li>${esc(a)}</li>`).join('')}
                                </ol>
                            </div>`
                            : '';

                        const materialsHtml = week.materials.length
                            ? `<div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Materi Pembelajaran</p>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    ${week.materials.map((m) => `<a href="${materialBase}/${m.id}" class="flex items-center justify-between gap-2 rounded-xl border border-ak-line bg-ak-surface px-3.5 py-2.5 text-sm font-medium text-ak-navy hover:border-ak-brand/40 hover:text-ak-brand">
                                        <span class="truncate">${esc(m.title)}</span>
                                        <span class="shrink-0 rounded-md px-2 py-0.5 text-[10px] font-semibold ${m.is_completed ? 'bg-ak-teal-soft text-ak-teal-dark' : 'bg-ak-brand-soft text-ak-brand'}">${m.is_completed ? 'Selesai' : esc(m.content_type)}</span>
                                    </a>`).join('')}
                                </div>
                            </div>`
                            : '';

                        const assignmentsHtml = week.assignments.length
                            ? `<div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Pekerjaan Rumah (PR) &amp; Proyek</p>
                                <div class="mt-2 space-y-2">
                                    ${week.assignments.map((a) => {
                                        const sub = a.submission;
                                        const badge = sub?.status === 'graded'
                                            ? `Dinilai · ${sub.score}/${a.max_score}`
                                            : sub
                                                ? 'Sudah dikumpulkan'
                                                : a.is_overdue
                                                    ? 'Terlambat'
                                                    : 'Belum dikumpulkan';
                                        const badgeCls = sub?.status === 'graded'
                                            ? 'bg-ak-teal-soft text-ak-teal-dark'
                                            : sub
                                                ? 'bg-ak-brand-soft text-ak-brand'
                                                : a.is_overdue
                                                    ? 'bg-rose-50 text-rose-700'
                                                    : 'bg-amber-50 text-amber-800';
                                        return `<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-paper/40 px-3.5 py-3">
                                            <div class="min-w-0">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">${esc(assignTypeLabel[a.assignment_type] || a.assignment_type)} · Tenggat ${formatDate(a.due_at)}</p>
                                                <p class="mt-0.5 text-sm font-semibold text-ak-navy">${esc(a.title)}</p>
                                                ${sub?.teacher_feedback ? `<p class="mt-1 text-xs text-ak-muted">Umpan balik: ${esc(sub.teacher_feedback)}</p>` : ''}
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="rounded-lg px-2.5 py-1 text-[11px] font-semibold ${badgeCls}">${esc(badge)}</span>
                                                <button type="button" data-open-assignment="${a.id}" class="min-h-9 rounded-lg bg-ak-brand px-3 text-xs font-semibold text-white hover:bg-ak-brand-dark">${sub ? 'Lihat / Perbarui' : 'Kerjakan'}</button>
                                            </div>
                                        </div>`;
                                    }).join('')}
                                </div>
                            </div>`
                            : '';

                        const evaluationsHtml = week.evaluations.length
                            ? `<div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Latihan Mandiri, Kuis &amp; Ujian Semester</p>
                                <div class="mt-2 space-y-2">
                                    ${week.evaluations.map((ev) => `<a href="${evaluationBase}/${ev.id}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ak-line bg-ak-surface px-3.5 py-3 hover:border-ak-brand/40">
                                        <div>
                                            <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-ak-brand">${esc(evalCategoryLabel[ev.assessment_category] || ev.assessment_category)} · Tutup ${formatDate(ev.closes_at)}</p>
                                            <p class="mt-0.5 text-sm font-semibold text-ak-navy">${esc(ev.title)}</p>
                                        </div>
                                        <span class="rounded-lg bg-ak-brand-soft px-2.5 py-1 text-xs font-semibold text-ak-brand">${ev.attempt?.submitted_at ? (ev.attempt.results_published ? `Nilai ${ev.attempt.score}/${ev.attempt.max_score}` : 'Terkirim') : 'Buka asesmen →'}</span>
                                    </a>`).join('')}
                                </div>
                            </div>`
                            : '';

                        return `<article id="minggu-${week.id}" class="ak-surface-elevated scroll-mt-24 rounded-2xl border border-ak-line bg-ak-surface p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ak-line pb-4">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">Semester ${esc(semester.term_number)}${week.learning_unit ? ` · Unit ${String(week.learning_unit.unit_number).padStart(2, '0')}` : ''} · Minggu ${String(week.week_number).padStart(2, '0')} · ${esc(weekTypeLabel[week.week_type] || week.week_type)} · ${esc(week.subject.name)}</p>
                                    <h3 class="mt-1 text-xl font-semibold tracking-tight text-ak-navy">${esc(week.title)}</h3>
                                    <p class="mt-1 text-xs tabular-nums text-ak-muted">${formatDate(week.start_date)} – ${formatDate(week.end_date)}${week.curriculum_outcome ? ` · ${esc(week.curriculum_outcome.tp_code)} (${esc(week.curriculum_outcome.cp_code)})` : ''}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full border px-3 py-1 text-xs font-semibold ${meta.cls}">${meta.label}</span>
                                    <span class="rounded-lg bg-ak-paper px-2.5 py-1 text-xs font-bold tabular-nums text-ak-navy">${week.progress_percent}%</span>
                                </div>
                            </div>
                            ${week.summary ? `<p class="mt-3 text-sm leading-6 text-ak-muted">${esc(week.summary)}</p>` : ''}
                            ${objectivesHtml}
                            ${activitiesHtml}
                            ${materialsHtml}
                            ${assignmentsHtml}
                            ${evaluationsHtml}
                        </article>`;
                    }).join('')
                    : `<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">Tidak ada minggu pembelajaran yang cocok dengan filter saat ini.</div>`;

                root.innerHTML = `
                    <div class="grid gap-6 lg:grid-cols-12">
                        <section class="ak-surface-elevated flex flex-col justify-between overflow-hidden rounded-2xl border border-ak-line bg-ak-surface lg:col-span-8">
                            <div class="p-6 sm:p-8">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">${esc(data.class.name)} · ${esc(semester.name)}</span>
                                    <span class="rounded-full bg-ak-teal-soft px-3 py-1 text-xs font-semibold text-ak-teal-dark">${esc(completionLabel[summary.completion_status] || 'Berjalan')}</span>
                                </div>
                                <div class="mt-4 flex flex-wrap items-baseline gap-4">
                                    <p class="text-4xl font-bold tracking-tight tabular-nums text-ak-navy sm:text-5xl">${summary.overall_percent ?? 0}%</p>
                                    <p class="text-sm text-ak-muted">Penyelesaian semester (${formatDate(semester.start_date)} – ${formatDate(semester.end_date)})</p>
                                </div>
                                <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-ak-brand-soft">
                                    <div class="h-full rounded-full bg-ak-brand transition-all" style="width: ${Math.min(100, summary.overall_percent ?? 0)}%"></div>
                                </div>
                                ${summary.teacher_summary ? `<p class="mt-4 rounded-xl border border-ak-line bg-ak-paper/60 px-4 py-3 text-sm text-ak-ink"><strong class="text-ak-navy">Catatan guru:</strong> ${esc(summary.teacher_summary)}</p>` : ''}
                            </div>
                            <dl class="grid grid-cols-2 divide-x divide-y divide-ak-line border-t border-ak-line bg-ak-paper/50 sm:grid-cols-4 sm:divide-y-0">
                                <div class="p-4"><dt class="text-xs text-ak-muted">Tujuan tercapai</dt><dd class="mt-1 text-lg font-bold tabular-nums text-ak-navy">${summary.objectives_completed ?? 0}/${summary.objectives_total ?? 0}</dd></div>
                                <div class="p-4"><dt class="text-xs text-ak-muted">Materi selesai</dt><dd class="mt-1 text-lg font-bold tabular-nums text-ak-navy">${summary.materials_completed ?? 0}/${summary.materials_total ?? 0}</dd></div>
                                <div class="p-4"><dt class="text-xs text-ak-muted">Tugas &amp; Proyek</dt><dd class="mt-1 text-lg font-bold tabular-nums text-ak-navy">${summary.assignments_completed ?? 0}/${summary.assignments_total ?? 0}</dd></div>
                                <div class="p-4"><dt class="text-xs text-ak-muted">Rata-rata nilai</dt><dd class="mt-1 text-lg font-bold tabular-nums text-ak-navy">${summary.average_score !== null && summary.average_score !== undefined ? summary.average_score : '—'}</dd></div>
                            </dl>
                        </section>

                        <aside class="ak-surface-elevated flex flex-col justify-between rounded-2xl border border-ak-line bg-ak-surface p-6 lg:col-span-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">Aktivitas Berikutnya</p>
                                ${next ? `<h2 class="mt-2 text-lg font-semibold text-ak-navy">${esc(next.title)}</h2>
                                    <p class="mt-1 text-xs text-ak-muted">${esc(next.subject_name)} · Minggu ${String(next.week_number).padStart(2, '0')}${next.due_at ? ` · Tenggat ${formatDate(next.due_at)}` : ''}</p>` : `<p class="mt-2 text-sm text-ak-muted">Semua aktivitas terjadwal saat ini telah terselesaikan.</p>`}
                            </div>
                            <div class="mt-6 border-t border-ak-line pt-4">
                                <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Jadwal Asesmen Semester</p>
                                <dl class="mt-2 space-y-1.5 text-xs">
                                    <div class="flex justify-between gap-2"><dt class="text-ak-muted">UTS / PTS</dt><dd class="font-semibold tabular-nums text-ak-navy">${semester.midterm_start_date ? `${formatDate(semester.midterm_start_date)} – ${formatDate(semester.midterm_end_date)}` : 'Fleksibel / sesuai guru'}</dd></div>
                                    <div class="flex justify-between gap-2"><dt class="text-ak-muted">UAS / PAS</dt><dd class="font-semibold tabular-nums text-ak-navy">${semester.final_exam_start_date ? `${formatDate(semester.final_exam_start_date)} – ${formatDate(semester.final_exam_end_date)}` : 'Fleksibel / sesuai guru'}</dd></div>
                                    <div class="flex justify-between gap-2"><dt class="text-ak-muted">Tugas tersisa</dt><dd class="font-semibold tabular-nums text-ak-navy">${(data.outstanding_tasks || []).length} item</dd></div>
                                </dl>
                            </div>
                        </aside>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ak-line pb-4">
                        <div class="flex flex-wrap items-center gap-2">
                            ${['all', 'ongoing', 'upcoming', 'completed', 'overdue'].map((st) => {
                                const labels = { all: 'Semua', ongoing: 'Berlangsung', upcoming: 'Akan datang', completed: 'Selesai', overdue: 'Terlambat' };
                                const active = state.status === st;
                                return `<button type="button" data-status-filter="${st}" class="min-h-10 rounded-xl border px-3.5 text-xs font-semibold transition-colors ${active ? 'border-ak-brand bg-ak-brand text-white' : 'border-ak-line bg-ak-surface text-ak-ink hover:bg-ak-brand-soft'}">${labels[st]}</button>`;
                            }).join('')}
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <select id="ak-lms-subject-filter" aria-label="Filter mata pelajaran" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-xs font-semibold text-ak-navy">
                                <option value="">Semua mata pelajaran</option>
                                ${(data.subjects || []).map((s) => `<option value="${s.id}" ${String(state.subjectId) === String(s.id) ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}
                            </select>
                        </div>
                    </div>

                    <nav aria-label="Navigasi mingguan" class="flex items-center gap-2 overflow-x-auto pb-1">
                        ${(data.weeks || []).map((w) => `<a href="#minggu-${w.id}" class="shrink-0 rounded-xl border border-ak-line bg-ak-surface px-3 py-2 text-xs font-semibold tabular-nums text-ak-navy hover:border-ak-brand hover:text-ak-brand">Minggu ${String(w.week_number).padStart(2, '0')} · ${esc(w.subject.code || w.subject.name)}</a>`).join('')}
                    </nav>

                    <div class="space-y-4">${weeksHtml}</div>
                `;
                root.setAttribute('aria-busy', 'false');
            };

            root.addEventListener('click', async (e) => {
                const statusBtn = e.target.closest('[data-status-filter]');
                if (statusBtn) {
                    state.status = statusBtn.dataset.statusFilter;
                    await load();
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
                        await load();
                    } finally {
                        objBtn.disabled = false;
                    }
                }
            });

            root.addEventListener('change', async (e) => {
                if (e.target.id === 'ak-lms-subject-filter') {
                    state.subjectId = e.target.value;
                    await load();
                }
            });

            const load = async () => {
                const params = new URLSearchParams();
                if (state.semesterId) params.set('semester_id', state.semesterId);
                if (state.subjectId) params.set('subject_id', state.subjectId);
                if (state.status && state.status !== 'all') params.set('status', state.status);
                const url = params.toString() ? `${timelineEndpoint}?${params.toString()}` : timelineEndpoint;
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Gagal memuat rencana belajar.');
                    render(json.data);
                } catch (err) {
                    root.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-rose-200 p-6 text-sm text-rose-700">${esc(err.message)}</div>`;
                    root.setAttribute('aria-busy', 'false');
                }
            };

            load();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
