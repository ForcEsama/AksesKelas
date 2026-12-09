<x-student.layout
    title="Progres Belajar"
    active-page="progress"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
>
    <x-student.page-header
        number="05"
        kicker="Perkembangan belajar"
        title="Progres belajar"
        description="Pantau materi yang telah Anda selesaikan di setiap mata pelajaran serta riwayat evaluasi yang sudah dikerjakan."
    />

    <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <div id="student-progress-root" data-endpoint="{{ url('/api/student/progress') }}" data-materials-url="{{ route('student.materials') }}" data-evaluations-url="{{ route('student.evaluations') }}" role="status" aria-live="polite" aria-busy="true">
            <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat progres belajar…</p>
        </div>
    </div>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const root = document.getElementById('student-progress-root');
            if (!root) return;
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

            const load = async () => {
                root.setAttribute('aria-busy', 'true');
                try {
                    const res = await fetch(root.dataset.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) throw new Error('Progres belajar belum dapat dimuat.');
                    const json = await res.json();
                    const data = json.data || {};
                    root.setAttribute('aria-busy', 'false');

                    if (!data.has_class) {
                        root.innerHTML = `<section class="border-y border-ak-line py-12"><p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">01 / Status kelas</p><h2 class="mt-2 text-2xl font-semibold text-ak-navy">Belum ada kelas aktif</h2><p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">Progres belajar akan tercatat setelah kelas aktif Anda ditetapkan oleh sekolah.</p></section>`;
                        return;
                    }

                    const s = data.summary || {};
                    const subjects = Array.isArray(data.subjects) ? data.subjects : [];
                    const results = Array.isArray(data.evaluation_results) ? data.evaluation_results : [];
                    const history = Array.isArray(data.material_history) ? data.material_history : [];

                    const subjectRows = subjects.length
                        ? subjects.map((item, idx) => `
                            <li class="grid gap-3 py-5 sm:grid-cols-[3rem_minmax(0,1fr)_12rem] sm:items-center sm:gap-6">
                                <span class="text-xl font-semibold tabular-nums text-ak-brand">${String(idx + 1).padStart(2, '0')}</span>
                                <div class="min-w-0">
                                    <p class="text-base font-semibold text-ak-navy">${esc(item.name)}</p>
                                    <p class="mt-0.5 text-xs text-ak-muted">${esc(item.materials_completed)} dari ${esc(item.materials_total)} materi selesai</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-ak-brand-soft"><div class="h-full bg-ak-brand" style="width:${Number(item.percent) || 0}%"></div></div>
                                    <span class="w-10 text-right text-xs font-semibold tabular-nums text-ak-navy">${esc(item.percent)}%</span>
                                </div>
                            </li>`).join('')
                        : '<li class="py-6 text-sm text-ak-muted">Belum ada mata pelajaran aktif.</li>';

                    const evalRows = results.length
                        ? results.map((ev) => `
                            <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-teal-dark">${esc(ev.subject_name)}</p>
                                    <p class="mt-1 text-base font-semibold text-ak-navy">${esc(ev.title)}</p>
                                </div>
                                <a class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${esc(root.dataset.evaluationsUrl)}/${encodeURIComponent(ev.evaluation_id)}/hasil">${ev.results_published ? 'Lihat hasil' : 'Menunggu nilai'}</a>
                            </li>`).join('')
                        : '<li class="py-6 text-sm text-ak-muted">Belum ada evaluasi yang dikirim.</li>';

                    const historyRows = history.length
                        ? history.map((item) => {
                            const date = item.last_accessed_at ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(item.last_accessed_at)) : 'Waktu akses tidak tersedia';
                            return `<li class="flex flex-wrap items-center justify-between gap-4 py-4"><div class="min-w-0"><p class="text-base font-semibold text-ak-navy">${esc(item.title)}</p><p class="mt-1 text-sm text-ak-muted">${esc(item.subject_name)} · ${esc(item.class_name)}</p><p class="mt-1 text-xs text-ak-muted">Terakhir dibuka ${esc(date)} · ${item.is_completed ? 'Selesai' : 'Belum selesai'}</p></div><a class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="/materi/${encodeURIComponent(item.material_id)}">Lanjutkan</a></li>`;
                        }).join('')
                        : '<li class="py-6 text-sm text-ak-muted">Belum ada riwayat materi. Materi yang dibuka akan muncul di sini.</li>';

                    root.innerHTML = `
                        <div class="space-y-12">
                            <dl class="grid divide-y divide-ak-line border-y border-ak-line bg-ak-surface/85 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                                <div class="p-6"><dt class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Progres keseluruhan</dt><dd class="mt-2 text-4xl font-semibold tabular-nums text-ak-brand">${esc(s.overall_percent ?? 0)}%</dd></div>
                                <div class="p-6"><dt class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Materi selesai dibaca</dt><dd class="mt-2 text-4xl font-semibold tabular-nums text-ak-navy">${esc(s.materials_completed ?? 0)} <span class="text-lg font-medium text-ak-muted">/ ${esc(s.materials_total ?? 0)}</span></dd></div>
                                <div class="p-6"><dt class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-muted">Evaluasi dikirim</dt><dd class="mt-2 text-4xl font-semibold tabular-nums text-ak-navy">${esc(s.evaluations_completed ?? 0)} <span class="text-lg font-medium text-ak-muted">/ ${esc(s.evaluations_total ?? 0)}</span></dd></div>
                            </dl>

                            <section class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12">
                                <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">01 / Per mata pelajaran</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy">Kemajuan materi</h2><p class="mt-2 text-sm leading-6 text-ak-muted">Tandai materi selesai di halaman detail materi untuk memperbarui progres ini.</p></div>
                                <ol class="divide-y divide-ak-line border-y border-ak-line">${subjectRows}</ol>
                            </section>

                            <section class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12">
                                <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">02 / Evaluasi</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy">Riwayat evaluasi</h2></div>
                                <ul class="divide-y divide-ak-line border-y border-ak-line">${evalRows}</ul>
                            </section>

                            <section class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12">
                                <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">03 / Bacaan</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy">Riwayat materi</h2><p class="mt-2 text-sm leading-6 text-ak-muted">Diurutkan dari waktu akses terbaru.</p></div>
                                <ul class="divide-y divide-ak-line border-y border-ak-line">${historyRows}</ul>
                            </section>
                        </div>`;
                } catch (err) {
                    root.setAttribute('aria-busy', 'false');
                    root.innerHTML = `<div class="border-y border-red-200 py-8" role="alert"><p class="text-sm text-red-900">${esc(err.message)}</p><button class="mt-4 min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" type="button" data-retry>Coba lagi</button></div>`;
                }
            };

            root.addEventListener('click', (e) => { if (e.target.closest('[data-retry]')) load(); });
            load();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
