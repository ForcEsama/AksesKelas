<x-student.layout title="Materi & Evaluasi" active-page="materials" :accessibility-preferences="$studentAccessibilityPreferences">
    <x-student.page-header
        number="03"
        kicker="Mata Pelajaran, Pertemuan & Evaluasi"
        title="Materi Pembelajaran & Evaluasi"
        description="Pilih mata pelajaran untuk belajar per pertemuan sampai akhir semester, atau buka daftar evaluasi, kuis, UTS, dan UAS kelas Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10">
        <div class="mb-8 flex flex-col gap-5 border-b border-ak-line pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                    <span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span>
                    <span id="materials-semester-kicker">03.1 / Ruang belajar terpadu</span>
                </p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="materials-class-name">Mata Pelajaran &amp; Evaluasi</h2>
                <p class="mt-1.5 text-sm text-ak-muted" id="materials-class-meta">Buka mata pelajaran untuk melihat alur pertemuan, atau pindah ke tab Evaluasi &amp; Tugas.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex rounded-xl border border-ak-line bg-ak-surface p-1" role="tablist" aria-label="Tampilan Materi dan Evaluasi">
                    <button
                        type="button"
                        role="tab"
                        id="ak-tab-subjects"
                        data-hub-tab="subjects"
                        aria-selected="true"
                        class="min-h-10 rounded-lg bg-ak-brand px-4 text-xs font-semibold text-white transition-colors sm:text-sm"
                    >
                        Mata Pelajaran
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="ak-tab-evaluations"
                        data-hub-tab="evaluations"
                        aria-selected="false"
                        class="min-h-10 rounded-lg px-4 text-xs font-semibold text-ak-muted transition-colors hover:text-ak-navy sm:text-sm"
                    >
                        Evaluasi &amp; Tugas
                    </button>
                </div>

                <label class="sr-only" for="materials-search">Cari mata pelajaran atau evaluasi</label>
                <input
                    id="materials-search"
                    type="search"
                    placeholder="Cari mapel atau evaluasi…"
                    class="min-h-11 w-full rounded-xl border border-ak-line bg-ak-surface px-3.5 text-sm font-normal text-ak-navy focus:border-ak-brand focus:outline-none sm:w-60"
                >
            </div>
        </div>

        <div
            id="materials-state"
            class="min-w-0"
            data-subjects-endpoint="{{ url('/api/student/lms/subjects') }}"
            data-evaluations-endpoint="{{ url('/api/student/evaluations') }}"
            data-materials-fallback="{{ url('/api/student/materials') }}"
            data-subject-detail-base="{{ url('/materi/mapel') }}"
            data-evaluation-detail-base="{{ url('/evaluasi') }}"
            data-illustration="{{ asset('images/illustrations/digital-learning.png') }}"
            role="status"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">
                Memuat mata pelajaran &amp; evaluasi…
            </div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const state = document.getElementById('materials-state');
            const classNameEl = document.getElementById('materials-class-name');
            const classMetaEl = document.getElementById('materials-class-meta');
            const kickerEl = document.getElementById('materials-semester-kicker');
            const searchInput = document.getElementById('materials-search');
            const tabButtons = Array.from(document.querySelectorAll('[data-hub-tab]'));
            if (!state) return;

            const subjectsEndpoint = state.dataset.subjectsEndpoint;
            const evaluationsEndpoint = state.dataset.evaluationsEndpoint;
            const subjectDetailBase = state.dataset.subjectDetailBase;
            const evaluationDetailBase = state.dataset.evaluationDetailBase;
            const illustration = state.dataset.illustration;

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);
            const icon = (name, cls = 'size-4 shrink-0') => `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-${name}"></use></svg>`;
            const formatDate = (iso) => {
                if (!iso) return '—';
                const d = new Date(iso);
                if (Number.isNaN(d.getTime())) return esc(iso);
                return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
            };

            const initialTab = new URLSearchParams(window.location.search).get('tab') === 'evaluasi' ? 'evaluations' : 'subjects';
            let activeTab = initialTab;
            let subjectsPayload = null;
            let allSubjects = [];
            let allEvaluations = [];
            let evaluationsLoaded = false;

            const syncTabs = () => {
                tabButtons.forEach((btn) => {
                    const selected = btn.dataset.hubTab === activeTab;
                    btn.setAttribute('aria-selected', String(selected));
                    btn.className = selected
                        ? 'min-h-10 rounded-lg bg-ak-brand px-4 text-xs font-semibold text-white transition-colors sm:text-sm'
                        : 'min-h-10 rounded-lg px-4 text-xs font-semibold text-ak-muted transition-colors hover:text-ak-navy sm:text-sm';
                });
            };

            const renderSubjects = () => {
                const query = (searchInput?.value || '').trim().toLowerCase();
                const filtered = query
                    ? allSubjects.filter((s) => `${s.name} ${s.code || ''}`.toLowerCase().includes(query))
                    : allSubjects;

                if (!subjectsPayload?.has_class) {
                    state.innerHTML = `<section class="ak-surface-elevated grid items-center gap-8 rounded-2xl border border-ak-line p-8 sm:grid-cols-[minmax(0,1fr)_minmax(11rem,0.5fr)]">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">Kelas aktif</p>
                            <h2 class="mt-2 text-2xl font-semibold text-ak-navy">Belum ada kelas aktif</h2>
                            <p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">Daftar mata pelajaran dan pertemuan per semester akan tampil setelah sekolah menetapkan kelas aktif Anda.</p>
                        </div>
                        <img class="mx-auto h-auto w-full max-w-56 object-contain" src="${illustration}" alt="" aria-hidden="true" width="395" height="300" loading="lazy">
                    </section>`;
                    return;
                }

                if (!filtered.length) {
                    state.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">Tidak ada mata pelajaran yang cocok dengan pencarian Anda.</div>`;
                    return;
                }

                const cards = filtered.map((subject, idx) => {
                    const num = String(idx + 1).padStart(2, '0');
                    const href = `${subjectDetailBase}/${encodeURIComponent(subject.id)}`;
                    const pct = Math.min(100, Math.max(0, Number(subject.progress_percent || 0)));
                    const nextMeeting = subject.next_meeting;
                    const badges = [];
                    if (subject.meetings_total > 0) badges.push(`${subject.meetings_total} pertemuan`);
                    if (subject.materials_total > 0) badges.push(`${subject.materials_total} materi`);
                    if (subject.assignments_total > 0) badges.push(`${subject.assignments_total} tugas/PR`);
                    if (subject.evaluations_total > 0) badges.push(`${subject.evaluations_total} evaluasi`);
                    if (subject.has_uts) badges.push('UTS');
                    if (subject.has_uas) badges.push('UAS');

                    return `<li>
                        <a href="${href}" class="ak-surface-elevated group flex h-full flex-col justify-between overflow-hidden rounded-2xl border border-ak-line bg-ak-surface transition-all duration-200 hover:-translate-y-0.5 hover:border-ak-brand/45 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand">
                            <div class="p-6">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-bold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">${num}${subject.code ? ` · ${esc(subject.code)}` : ''}</span>
                                    <span class="rounded-lg bg-ak-brand-soft px-2.5 py-0.5 text-xs font-bold tabular-nums text-ak-brand">${pct}%</span>
                                </div>

                                <h3 class="mt-3 text-xl font-semibold leading-snug tracking-tight text-ak-navy transition-colors group-hover:text-ak-brand">${esc(subject.name)}</h3>

                                <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-ak-brand-soft">
                                    <div class="h-full rounded-full bg-ak-brand transition-all" style="width: ${pct}%"></div>
                                </div>

                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    ${badges.length
                                        ? badges.map((b) => `<span class="rounded-md border border-ak-line bg-ak-paper/70 px-2 py-0.5 text-[11px] font-medium text-ak-ink">${esc(b)}</span>`).join('')
                                        : '<span class="text-xs text-ak-muted">Siap diakses</span>'}
                                </div>

                                ${nextMeeting ? `<p class="mt-4 border-t border-ak-line/70 pt-3 text-xs text-ak-muted">Lanjut: <strong class="font-semibold text-ak-navy">Pertemuan ${String(nextMeeting.week_number).padStart(2, '0')} · ${esc(nextMeeting.title)}</strong></p>` : ''}
                            </div>

                            <div class="flex items-center justify-between border-t border-ak-line bg-ak-paper/45 px-6 py-3.5 text-xs font-semibold text-ak-brand">
                                <span>Buka alur pertemuan</span>
                                ${icon('arrow-right', 'size-4 shrink-0 transition-transform group-hover:translate-x-0.5')}
                            </div>
                        </a>
                    </li>`;
                }).join('');

                state.innerHTML = `<ol class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">${cards}</ol>`;
            };

            const renderEvaluations = () => {
                const query = (searchInput?.value || '').trim().toLowerCase();
                const filtered = query
                    ? allEvaluations.filter((ev) => `${ev.title} ${ev.subject?.name || ''}`.toLowerCase().includes(query))
                    : allEvaluations;

                if (!filtered.length) {
                    state.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">Belum ada evaluasi atau tugas yang tersedia untuk kelas aktif Anda.</div>`;
                    return;
                }

                const statusMap = {
                    available: { label: 'Bisa dikerjakan', cls: 'bg-ak-brand-soft text-ak-brand' },
                    in_progress: { label: 'Sedang dikerjakan', cls: 'bg-amber-50 text-amber-800' },
                    submitted: { label: 'Terkirim', cls: 'bg-ak-teal-soft text-ak-teal-dark' },
                    published: { label: 'Hasil terbit', cls: 'bg-ak-teal-soft text-ak-teal-dark' },
                    upcoming: { label: 'Akan datang', cls: 'bg-ak-paper text-ak-muted' },
                    closed: { label: 'Ditutup', cls: 'bg-rose-50 text-rose-700' },
                };

                const rows = filtered.map((ev, idx) => {
                    const num = String(idx + 1).padStart(2, '0');
                    const href = `${evaluationDetailBase}/${encodeURIComponent(ev.id)}`;
                    const st = statusMap[ev.student_status || ev.status] || { label: 'Tersedia', cls: 'bg-ak-brand-soft text-ak-brand' };
                    return `<li class="flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="pt-0.5 text-sm font-bold tabular-nums text-ak-teal-dark">${num}</span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">${esc(ev.subject?.name || 'Mata Pelajaran')}${ev.closes_at ? ` · Batas ${formatDate(ev.closes_at)}` : ''}</p>
                                <a href="${href}" class="mt-1 block text-base font-semibold text-ak-navy hover:text-ak-brand">${esc(ev.title)}</a>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-lg px-2.5 py-1 text-xs font-semibold ${st.cls}">${esc(st.label)}</span>
                            <a href="${href}" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-ak-brand px-4 text-xs font-semibold text-white hover:bg-ak-brand-dark">
                                <span>Buka</span>
                                ${icon('arrow-right', 'size-3.5 shrink-0')}
                            </a>
                        </div>
                    </li>`;
                }).join('');

                state.innerHTML = `<ol class="ak-surface-elevated divide-y divide-ak-line overflow-hidden rounded-2xl border border-ak-line bg-ak-surface">${rows}</ol>`;
            };

            const loadEvaluations = async () => {
                state.setAttribute('aria-busy', 'true');
                state.innerHTML = '<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">Memuat daftar evaluasi…</div>';
                try {
                    const res = await fetch(`${evaluationsEndpoint}?per_page=50`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Evaluasi belum dapat dimuat.');
                    const data = json.data || {};
                    allEvaluations = Array.isArray(data.data) ? data.data : (Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []));
                    evaluationsLoaded = true;
                    renderEvaluations();
                    state.setAttribute('aria-busy', 'false');
                } catch (err) {
                    state.setAttribute('aria-busy', 'false');
                    state.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-rose-200 p-6 text-sm text-rose-700">${esc(err.message)}</div>`;
                }
            };

            const loadSubjects = async () => {
                state.setAttribute('aria-busy', 'true');
                try {
                    const res = await fetch(subjectsEndpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Daftar mata pelajaran belum dapat dimuat.');

                    subjectsPayload = json.data || {};
                    allSubjects = Array.isArray(subjectsPayload.subjects) ? subjectsPayload.subjects : [];

                    if (subjectsPayload.class) {
                        classNameEl.textContent = `Materi & Evaluasi Kelas ${subjectsPayload.class.name}`;
                        const semLabel = subjectsPayload.semester ? subjectsPayload.semester.name : `Tahun ajaran ${subjectsPayload.class.academic_year}`;
                        kickerEl.textContent = `03.1 / ${semLabel}`;
                        classMetaEl.textContent = `${allSubjects.length} mata pelajaran · klik mapel untuk melihat pertemuan sampai akhir semester, atau buka tab Evaluasi & Tugas.`;
                    }

                    if (activeTab === 'subjects') {
                        renderSubjects();
                        state.setAttribute('aria-busy', 'false');
                    } else {
                        await loadEvaluations();
                    }
                } catch (err) {
                    state.setAttribute('aria-busy', 'false');
                    state.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-rose-200 p-6 text-sm text-rose-700">${esc(err.message)}</div>`;
                }
            };

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', async () => {
                    activeTab = btn.dataset.hubTab;
                    syncTabs();
                    if (activeTab === 'subjects') {
                        renderSubjects();
                    } else if (!evaluationsLoaded) {
                        await loadEvaluations();
                    } else {
                        renderEvaluations();
                    }
                });
            });

            searchInput?.addEventListener('input', () => {
                if (activeTab === 'subjects') renderSubjects();
                else renderEvaluations();
            });

            syncTabs();
            loadSubjects();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
