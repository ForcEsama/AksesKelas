<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Materi Pembelajaran | AksesKelas</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-ak-paper font-sans text-ak-ink" @include('student.partials.accessibility-attributes')>
@include('components.lucide-sprite')
<div class="min-h-screen">
    <main class="min-w-0 pb-24 lg:pb-0" id="main-content">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#page-content">Lewati ke konten utama</a>
        @include('student.partials.topbar', ['activePage' => 'materials'])
        <div class="mx-auto w-full max-w-7xl px-4 py-7 sm:px-7 lg:px-10 lg:py-10" id="page-content" tabindex="-1">
            <div class="mb-7"><p class="text-sm font-medium text-ak-teal-dark">Ruang belajar</p><h1 class="mt-1 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Materi Pembelajaran</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">Materi yang diterbitkan untuk kelas aktif Anda.</p></div>
            <section class="mb-6 flex flex-col gap-4 rounded-xl border border-ak-line bg-ak-surface p-5 sm:flex-row sm:items-end sm:justify-between sm:p-6"><div><p class="text-sm font-medium text-ak-teal-dark">Kelas aktif</p><h2 class="mt-1 text-xl font-semibold text-ak-navy" id="materials-class-name">Materi untuk kelas Anda</h2><p class="mt-1 text-sm text-ak-muted" id="materials-class-meta">Daftar materi yang tersedia akan ditampilkan di sini.</p></div><label class="grid w-full gap-1.5 text-sm font-medium text-ak-navy sm:max-w-xs" for="materials-subject">Mata pelajaran<select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 text-sm disabled:bg-ak-paper disabled:text-ak-muted" id="materials-subject" disabled><option value="">Semua mata pelajaran</option></select></label></section>
            <div id="materials-state" class="grid gap-4" role="status" aria-live="polite"><div class="rounded-xl border border-ak-line bg-ak-surface p-6 text-sm text-ak-muted">Memuat materi pembelajaran…</div></div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'materials'])
