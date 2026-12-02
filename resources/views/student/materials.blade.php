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
<body class="student-dashboard-page materials-page">
@include('components.lucide-sprite')
@php
    $initials = collect(explode(' ', trim($studentName)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp
<div class="student-dashboard">
    @include('student.partials.sidebar', ['activePage' => 'materials'])
    <main class="student-main" id="main-content">
        <header class="student-topbar materials-topbar">
            <div class="student-mobile-brand"><span class="dashboard-brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 8c5-2 10-1 16 2v23c-6-3-11-4-16-2V8Z" fill="currentColor"/><path d="M36 8c-5-2-10-1-16 2v23c6-3 11-4 16-2V8Z" fill="currentColor"/></svg></span><strong>AksesKelas</strong></div>
            <div class="student-page-title"><h1>Materi Pembelajaran</h1><p>Materi yang diterbitkan untuk kelas aktif Anda.</p></div>
            <div class="student-top-actions"><span class="dashboard-avatar" aria-hidden="true">{{ $initials }}</span><span class="dashboard-account-name">{{ $studentName }}</span></div>
        </header>
        <div class="student-content materials-content">
            <section class="materials-heading"><div><p class="materials-kicker">Kelas aktif</p><h2 id="materials-class-name">Materi untuk kelas Anda</h2><p id="materials-class-meta">Daftar materi yang tersedia akan ditampilkan di sini.</p></div><label class="materials-filter-label" for="materials-subject">Mata pelajaran<select id="materials-subject" disabled><option value="">Semua mata pelajaran</option></select></label></section>
            <div id="materials-state" class="materials-list" role="status" aria-live="polite"><div class="materials-message"><span class="my-class-spinner" aria-hidden="true"></span><p>Memuat materi pembelajaran…</p></div></div>
        </div>
    </main>
</div>
@include('student.partials.mobile-navigation', ['activePage' => 'materials'])
<script>
(() => {
    const state = document.getElementById('materials-state');
    const subjectSelect = document.getElementById('materials-subject');
    const className = document.getElementById('materials-class-name');
    const classMeta = document.getElementById('materials-class-meta');
    const icon = (name) => `<svg class="lucide-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#lucide-${name}"></use></svg>`;
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
    const typeLabel = (type) => ({ text: 'Bacaan', link: 'Tautan', pdf: 'PDF', image: 'Gambar', video: 'Video' })[type] || 'Materi';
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
            state.innerHTML = `<div class="materials-empty">${icon('library')}<h2>Belum ada materi</h2><p>${classAvailable ? 'Belum ada materi yang diterbitkan untuk mata pelajaran kelas Anda.' : 'Anda belum memiliki kelas aktif. Materi akan tersedia setelah kelas ditetapkan.'}</p></div>`;
            return;
        }
        const cards = loaded.map((material) => {
            const publishedAt = material.published_at ? new Date(material.published_at) : null;
            const publishedDate = publishedAt && !Number.isNaN(publishedAt.getTime())
                ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(publishedAt)
                : null;
            const detailUrl = `{{ url('/materi') }}/${encodeURIComponent(material.id)}`;
            const contentKind = ['text', 'link', 'pdf', 'image', 'video'].includes(material.content_type) ? material.content_type : 'other';
            return `<article class="materials-card materials-card--${contentKind}"><div class="materials-card-icon">${icon(material.content_type === 'link' ? 'external-link' : material.content_type === 'text' ? 'book-open' : 'file-text')}</div><div class="materials-card-copy"><div class="materials-card-meta"><span>${escapeHtml(material.subject?.name || 'Mata pelajaran belum tersedia')}</span><span>${escapeHtml(typeLabel(material.content_type))}</span></div><h2><a class="materials-detail-card-link" href="${escapeHtml(detailUrl)}">${escapeHtml(material.title)}</a></h2>${material.description ? `<p>${escapeHtml(material.description)}</p>` : ''}${publishedDate ? `<time datetime="${escapeHtml(material.published_at)}">Diterbitkan ${escapeHtml(publishedDate)}</time>` : ''}</div></article>`;
        }).join('');
        state.innerHTML = `${cards}${currentPage < lastPage ? '<div class="materials-more-wrap"><button type="button" data-more>Muat materi berikutnya</button></div>' : ''}`;
    };
    const loadPage = async (page = 1, append = false) => {
        if (page === 1) state.innerHTML = '<div class="materials-message"><span class="my-class-spinner" aria-hidden="true"></span><p>Memuat materi pembelajaran…</p></div>';
        try {
            const body = await getJson(endpoint('{{ url('/api/student/materials') }}', { per_page: 15, subject_id: subjectSelect.value, page }));
            const pagination = body.data || {};
            const rows = Array.isArray(pagination.data) ? pagination.data : [];
            currentPage = Number(pagination.current_page || page);
            lastPage = Number(pagination.last_page || currentPage);
            loaded = append ? [...loaded, ...rows] : rows;
            renderCards();
        } catch (error) {
            if (error.message.startsWith('Sesi Anda') || error.message.startsWith('Akun ini')) {
                loaded = [];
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
