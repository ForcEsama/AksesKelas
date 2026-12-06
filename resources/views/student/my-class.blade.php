<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kelas saya | AksesKelas</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes')>
@include('components.lucide-sprite')
<div class="min-h-screen">
    <main class="min-w-0 pb-24 lg:pb-0" id="main-content">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#page-content">Lewati ke konten utama</a>
        @include('student.partials.topbar', ['activePage' => 'my-class'])
        <div class="mx-auto w-full max-w-7xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="page-content" tabindex="-1">
            <div class="mb-7">
                <p class="text-sm font-medium text-ak-teal-dark">Ruang belajar</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Kelas Saya</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted sm:text-base">Kelas, mata pelajaran, dan informasi pembelajaran Anda.</p>
            </div>
            <div id="my-class-state" class="grid gap-5 lg:grid-cols-2" data-material-url="{{ route('student.materials') }}" data-login-url="{{ route('login') }}" data-class-endpoint="{{ url('/api/student/my-class') }}" role="status" aria-live="polite" aria-busy="true">
                <div class="rounded-xl border border-ak-line bg-ak-surface p-6 text-sm text-ak-muted">Memuat informasi kelas…</div>
            </div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'my-class'])
<script>
(() => {
    const state = document.getElementById('my-class-state');
    const materialUrl = state.dataset.materialUrl;
    const loginUrl = state.dataset.loginUrl;
    const classEndpoint = state.dataset.classEndpoint;
    const studyIllustration = @json(asset('images/illustrations/student-study.png'));
    const icon = (name, classes = 'size-5') => '<svg class="' + classes + ' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-' + name + '"></use></svg>';
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
    const subjectTones = ['bg-ak-row-blue text-ak-brand-dark', 'bg-ak-row-peach text-ak-navy', 'bg-ak-row-pink text-ak-navy', 'bg-ak-teal-soft text-ak-brand-dark'];
    const emptyClass = () => '<section class="grid items-center gap-6 rounded-xl border border-ak-line bg-ak-surface p-6 sm:grid-cols-[minmax(0,1fr)_minmax(10rem,0.55fr)] sm:p-8 lg:col-span-2"><div><span class="grid size-12 place-items-center rounded-xl bg-ak-brand-soft text-ak-brand">' + icon('school') + '</span><h2 class="mt-5 text-xl font-semibold text-ak-navy">Belum ada kelas aktif</h2><p class="mt-2 max-w-xl text-sm leading-6 text-ak-muted">Kelas akan tampil setelah sekolah menetapkan kelas Anda. Silakan hubungi sekolah atau wali kelas jika informasi ini belum sesuai.</p></div><img class="mx-auto h-auto w-full max-w-56 object-contain" src="' + studyIllustration + '" alt="" aria-hidden="true" width="420" height="340" loading="lazy"></section>';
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
            ? subjects.map((subject, index) => '<li class="flex min-h-16 items-center gap-3 border-b border-ak-line py-3 last:border-0"><span class="grid size-10 shrink-0 place-items-center rounded-lg ' + subjectTones[index % subjectTones.length] + '">' + icon('book-open') + '</span><span class="min-w-0"><strong class="block truncate text-sm font-medium text-ak-navy">' + escapeHtml(subject.name) + '</strong><span class="mt-0.5 block text-xs text-ak-muted">' + escapeHtml(subject.code) + '</span></span></li>').join('')
            : '<li class="rounded-lg bg-ak-paper p-4 text-sm leading-6 text-ak-muted">Mata pelajaran belum ditetapkan untuk kelas ini.</li>';
        state.innerHTML = '<section class="rounded-2xl bg-ak-navy p-6 text-white sm:p-8 lg:col-span-2"><p class="text-sm font-medium text-teal-100">Kelas aktif</p><h2 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Kelas ' + escapeHtml(classroom.name) + '</h2><p class="mt-2 text-sm text-blue-100">' + escapeHtml(school.name || 'Sekolah belum tersedia') + ' · Tahun ajaran ' + escapeHtml(classroom.academic_year) + '</p><a class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-teal px-4 text-sm font-semibold text-ak-navy hover:bg-teal-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="' + escapeHtml(materialUrl) + '">Buka materi ' + icon('arrow-right', 'size-4') + '</a></section>' +
            '<section class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" aria-labelledby="class-information-title"><h2 class="text-lg font-semibold text-ak-navy" id="class-information-title">Informasi kelas</h2><dl class="mt-4 divide-y divide-ak-line">' +
            '<div class="flex items-start justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-sm text-ak-muted">' + icon('calendar-days', 'size-4') + 'Tahun ajaran</dt><dd class="text-right text-sm font-medium text-ak-navy">' + escapeHtml(classroom.academic_year) + '</dd></div>' +
            '<div class="flex items-start justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-sm text-ak-muted">' + icon('users-round', 'size-4') + 'Jumlah siswa</dt><dd class="text-right text-sm font-medium text-ak-navy">' + escapeHtml(classroom.student_count) + '</dd></div>' +
            '<div class="flex items-start justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-sm text-ak-muted">' + icon('school', 'size-4') + 'Sekolah</dt><dd class="text-right text-sm font-medium text-ak-navy">' + escapeHtml(school.name || 'Belum tersedia') + '</dd></div>' +
            '<div class="flex items-start justify-between gap-4 py-3"><dt class="flex items-center gap-2 text-sm text-ak-muted">' + icon('graduation-cap', 'size-4') + 'Wali kelas</dt><dd class="text-right text-sm font-medium text-ak-navy">' + escapeHtml(classroom.homeroom_teacher || 'Belum tersedia') + '</dd></div>' +
            '</dl></section>' +
            '<section class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" aria-labelledby="subject-list-title"><div class="flex items-baseline justify-between gap-3"><h2 class="text-lg font-semibold text-ak-navy" id="subject-list-title">Mata pelajaran</h2><span class="text-sm tabular-nums text-ak-muted">' + subjects.length + '</span></div><ul class="mt-3">' + subjectCards + '</ul></section>';
        state.setAttribute('aria-busy', 'false');
    };
    const renderError = (message, showLogin = false) => {
        state.innerHTML = '<section class="rounded-xl border border-red-200 bg-white p-6 sm:p-8 lg:col-span-2" role="alert"><span class="grid size-11 place-items-center rounded-lg bg-red-50 text-red-800">' + icon('circle-alert') + '</span><h2 class="mt-4 text-lg font-semibold text-ak-navy">Informasi kelas belum dapat dimuat</h2><p class="mt-2 text-sm leading-6 text-ak-muted">' + escapeHtml(message) + '</p><div class="mt-4 flex flex-wrap gap-3"><button class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>' + icon('rotate-cw', 'size-4') + 'Coba lagi</button>' + (showLogin ? '<a class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="' + escapeHtml(loginUrl) + '">Masuk kembali</a>' : '') + '</div></section>';
        state.setAttribute('aria-busy', 'false');
    };
    const load = async () => {
        state.setAttribute('aria-busy', 'true');
        state.innerHTML = '<div class="rounded-xl border border-ak-line bg-ak-surface p-6 text-sm text-ak-muted lg:col-span-2">Memuat informasi kelas…</div>';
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
</body>
</html>
