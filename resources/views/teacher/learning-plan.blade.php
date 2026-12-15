<x-teacher.layout title="Rencana Belajar & Kurikulum" :teacher-name="$teacherName" content-id="teacher-lms-content">
    <x-teacher.page-header
        eyebrow="Kurikulum Merdeka · Fase D (SMP/MTs)"
        title="Rencana Belajar &amp; Penjadwalan Semester"
        subtitle="Atur kalender semester fleksibel, petakan CP/TP/ATP, susun minggu pembelajaran, jadwalkan PR/proyek/remedial dengan rubrik, dan pantau laporan progres kelas."
    />

    <section class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-7 lg:px-10">
        <div
            id="ak-teacher-lms-root"
            class="space-y-8"
            data-api-base="{{ url('/api/teacher/lms') }}"
            data-csrf="{{ csrf_token() }}"
        >
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">
                Memuat ruang perencanaan semester guru…
            </div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const root = document.getElementById('ak-teacher-lms-root');
            if (!root) return;
            const apiBase = root.dataset.apiBase;
            const csrf = root.dataset.csrf;
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);

            const api = async (path, options = {}) => {
                const res = await fetch(`${apiBase}${path}`, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        ...(options.headers || {}),
                    },
                    ...options,
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Permintaan gagal diproses.');
                return json.data;
            };

            const qbBase = '{{ url('/api/teacher/question-bank') }}';
            const qbApi = async (path, options = {}) => {
                const res = await fetch(`${qbBase}${path}`, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        ...(options.headers || {}),
                    },
                    ...options,
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Permintaan bank soal gagal.');
                return json.data;
            };

            const loadAll = async () => {
                try {
                    const [semData, weekData, assignData, reportData, outcomeData, qbData] = await Promise.all([
                        api('/semesters'),
                        api('/weeks'),
                        api('/assignments'),
                        api('/reports/semester'),
                        api('/curriculum-outcomes'),
                        qbApi(''),
                    ]);
                    render({ semData, weekData, assignData, reportData, outcomeData, qbData });
                } catch (err) {
                    root.innerHTML = `<div class="ak-surface-elevated rounded-2xl border border-rose-200 p-6 text-sm text-rose-700">${esc(err.message)}</div>`;
                }
            };

            const render = ({ semData, weekData, assignData, reportData, outcomeData, qbData }) => {
                const semesters = semData.semesters || [];
                const academicYears = semData.academic_years || [];
                const activeSem = semesters.find((s) => s.is_active) || semesters[0] || null;
                const weeks = weekData.weeks || [];
                const classSubjects = weekData.class_subjects || [];
                const assignments = assignData || [];
                const reportClasses = reportData?.classes || [];
                const outcomes = outcomeData?.outcomes || [];
                const qbItems = qbData?.items || [];
                const qbSubjects = qbData?.subjects || [];

                root.innerHTML = `
                    <div class="grid gap-6 lg:grid-cols-2">
                        <section class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">01 / Kalender Semester</p>
                            <h2 class="mt-1 text-xl font-semibold text-ak-navy">Konfigurasi Semester Fleksibel</h2>
                            <form id="ak-sem-form" class="mt-4 grid gap-3 sm:grid-cols-2">
                                <select name="academic_year_id" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                    ${academicYears.map((ay) => `<option value="${ay.id}">${esc(ay.name)}</option>`).join('')}
                                </select>
                                <select name="term_number" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                    <option value="1">Semester 1 (Ganjil)</option>
                                    <option value="2">Semester 2 (Genap)</option>
                                </select>
                                <input name="name" required placeholder="Nama semester (mis. Semester Ganjil 2026/2027)" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy sm:col-span-2">
                                <input name="start_date" type="date" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                <input name="end_date" type="date" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                <button type="submit" class="min-h-10 rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark sm:col-span-2">Simpan &amp; Aktifkan Semester</button>
                            </form>
                            <div class="mt-4 space-y-2 text-xs">
                                ${semesters.map((s) => `<div class="flex items-center justify-between rounded-xl border border-ak-line bg-ak-paper/40 px-3 py-2">
                                    <span class="font-semibold text-ak-navy">${esc(s.name)}</span>
                                    <span class="tabular-nums text-ak-muted">${esc(s.start_date)} – ${esc(s.end_date)}</span>
                                </div>`).join('') || '<p class="text-ak-muted">Belum ada semester terjadwal.</p>'}
                            </div>
                        </section>

                        <section class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">02 / Minggu Pembelajaran</p>
                            <h2 class="mt-1 text-xl font-semibold text-ak-navy">Tambah Rencana Mingguan</h2>
                            <form id="ak-week-form" class="mt-4 grid gap-3 sm:grid-cols-2">
                                <select name="semester_id" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                    ${semesters.map((s) => `<option value="${s.id}" ${activeSem && s.id === activeSem.id ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}
                                </select>
                                <select name="class_subject_id" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                    ${classSubjects.map((cs) => `<option value="${cs.id}">${esc(cs.classroom?.name)} · ${esc(cs.subject?.name)}</option>`).join('')}
                                </select>
                                <input name="week_number" type="number" min="1" max="52" value="${weeks.length + 1}" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                <select name="week_type" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                    <option value="regular">Minggu Reguler</option>
                                    <option value="uts_pts">UTS / PTS</option>
                                    <option value="uas_pas">UAS / PAS</option>
                                    <option value="project">Proyek Akhir Mapel</option>
                                    <option value="remedial_enrichment">Remedial &amp; Pengayaan</option>
                                </select>
                                <input name="title" required placeholder="Topik minggu (mis. Bilangan Bulat & Pecahan)" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy sm:col-span-2">
                                <input name="start_date" type="date" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                <input name="end_date" type="date" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                <textarea name="objectives_raw" rows="2" placeholder="Tujuan pembelajaran (pisahkan dengan baris baru)" class="rounded-xl border border-ak-line bg-ak-surface px-3 py-2 text-sm text-ak-navy sm:col-span-2"></textarea>
                                <button type="submit" class="min-h-10 rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark sm:col-span-2">Jadwalkan Minggu</button>
                            </form>
                        </section>
                    </div>

                    <section class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ak-line pb-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">03 / Jadwal Minggu &amp; Tugas</p>
                                <h2 class="mt-1 text-xl font-semibold text-ak-navy">${weeks.length} Minggu Terjadwal · ${assignments.length} Tugas / Proyek / Remedial · ${outcomes.length} CP/TP</h2>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            ${weeks.map((w) => `<div class="rounded-xl border border-ak-line bg-ak-paper/40 p-4">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Minggu ${String(w.week_number).padStart(2, '0')} · ${esc(w.week_type)} · ${esc(w.class_subject?.classroom?.name)} ${esc(w.class_subject?.subject?.name)}</p>
                                <h3 class="mt-1 text-base font-semibold text-ak-navy">${esc(w.title)}</h3>
                                <p class="mt-1 text-xs tabular-nums text-ak-muted">${esc(w.start_date)} – ${esc(w.end_date)} · ${(w.materials || []).length} materi · ${(w.assignments || []).length} tugas · ${(w.evaluations || []).length} evaluasi</p>
                            </div>`).join('') || '<p class="text-sm text-ak-muted">Belum ada minggu pembelajaran yang dijadwalkan.</p>'}
                        </div>
                    </section>

                    <section class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">04 / Laporan Progres &amp; Kelulusan Semester</p>
                        <h2 class="mt-1 text-xl font-semibold text-ak-navy">Monitoring Kelas &amp; Individu</h2>
                        <div class="mt-4 space-y-5">
                            ${reportClasses.map((cls) => `<div class="rounded-xl border border-ak-line p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ak-line pb-3">
                                    <h3 class="text-base font-semibold text-ak-navy">Kelas ${esc(cls.class_name)} (Fase D · ${esc(cls.grade_level)})</h3>
                                    <p class="text-xs tabular-nums text-ak-muted">Rata-rata progres ${cls.average_progress_percent}% · Nilai rata-rata ${cls.class_average_score ?? '—'} · Flag remedial: ${cls.remedial_flagged_students}</p>
                                </div>
                                <div class="mt-3 overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead><tr class="border-b border-ak-line text-ak-muted"><th class="py-2 pr-3">Siswa</th><th class="py-2 pr-3">Progres</th><th class="py-2 pr-3">Rata-rata</th><th class="py-2">Status Semester</th></tr></thead>
                                        <tbody class="divide-y divide-ak-line">
                                            ${(cls.students || []).map((st) => `<tr>
                                                <td class="py-2.5 pr-3 font-semibold text-ak-navy">${esc(st.student_name)}</td>
                                                <td class="py-2.5 pr-3 tabular-nums">${st.overall_percent}% (${st.weeks_completed}/${st.weeks_total} minggu)</td>
                                                <td class="py-2.5 pr-3 tabular-nums">${st.average_score ?? '—'}</td>
                                                <td class="py-2.5">${esc(st.completion_status)}</td>
                                            </tr>`).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            </div>`).join('') || '<p class="text-sm text-ak-muted">Belum ada data laporan semester.</p>'}
                        </div>
                    </section>
                    <section class="ak-surface-elevated rounded-2xl border border-ak-line bg-ak-surface p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">05 / Bank Soal &amp; Generator Asesmen</p>
                        <h2 class="mt-1 text-xl font-semibold text-ak-navy">${qbItems.length} Soal Siap Pakai (Acak &amp; Tanpa Duplikasi)</h2>
                        <form id="ak-qb-gen-form" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <select name="semester_id" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                ${semesters.map((s) => `<option value="${s.id}" ${activeSem && s.id === activeSem.id ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}
                            </select>
                            <select name="class_subject_id" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                ${classSubjects.map((cs) => `<option value="${cs.id}">${esc(cs.classroom?.name)} · ${esc(cs.subject?.name)}</option>`).join('')}
                            </select>
                            <select name="assessment_category" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                                <option value="practice">Latihan Mandiri</option>
                                <option value="quiz">Kuis</option>
                                <option value="homework">Pekerjaan Rumah (PR)</option>
                                <option value="uts_pts">Ujian Tengah Semester</option>
                                <option value="uas_pas">Ujian Akhir Semester</option>
                            </select>
                            <input name="title" required placeholder="Judul asesmen (mis. Latihan Mandiri Minggu 02)" class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy sm:col-span-2">
                            <input name="question_count" type="number" min="1" max="30" value="3" required class="min-h-10 rounded-xl border border-ak-line bg-ak-surface px-3 text-sm text-ak-navy">
                            <button type="submit" class="min-h-10 rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark sm:col-span-2 lg:col-span-3">Buat Asesmen Otomatis dari Bank Soal</button>
                        </form>
                        <div class="mt-4 grid gap-2 md:grid-cols-2">
                            ${qbItems.slice(0, 6).map((q) => `<div class="rounded-xl border border-ak-line bg-ak-paper/40 p-3 text-xs">
                                <p class="font-semibold uppercase tracking-[0.08em] text-ak-teal-dark">Kelas ${esc(q.grade_level)} · ${esc(q.subject?.name)} · ${esc(q.difficulty)} · Dipakai ${q.usage_count}x</p>
                                <p class="mt-1 line-clamp-2 text-ak-navy">${esc(q.prompt)}</p>
                            </div>`).join('') || '<p class="text-sm text-ak-muted">Belum ada soal di Bank Soal.</p>'}
                        </div>
                    </section>
                `;

                root.querySelector('#ak-qb-gen-form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const fd = new FormData(e.target);
                    await qbApi('/generate-evaluation', {
                        method: 'POST',
                        body: JSON.stringify({
                            semester_id: Number(fd.get('semester_id')),
                            class_subject_id: Number(fd.get('class_subject_id')),
                            assessment_category: fd.get('assessment_category'),
                            title: fd.get('title'),
                            question_count: Number(fd.get('question_count')),
                            randomize: true,
                            avoid_duplicates: true,
                        }),
                    });
                    await loadAll();
                });

                root.querySelector('#ak-sem-form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const fd = new FormData(e.target);
                    await api('/semesters', {
                        method: 'POST',
                        body: JSON.stringify({
                            academic_year_id: Number(fd.get('academic_year_id')),
                            term_number: Number(fd.get('term_number')),
                            name: fd.get('name'),
                            start_date: fd.get('start_date'),
                            end_date: fd.get('end_date'),
                            is_active: true,
                        }),
                    });
                    await loadAll();
                });

                root.querySelector('#ak-week-form')?.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const fd = new FormData(e.target);
                    const objectives = String(fd.get('objectives_raw') || '')
                        .split('\n')
                        .map((s) => s.trim())
                        .filter(Boolean);
                    await api('/weeks', {
                        method: 'POST',
                        body: JSON.stringify({
                            semester_id: Number(fd.get('semester_id')),
                            class_subject_id: Number(fd.get('class_subject_id')),
                            week_number: Number(fd.get('week_number')),
                            week_type: fd.get('week_type'),
                            title: fd.get('title'),
                            start_date: fd.get('start_date'),
                            end_date: fd.get('end_date'),
                            learning_objectives: objectives,
                        }),
                    });
                    await loadAll();
                });
            };

            loadAll();
        })();
        </script>
    </x-slot:bodyEnd>
</x-teacher.layout>