<script>
(() => {
    const state = document.getElementById('materials-state');
    const tailwindClasses = {
        'lucide-icon': 'size-5 shrink-0',
        'materials-empty': 'grid items-center gap-6 border-y border-ak-line bg-white px-5 py-8 sm:grid-cols-[minmax(0,1fr)_minmax(10rem,0.5fr)] sm:px-8',
        'materials-card': 'flex flex-col gap-4 rounded-xl border border-ak-line bg-white p-5 sm:flex-row sm:p-6',
        'materials-card-icon': 'grid size-11 shrink-0 place-items-center rounded-lg',
        'materials-card-copy': 'min-w-0 flex-1',
        'materials-card-meta': 'flex flex-wrap gap-x-3 gap-y-1 text-xs font-medium text-ak-muted',
        'materials-detail-card-link': 'rounded-sm text-ak-navy hover:text-ak-brand focus-visible:underline',
        'materials-more-wrap': 'flex justify-center py-3',
        'materials-error': 'rounded-xl border border-red-200 bg-white p-6',
        'materials-inline-error': 'rounded-lg bg-red-50 p-4 text-sm text-red-900',
        'materials-message': 'rounded-xl border border-ak-line bg-white p-6 text-sm text-ak-muted',
        'my-class-spinner': 'mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand motion-reduce:animate-none',
    };
    function applyTailwindClasses() {
        Object.entries(tailwindClasses).forEach(([hook, classes]) => {
            state.querySelectorAll('.' + hook).forEach((element) => element.classList.add(...classes.split(' ')));
        });
        state.querySelectorAll('.materials-empty h2, .materials-error h2').forEach((element) => element.classList.add('mt-3', 'font-semibold', 'text-ak-navy'));
        state.querySelectorAll('.materials-empty p, .materials-error p').forEach((element) => element.classList.add('mt-2', 'text-sm', 'leading-6', 'text-ak-muted'));
        state.querySelectorAll('.materials-card h2').forEach((element) => element.classList.add('mt-2', 'text-lg', 'font-semibold'));
        state.querySelectorAll('.materials-card p').forEach((element) => element.classList.add('mt-2', 'text-sm', 'leading-6', 'text-ak-muted'));
        state.querySelectorAll('.materials-card time').forEach((element) => element.classList.add('mt-3', 'block', 'text-xs', 'text-ak-muted'));
        state.querySelectorAll('.materials-empty > .lucide-icon').forEach((element) => element.classList.add('hidden'));
        state.querySelectorAll('.materials-more-wrap button, .materials-error button').forEach((element) => element.classList.add('inline-flex', 'min-h-11', 'items-center', 'rounded-lg', 'bg-ak-brand', 'px-4', 'text-sm', 'font-semibold', 'text-white', 'hover:bg-ak-brand-dark'));
        state.querySelectorAll('.materials-error a').forEach((element) => element.classList.add('ml-2', 'inline-flex', 'min-h-11', 'items-center', 'px-3', 'text-sm', 'font-semibold', 'text-ak-brand'));
    }
    new MutationObserver(applyTailwindClasses).observe(state, { childList: true, subtree: true });
    const subjectSelect = document.getElementById('materials-subject');
    const className = document.getElementById('materials-class-name');
    const classMeta = document.getElementById('materials-class-meta');
    const icon = (name) => `<svg class="lucide-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#lucide-${name}"></use></svg>`;
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
    const typeLabel = (type) => ({ text: 'Bacaan', link: 'Tautan', pdf: 'PDF', image: 'Gambar', video: 'Video' })[type] || 'Materi';
    const typeTone = (type) => ({
        text: 'bg-ak-row-blue text-ak-brand-dark',
        link: 'bg-ak-row-peach text-ak-navy',
        pdf: 'bg-ak-row-pink text-ak-navy',
        image: 'bg-ak-teal-soft text-ak-brand-dark',
        video: 'bg-ak-row-peach text-ak-navy',
    })[type] || 'bg-ak-brand-soft text-ak-brand';
    let currentPage = 1;
    let lastPage = 1;
    let loaded = [];
    let classAvailable = false;
    const endpoint = (base, params = {}) => {
        const url = new URL(base, window.location.origin);
        Object.entries(params).forEach(([key, value]) => { if (value !== null && value !== '') url.searchParams.set(key, value); });
        return url;
    };
    const getJson = async (url) => {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        let body;
        try { body = await response.json(); } catch (_) { throw new Error('Respons server tidak dapat dibaca. Coba lagi.'); }
        if (response.status === 401) throw new Error('Sesi Anda telah berakhir. Silakan masuk kembali.');
        if (response.status === 403) throw new Error('Akun ini tidak memiliki akses siswa atau sedang tidak aktif.');
        if (response.status === 409) throw new Error(body.message || 'Data kelas belum konsisten. Hubungi administrator sekolah.');
        if (!response.ok) throw new Error(response.status >= 500 ? 'Server sedang mengalami kendala. Coba lagi beberapa saat.' : (body.message || 'Permintaan tidak dapat diproses.'));
        return body;
    };
    const renderCards = () => {
        if (!loaded.length) {
            state.innerHTML = `<div class="materials-empty"><div><p class="text-sm font-semibold tabular-nums text-ak-teal-dark">Materi / Kosong</p><h2>Belum ada materi</h2><p>${classAvailable ? 'Belum ada materi yang diterbitkan untuk mata pelajaran kelas Anda.' : 'Anda belum memiliki kelas aktif. Materi akan tersedia setelah kelas ditetapkan.'}</p></div><img class="mx-auto h-auto w-full max-w-56 object-contain" src="{{ asset('images/illustrations/digital-learning.png') }}" alt="" aria-hidden="true" width="395" height="300" loading="lazy"></div>`;
            return;
        }
        const cards = loaded.map((material) => {
            const publishedAt = material.published_at ? new Date(material.published_at) : null;
            const publishedDate = publishedAt && !Number.isNaN(publishedAt.getTime())
                ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(publishedAt)
                : null;
            const detailUrl = `{{ url('/materi') }}/${encodeURIComponent(material.id)}`;
            const contentKind = ['text', 'link', 'pdf', 'image', 'video'].includes(material.content_type) ? material.content_type : 'other';
            return `<article class="materials-card materials-card--${contentKind}"><div class="materials-card-icon ${typeTone(contentKind)}">${icon(material.content_type === 'link' ? 'external-link' : material.content_type === 'text' ? 'book-open' : 'file-text')}</div><div class="materials-card-copy"><div class="materials-card-meta"><span>${escapeHtml(material.subject?.name || 'Mata pelajaran belum tersedia')}</span><span>${escapeHtml(typeLabel(material.content_type))}</span></div><h2><a class="materials-detail-card-link" href="${escapeHtml(detailUrl)}">${escapeHtml(material.title)}</a></h2>${material.description ? `<p>${escapeHtml(material.description)}</p>` : ''}${publishedDate ? `<time datetime="${escapeHtml(material.published_at)}">Diterbitkan ${escapeHtml(publishedDate)}</time>` : ''}</div></article>`;
        }).join('');
        state.innerHTML = `${cards}${currentPage < lastPage ? '<div class="materials-more-wrap"><button type="button" data-more>Muat materi berikutnya</button></div>' : ''}`;
    };
    const loadPage = async (page = 1, append = false) => {
        if (page === 1) {
            state.setAttribute('aria-busy', 'true');
            state.innerHTML = '<div class="materials-message"><span class="my-class-spinner" aria-hidden="true"></span>Memuat materi pembelajaran…</div>';
        }
        try {
            const body = await getJson(endpoint('{{ url('/api/student/materials') }}', { per_page: 15, subject_id: subjectSelect.value, page }));
            const pagination = body.data || {};
            const rows = Array.isArray(pagination.data) ? pagination.data : [];
            currentPage = Number(pagination.current_page || page);
            lastPage = Number(pagination.last_page || currentPage);
            loaded = append ? [...loaded, ...rows] : rows;
            renderCards();
            state.setAttribute('aria-busy', 'false');
        } catch (error) {
            if (error.message.startsWith('Sesi Anda') || error.message.startsWith('Akun ini')) {
                loaded = [];
                state.setAttribute('aria-busy', 'false');
                state.innerHTML = `<section class="materials-error" role="alert">${icon('circle-alert')}<h2>Akses materi terhenti</h2><p>${escapeHtml(error.message)}</p>${error.message.startsWith('Sesi Anda') ? '<a href="{{ route('login') }}">Masuk kembali</a>' : ''}</section>`;
                return;
            }
            if (page > 1 && loaded.length) {
                state.insertAdjacentHTML('beforeend', `<p class="materials-inline-error" role="alert">${escapeHtml(error.message)} <button type="button" data-retry-more>Coba lagi</button></p>`);
            } else {
                state.innerHTML = `<section class="materials-error" role="alert">${icon('circle-alert')}<h2>Materi belum dapat dimuat</h2><p>${escapeHtml(error.message)}</p><button type="button" data-retry> Coba lagi</button>${error.message.startsWith('Sesi Anda') ? '<a href="{{ route('login') }}">Masuk kembali</a>' : ''}</section>`;
            }
        }
    };
    const loadClass = async () => {
        state.setAttribute('aria-busy', 'true');
        try {
            const body = await getJson('{{ url('/api/student/my-class') }}');
            const classroom = body.data?.class;
            if (classroom) {
                classAvailable = true;
                className.textContent = `Kelas ${classroom.name}`;
                classMeta.textContent = `${classroom.school?.name || 'Sekolah belum tersedia'} · Tahun ajaran ${classroom.academic_year || 'Belum tersedia'}`;
                const subjects = Array.isArray(classroom.subjects) ? classroom.subjects : [];
                subjectSelect.innerHTML = '<option value="">Semua mata pelajaran</option>' + subjects.map((subject) => `<option value="${escapeHtml(subject.id)}">${escapeHtml(subject.name)}</option>`).join('');
                subjectSelect.disabled = subjects.length === 0;
            } else {
                classAvailable = false;
                className.textContent = 'Belum ada kelas aktif';
                classMeta.textContent = 'Materi akan tersedia setelah sekolah menetapkan kelas Anda.';
                subjectSelect.disabled = true;
            }
            await loadPage();
            state.setAttribute('aria-busy', 'false');
        } catch (error) {
            state.innerHTML = `<section class="materials-error" role="alert">${icon('circle-alert')}<h2>Materi belum dapat dimuat</h2><p>${escapeHtml(error.message)}</p><button type="button" data-retry> Coba lagi</button>${error.message.startsWith('Sesi Anda') ? '<a href="{{ route('login') }}">Masuk kembali</a>' : ''}</section>`;
        }
    };
    subjectSelect.addEventListener('change', () => { loaded = []; currentPage = 1; loadPage(); });
    state.addEventListener('click', (event) => {
        if (event.target.closest('[data-more]')) loadPage(currentPage + 1, true);
        if (event.target.closest('[data-retry-more]')) loadPage(currentPage + 1, true);
        if (event.target.closest('[data-retry]')) loadClass();
    });
    loadClass();
})();
</script>
</body>
</html>
