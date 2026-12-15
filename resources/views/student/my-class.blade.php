<x-student.layout title="Kelas saya" active-page="my-class" :accessibility-preferences="$studentAccessibilityPreferences">
    <x-student.page-header
        number="02"
        kicker="Ruang belajar"
        title="Kelas Saya"
        description="Kelas, mata pelajaran, dan informasi pembelajaran Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10">
        <div
            id="my-class-state"
            class="min-w-0"
            data-material-url="{{ route('student.materials') }}"
            data-subject-detail-base="{{ url('/materi/mapel') }}"
            data-evaluations-url="{{ route('student.evaluations') }}"
            data-login-url="{{ route('login') }}"
            data-class-endpoint="{{ url('/api/student/my-class') }}"
            role="status"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">Memuat informasi kelas…</div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const state = document.getElementById('my-class-state');
            if (!state) return;
            const materialUrl = state.dataset.materialUrl;
            const subjectDetailBase = state.dataset.subjectDetailBase;
            const evaluationsUrl = state.dataset.evaluationsUrl;
            const loginUrl = state.dataset.loginUrl;
            const classEndpoint = state.dataset.classEndpoint;
            const studyIllustration = @json(asset('images/illustrations/student-study.png'));
            const icon = (name, classes = 'size-5') => '<svg class="' + classes + ' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-' + name + '"></use></svg>';
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);

            const emptyClass = () => `
                <section class="ak-surface-elevated grid items-center gap-8 rounded-3xl border border-ak-line p-8 sm:grid-cols-[minmax(0,1fr)_minmax(11rem,0.52fr)] sm:p-10">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-ak-line bg-ak-paper/70 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">02.1 / Status kelas</span>
                        <h2 class="mt-4 text-3xl font-semibold tracking-tight text-ak-navy">Belum ada kelas aktif</h2>
                        <p class="mt-3 max-w-xl text-base leading-7 text-ak-muted">Kelas akan tampil setelah sekolah menetapkan kelas Anda. Silakan hubungi sekolah atau wali kelas jika informasi ini belum sesuai.</p>
                    </div>
                    <img class="mx-auto h-auto w-full max-w-60 object-contain" src="${studyIllustration}" alt="" aria-hidden="true" width="420" height="340" loading="lazy">
                </section>
            `;

            const renderClass = (payload) => {
                const classroom = payload?.class;
                if (!classroom) {
                    state.innerHTML = emptyClass();
                    state.setAttribute('aria-busy', 'false');
                    return;
                }
                const school = classroom.school ?? {};
                const subjects = Array.isArray(classroom.subjects) ? classroom.subjects : [];

                const subjectCards = subjects.length
                    ? subjects.map((subject, index) => `
                        <li>
                            <a
                                href="${escapeHtml(subject.id ? `${subjectDetailBase}/${encodeURIComponent(subject.id)}` : materialUrl)}"
                                class="ak-surface-elevated group flex h-full flex-col justify-between rounded-2xl border border-ak-line bg-ak-surface p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-ak-brand/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-ak-brand-soft text-xs font-bold tabular-nums text-ak-brand">${String(index + 1).padStart(2, '0')}</span>
                                    <span class="rounded-full border border-ak-line bg-ak-paper/70 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-[0.08em] tabular-nums text-ak-teal-dark">${escapeHtml(subject.code || 'MAPEL')}</span>
                                </div>
                                <div class="mt-4">
                                    <strong class="block text-base font-semibold leading-snug text-ak-navy transition-colors group-hover:text-ak-brand sm:text-lg">${escapeHtml(subject.name)}</strong>
                                    <span class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-ak-muted transition-colors group-hover:text-ak-brand">
                                        <span>Lihat materi</span>
                                        ${icon('arrow-right', 'size-3.5 transition-transform group-hover:translate-x-0.5')}
                                    </span>
                                </div>
                            </a>
                        </li>
                    `).join('')
                    : `<li class="ak-surface-elevated col-span-full rounded-2xl border border-ak-line p-8 text-sm leading-6 text-ak-muted">Mata pelajaran belum ditetapkan untuk kelas ini.</li>`;

                state.innerHTML = `
                    <div class="grid gap-6 lg:grid-cols-12 lg:items-stretch">
                        <section class="ak-surface-elevated flex min-w-0 flex-col justify-between overflow-hidden rounded-3xl border border-ak-line bg-ak-surface/95 lg:col-span-7" aria-labelledby="class-heading">
                            <div class="p-6 sm:p-8">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-2 rounded-full border border-ak-line bg-ak-paper/70 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                                        <span class="size-1.5 rounded-full bg-ak-teal-dark" aria-hidden="true"></span>
                                        <span>02.1 / Kelas aktif</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-ak-teal-soft px-3 py-1 text-xs font-semibold text-ak-teal-dark">Aktif</span>
                                </div>

                                <h2 class="mt-5 text-3xl font-semibold leading-[1.06] tracking-[-0.025em] text-ak-navy sm:text-4xl lg:text-5xl" id="class-heading">Kelas ${escapeHtml(classroom.name)}</h2>
                                <p class="mt-3 text-sm leading-6 text-ak-muted sm:text-base">${escapeHtml(school.name || 'Sekolah belum tersedia')} · Tahun ajaran ${escapeHtml(classroom.academic_year)}</p>

                                <div class="mt-7 flex flex-wrap items-center gap-3">
                                    <a class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-ak-brand px-5 text-sm font-semibold text-white shadow-md shadow-ak-brand/20 transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(materialUrl)}">
                                        <span>Buka materi</span>
                                        ${icon('arrow-right', 'size-4')}
                                    </a>
                                    <a class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-ak-line bg-ak-surface px-5 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand/35 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(evaluationsUrl)}">
                                        <span>Tugas &amp; Evaluasi</span>
                                    </a>
                                </div>
                            </div>

                            <dl class="grid divide-y divide-ak-line border-t border-ak-line bg-ak-paper/50 sm:grid-cols-3 sm:divide-x sm:divide-y-0" aria-label="Informasi kelas">
                                <div class="px-5 py-4">
                                    <dt class="text-xs font-medium text-ak-muted">Wali kelas</dt>
                                    <dd class="mt-1 truncate text-sm font-semibold text-ak-navy">${escapeHtml(classroom.homeroom_teacher || 'Belum tersedia')}</dd>
                                </div>
                                <div class="px-5 py-4">
                                    <dt class="text-xs font-medium text-ak-muted">Jumlah siswa</dt>
                                    <dd class="mt-1 text-sm font-semibold tabular-nums text-ak-navy">${escapeHtml(classroom.student_count)} siswa</dd>
                                </div>
                                <div class="px-5 py-4">
                                    <dt class="text-xs font-medium text-ak-muted">Tahun ajaran</dt>
                                    <dd class="mt-1 text-sm font-semibold tabular-nums text-ak-navy">${escapeHtml(classroom.academic_year)}</dd>
                                </div>
                            </dl>
                        </section>

                        <figure class="ak-surface-elevated flex min-w-0 flex-col justify-between overflow-hidden rounded-3xl border border-ak-line bg-ak-surface/95 lg:col-span-5">
                            <div class="flex items-center justify-between border-b border-ak-line px-5 py-3.5 text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">
                                <span>Ringkasan kurikulum</span>
                                <span class="truncate text-ak-teal-dark">${escapeHtml(school.name || 'AksesKelas')}</span>
                            </div>
                            <div class="relative flex flex-1 items-center justify-center px-6 py-6">
                                <div class="pointer-events-none absolute inset-x-10 inset-y-4 rounded-full bg-ak-brand-soft/60 blur-2xl" aria-hidden="true"></div>
                                <img class="relative z-10 mx-auto h-auto w-full max-w-64 object-contain" src="${studyIllustration}" alt="Ilustrasi siswa belajar bersama materi kelas." width="420" height="340" loading="lazy">
                            </div>
                            <figcaption class="flex items-baseline justify-between gap-4 border-t border-ak-line bg-ak-paper/50 px-5 py-4">
                                <span class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Mata pelajaran aktif</span>
                                <span class="text-3xl font-semibold tracking-tight tabular-nums text-ak-navy">${subjects.length}</span>
                            </figcaption>
                        </figure>
                    </div>

                    <section class="mt-12" aria-labelledby="subject-list-title">
                        <div class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-ak-line pb-5">
                            <div>
                                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                                    <span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span>
                                    <span>02.2 / Kurikulum</span>
                                </p>
                                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="subject-list-title">Mata pelajaran di kelas</h2>
                            </div>
                            <span class="rounded-full border border-ak-line bg-ak-surface px-3.5 py-1.5 text-xs font-semibold tabular-nums text-ak-muted">${subjects.length} mata pelajaran</span>
                        </div>
                        <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">${subjectCards}</ol>
                    </section>
                `;
                state.setAttribute('aria-busy', 'false');
            };

            const renderError = (message, showLogin = false) => {
                state.innerHTML = `
                    <section class="ak-surface-elevated rounded-2xl border border-red-200 p-8" role="alert">
                        <span class="grid size-11 place-items-center rounded-xl bg-red-50 text-red-800">${icon('circle-alert')}</span>
                        <h2 class="mt-4 text-2xl font-semibold text-ak-navy">Informasi kelas belum dapat dimuat</h2>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">${escapeHtml(message)}</p>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <button class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>${icon('rotate-cw', 'size-4')}Coba lagi</button>
                            ${showLogin ? `<a class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${escapeHtml(loginUrl)}">Masuk kembali</a>` : ''}
                        </div>
                    </section>
                `;
                state.setAttribute('aria-busy', 'false');
            };

            const load = async () => {
                state.setAttribute('aria-busy', 'true');
                state.innerHTML = '<div class="ak-surface-elevated rounded-2xl border border-ak-line p-8 text-sm text-ak-muted">Memuat informasi kelas…</div>';
                try {
                    const response = await fetch(classEndpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    let body;
                    try { body = await response.json(); } catch (_) { throw new Error('Respons server tidak dapat dibaca. Coba lagi.'); }
                    if (response.status === 401) return renderError('Sesi Anda sudah berakhir. Silakan masuk kembali.', true);
                    if (response.status === 403) return renderError('Akun ini tidak memiliki akses siswa atau sedang tidak aktif.');
                    if (response.status === 409) return renderError(body.message || 'Konfigurasi kelas belum konsisten. Hubungi administrator sekolah.');
                    if (!response.ok || !body.data) return renderError('Terjadi kendala saat mengambil informasi kelas.');
                    renderClass(body.data);
                } catch (error) {
                    renderError(error.message || 'Tidak dapat terhubung ke server. Periksa koneksi internet lalu coba lagi.');
                }
            };
            state.addEventListener('click', (event) => { if (event.target.closest('[data-retry]')) load(); });
            load();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
