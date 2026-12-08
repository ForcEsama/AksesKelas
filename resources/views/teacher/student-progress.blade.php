<x-teacher.layout title="Perkembangan Siswa" :teacher-name="$teacherName">
    <x-teacher.page-header
        number="04"
        kicker="Pemantauan kelas"
        title="Perkembangan Siswa"
        description="Pantau keterbacaan materi terbit dan capaian evaluasi siswa pada kelas yang Anda ampu."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10" aria-labelledby="progress-overview-title">
        <div class="mb-8 flex flex-col gap-4 border-b border-ak-line pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="grid flex-1 gap-4 sm:grid-cols-2 lg:max-w-2xl">
                <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="teacher-progress-class">
                    <span>Filter kelas</span>
                    <select class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-3.5 text-sm font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-ak-brand" id="teacher-progress-class" disabled>
                        <option value="">Semua kelas diampu</option>
                    </select>
                </label>
                <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="teacher-progress-search">
                    <span>Cari siswa</span>
                    <input class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-3.5 text-sm font-normal text-ak-ink placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-ak-brand" id="teacher-progress-search" type="search" placeholder="Nama atau email siswa…">
                </label>
            </div>
            <button class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-ak-brand" type="button" id="teacher-progress-refresh">
                <x-icon name="rotate-cw" class="size-4 shrink-0" />
                <span>Muat ulang</span>
            </button>
        </div>

        <h2 class="sr-only" id="progress-overview-title">Ringkasan perkembangan siswa</h2>

        <dl class="mb-10 grid grid-cols-2 gap-6 border-b border-ak-line pb-8 lg:grid-cols-4" id="teacher-progress-metrics">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Siswa aktif</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ak-navy" data-metric="students">—</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Materi terbit</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ak-navy" data-metric="materials">—</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Rata-rata baca materi</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ak-brand" data-metric="material-percent">—</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Rata-rata nilai evaluasi</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums text-ak-teal-dark" data-metric="eval-score">—</dd>
            </div>
        </dl>

        <div id="teacher-progress-state" role="status" aria-live="polite" aria-busy="true">
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-6 text-sm text-ak-muted">Memuat data perkembangan siswa…</div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const endpoint = @json(url('/api/teacher/student-progress'));
            const stateEl = document.getElementById('teacher-progress-state');
            const classSelect = document.getElementById('teacher-progress-class');
            const searchInput = document.getElementById('teacher-progress-search');
            const refreshBtn = document.getElementById('teacher-progress-refresh');
            const metricEls = {
                students: document.querySelector('[data-metric="students"]'),
                materials: document.querySelector('[data-metric="materials"]'),
                materialPercent: document.querySelector('[data-metric="material-percent"]'),
                evalScore: document.querySelector('[data-metric="eval-score"]'),
            };

            let allStudents = [];
            let classesLoaded = false;

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const formatTime = (iso) => {
                if (!iso) return 'Belum ada aktivitas';
                const parsed = new Date(iso);
                if (Number.isNaN(parsed.getTime())) return 'Belum ada aktivitas';
                return new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }).format(parsed);
            };

            const renderRows = () => {
                const keyword = (searchInput?.value || '').trim().toLowerCase();
                const filtered = keyword === ''
                    ? allStudents
                    : allStudents.filter((student) =>
                        String(student.name || '').toLowerCase().includes(keyword) ||
                        String(student.email || '').toLowerCase().includes(keyword) ||
                        String(student.class_name || '').toLowerCase().includes(keyword)
                    );

                if (filtered.length === 0) {
                    stateEl.innerHTML = `
                        <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-center">
                            <p class="text-base font-semibold text-ak-navy">Belum ada data siswa yang sesuai</p>
                            <p class="mt-2 text-sm text-ak-muted">${allStudents.length === 0 ? 'Belum ada siswa aktif pada kelas yang Anda ampu.' : 'Coba ubah kata kunci pencarian atau filter kelas.'}</p>
                        </div>
                    `;
                    return;
                }

                const desktopRows = filtered.map((student) => {
                    const scoreText = student.average_score !== null && student.average_score !== undefined
                        ? `${student.average_score}`
                        : '—';
                    return `
                        <tr class="border-b border-ak-line transition-colors hover:bg-ak-brand-soft/30">
                            <td class="px-4 py-4 align-top">
                                <p class="font-semibold text-ak-navy">${escapeHtml(student.name)}</p>
                                <p class="mt-0.5 text-xs text-ak-muted">${escapeHtml(student.email)}</p>
                            </td>
                            <td class="px-4 py-4 align-top text-sm text-ak-ink">${escapeHtml(student.class_name)}</td>
                            <td class="px-4 py-4 align-top">
                                <div class="flex items-center justify-between gap-2 text-xs font-semibold tabular-nums text-ak-navy">
                                    <span>${student.materials_completed}/${student.materials_total} materi</span>
                                    <span class="text-ak-brand">${student.material_percent}%</span>
                                </div>
                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-ak-brand-soft" aria-hidden="true">
                                    <div class="h-full rounded-full bg-ak-brand" style="width: ${Math.min(100, Math.max(0, Number(student.material_percent) || 0))}%"></div>
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top text-sm tabular-nums text-ak-ink">${student.evaluations_completed}/${student.evaluations_total}</td>
                            <td class="px-4 py-4 align-top text-sm font-semibold tabular-nums text-ak-navy">${escapeHtml(scoreText)}</td>
                            <td class="px-4 py-4 align-top text-xs text-ak-muted">${escapeHtml(formatTime(student.last_activity_at))}</td>
                        </tr>
                    `;
                }).join('');

                const mobileCards = filtered.map((student) => {
                    const scoreText = student.average_score !== null && student.average_score !== undefined
                        ? `${student.average_score}`
                        : '—';
                    return `
                        <article class="ak-surface-elevated rounded-2xl border border-ak-line p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-semibold text-ak-navy">${escapeHtml(student.name)}</h3>
                                    <p class="truncate text-xs text-ak-muted">${escapeHtml(student.class_name)} · ${escapeHtml(student.email)}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-ak-brand-soft px-2.5 py-1 text-xs font-semibold tabular-nums text-ak-brand">${student.material_percent}%</span>
                            </div>
                            <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-ak-line pt-3 text-xs">
                                <div>
                                    <dt class="text-ak-muted">Materi</dt>
                                    <dd class="mt-1 font-semibold tabular-nums text-ak-navy">${student.materials_completed}/${student.materials_total}</dd>
                                </div>
                                <div>
                                    <dt class="text-ak-muted">Evaluasi</dt>
                                    <dd class="mt-1 font-semibold tabular-nums text-ak-navy">${student.evaluations_completed}/${student.evaluations_total}</dd>
                                </div>
                                <div>
                                    <dt class="text-ak-muted">Rata nilai</dt>
                                    <dd class="mt-1 font-semibold tabular-nums text-ak-navy">${escapeHtml(scoreText)}</dd>
                                </div>
                            </dl>
                            <p class="mt-3 text-xs text-ak-muted">Aktivitas terakhir: ${escapeHtml(formatTime(student.last_activity_at))}</p>
                        </article>
                    `;
                }).join('');

                stateEl.innerHTML = `
                    <div class="ak-surface-elevated hidden overflow-x-auto rounded-2xl border border-ak-line md:block">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr class="border-b border-ak-line bg-ak-paper/60 text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">
                                    <th class="px-4 py-3.5" scope="col">Siswa</th>
                                    <th class="px-4 py-3.5" scope="col">Kelas</th>
                                    <th class="px-4 py-3.5" scope="col">Progres Materi</th>
                                    <th class="px-4 py-3.5" scope="col">Evaluasi</th>
                                    <th class="px-4 py-3.5" scope="col">Rata Nilai</th>
                                    <th class="px-4 py-3.5" scope="col">Aktivitas Terakhir</th>
                                </tr>
                            </thead>
                            <tbody>${desktopRows}</tbody>
                        </table>
                    </div>
                    <div class="grid gap-3 md:hidden">${mobileCards}</div>
                `;
            };

            const loadProgress = async () => {
                stateEl.setAttribute('aria-busy', 'true');
                try {
                    const selectedClass = classSelect?.value ? `?class_id=${encodeURIComponent(classSelect.value)}` : '';
                    const response = await fetch(`${endpoint}${selectedClass}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();
                    if (!response.ok) {
                        throw new Error(payload?.message || 'Gagal memuat data perkembangan siswa.');
                    }

                    const data = payload?.data || {};
                    const classes = Array.isArray(data.classes) ? data.classes : [];
                    if (!classesLoaded && classSelect) {
                        classSelect.innerHTML = '<option value="">Semua kelas diampu</option>' +
                            classes.map((item) => `<option value="${escapeHtml(item.id)}">${escapeHtml(item.name)} (${escapeHtml(item.academic_year)})</option>`).join('');
                        classSelect.disabled = classes.length === 0;
                        classesLoaded = true;
                    }

                    const summary = data.summary || {};
                    if (metricEls.students) metricEls.students.textContent = String(summary.students_total ?? 0);
                    if (metricEls.materials) metricEls.materials.textContent = String(summary.materials_published_total ?? 0);
                    if (metricEls.materialPercent) metricEls.materialPercent.textContent = `${summary.average_material_percent ?? 0}%`;
                    if (metricEls.evalScore) {
                        metricEls.evalScore.textContent = summary.average_evaluation_score !== null && summary.average_evaluation_score !== undefined
                            ? String(summary.average_evaluation_score)
                            : '—';
                    }

                    allStudents = Array.isArray(data.students) ? data.students : [];
                    renderRows();
                } catch (error) {
                    stateEl.innerHTML = `
                        <div class="rounded-2xl border border-red-300 bg-red-50 p-6 text-sm text-red-900" role="alert">
                            <p class="font-semibold">Tidak dapat memuat perkembangan siswa</p>
                            <p class="mt-1">${escapeHtml(error.message || 'Terjadi kesalahan saat menghubungi server.')}</p>
                        </div>
                    `;
                } finally {
                    stateEl.setAttribute('aria-busy', 'false');
                }
            };

            classSelect?.addEventListener('change', loadProgress);
            searchInput?.addEventListener('input', renderRows);
            refreshBtn?.addEventListener('click', loadProgress);
            loadProgress();
        })();
        </script>
    </x-slot:bodyEnd>
</x-teacher.layout>
