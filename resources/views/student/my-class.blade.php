<x-student.layout title="Kelas saya" active-page="my-class" :accessibility-preferences="$studentAccessibilityPreferences">
    <x-student.page-header
        number="02"
        kicker="Ruang belajar"
        title="Kelas Saya"
        description="Kelas, mata pelajaran, dan informasi pembelajaran Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-12 sm:px-7 sm:py-16 lg:px-10">
        <div
            id="my-class-state"
            class="min-w-0"
            data-material-url="{{ route('student.materials') }}"
            data-login-url="{{ route('login') }}"
            data-class-endpoint="{{ url('/api/student/my-class') }}"
            role="status"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="border-y border-ak-line py-10 text-sm text-ak-muted">Memuat informasi kelas…</div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const state = document.getElementById('my-class-state');
            const materialUrl = state.dataset.materialUrl;
            const loginUrl = state.dataset.loginUrl;
            const classEndpoint = state.dataset.classEndpoint;
            const studyIllustration = @json(asset('images/illustrations/student-study.png'));
            const icon = (name, classes = 'size-5') => '<svg class="' + classes + ' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-' + name + '"></use></svg>';
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
            const emptyClass = () => '<section class="grid items-center gap-10 border-y border-ak-line py-12 sm:grid-cols-[minmax(0,1fr)_minmax(11rem,0.52fr)]"><div><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">02.1 / Status kelas</p><h2 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy">Belum ada kelas aktif</h2><p class="mt-3 max-w-xl text-base leading-7 text-ak-muted">Kelas akan tampil setelah sekolah menetapkan kelas Anda. Silakan hubungi sekolah atau wali kelas jika informasi ini belum sesuai.</p></div><img class="mx-auto h-auto w-full max-w-60 object-contain" src="' + studyIllustration + '" alt="" aria-hidden="true" width="420" height="340" loading="lazy"></section>';
            const renderClass = (payload) => {
                const classroom = payload?.class;
                if (!classroom) {
                    state.innerHTML = emptyClass();
                    state.setAttribute('aria-busy', 'false');
                    return;
                }
                const school = classroom.school ?? {};
                const subjects = Array.isArray(classroom.subjects) ? classroom.subjects : [];
                const subjectRows = subjects.length
                    ? subjects.map((subject, index) => '<li class="grid gap-2 py-5 sm:grid-cols-[3.5rem_minmax(0,1fr)_auto] sm:items-baseline sm:gap-6"><span class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-ak-brand">' + String(index + 1).padStart(2, '0') + '</span><strong class="min-w-0 text-lg font-semibold text-ak-navy sm:text-xl">' + escapeHtml(subject.name) + '</strong><span class="text-xs font-semibold uppercase tracking-[0.08em] tabular-nums text-ak-muted">' + escapeHtml(subject.code) + '</span></li>').join('')
                    : '<li class="py-7 text-sm leading-6 text-ak-muted">Mata pelajaran belum ditetapkan untuk kelas ini.</li>';
                state.innerHTML = '<div class="grid gap-10 border-b border-ak-line pb-12 lg:grid-cols-12 lg:items-start lg:gap-12">' +
                    '<section class="min-w-0 border-l-2 border-ak-brand pl-6 lg:col-span-6" aria-labelledby="class-heading">' +
                    '<p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">02.1 / Kelas aktif</p>' +
                    '<h2 class="mt-3 text-4xl font-semibold leading-[1.06] tracking-[-0.025em] text-ak-navy sm:text-5xl" id="class-heading">Kelas ' + escapeHtml(classroom.name) + '</h2>' +
                    '<p class="mt-4 text-base leading-7 text-ak-muted">' + escapeHtml(school.name || 'Sekolah belum tersedia') + ' · Tahun ajaran ' + escapeHtml(classroom.academic_year) + '</p>' +
                    '<a class="mt-7 inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="' + escapeHtml(materialUrl) + '">Buka materi ' + icon('arrow-right', 'size-4') + '</a>' +
                    '</section>' +
                    '<section class="min-w-0 lg:col-span-6" aria-labelledby="class-information-title">' +
                    '<h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-muted" id="class-information-title">Informasi kelas</h2>' +
                    '<dl class="mt-4 divide-y divide-ak-line border-y border-ak-line">' +
                    '<div class="flex items-baseline justify-between gap-4 py-4"><dt class="text-sm text-ak-muted">Tahun ajaran</dt><dd class="text-right text-sm font-semibold tabular-nums text-ak-navy">' + escapeHtml(classroom.academic_year) + '</dd></div>' +
                    '<div class="flex items-baseline justify-between gap-4 py-4"><dt class="text-sm text-ak-muted">Jumlah siswa</dt><dd class="text-right text-sm font-semibold tabular-nums text-ak-navy">' + escapeHtml(classroom.student_count) + ' siswa</dd></div>' +
                    '<div class="flex items-baseline justify-between gap-4 py-4"><dt class="text-sm text-ak-muted">Sekolah</dt><dd class="text-right text-sm font-semibold text-ak-navy">' + escapeHtml(school.name || 'Belum tersedia') + '</dd></div>' +
                    '<div class="flex items-baseline justify-between gap-4 py-4"><dt class="text-sm text-ak-muted">Wali kelas</dt><dd class="text-right text-sm font-semibold text-ak-navy">' + escapeHtml(classroom.homeroom_teacher || 'Belum tersedia') + '</dd></div>' +
                    '</dl></section></div>' +
                    '<section class="grid gap-10 pt-12 lg:grid-cols-[minmax(0,0.34fr)_minmax(0,1fr)] lg:items-start lg:gap-14" aria-labelledby="subject-list-title">' +
                    '<div class="min-w-0"><p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark"><span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span><span>02.2 / Kurikulum</span></p>' +
                    '<h2 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy" id="subject-list-title">Mata pelajaran</h2>' +
                    '<p class="mt-4 text-4xl font-semibold tracking-tight tabular-nums text-ak-navy">' + subjects.length + '</p>' +
                    '<p class="mt-1 text-sm text-ak-muted">Mata pelajaran aktif pada kelas Anda.</p></div>' +
                    '<ol class="min-w-0 divide-y divide-ak-line border-y border-ak-line">' + subjectRows + '</ol></section>';
                state.setAttribute('aria-busy', 'false');
            };
            const renderError = (message, showLogin = false) => {
                state.innerHTML = '<section class="border-y border-red-200 py-10" role="alert"><span class="grid size-11 place-items-center rounded-lg bg-red-50 text-red-800">' + icon('circle-alert') + '</span><h2 class="mt-4 text-2xl font-semibold text-ak-navy">Informasi kelas belum dapat dimuat</h2><p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">' + escapeHtml(message) + '</p><div class="mt-5 flex flex-wrap gap-3"><button class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>' + icon('rotate-cw', 'size-4') + 'Coba lagi</button>' + (showLogin ? '<a class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="' + escapeHtml(loginUrl) + '">Masuk kembali</a>' : '') + '</div></section>';
                state.setAttribute('aria-busy', 'false');
            };
            const load = async () => {
                state.setAttribute('aria-busy', 'true');
                state.innerHTML = '<div class="border-y border-ak-line py-10 text-sm text-ak-muted">Memuat informasi kelas…</div>';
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
