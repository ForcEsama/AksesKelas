<x-student.layout title="Materi Pembelajaran" active-page="materials" :accessibility-preferences="$studentAccessibilityPreferences">
    <x-student.page-header
        number="03"
        kicker="Ruang belajar"
        title="Materi Pembelajaran"
        description="Materi yang diterbitkan untuk kelas aktif Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-12 sm:px-7 sm:py-16 lg:px-10">
        <div class="mb-8 flex flex-col gap-5 border-b border-ak-line pb-8 sm:flex-row sm:items-end sm:justify-between" aria-label="Filter materi">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">03.1 / Kelas aktif</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="materials-class-name">Materi untuk kelas Anda</h2>
                <p class="mt-1.5 text-sm text-ak-muted" id="materials-class-meta">Daftar materi yang tersedia akan ditampilkan di sini.</p>
            </div>
            <label class="grid w-full gap-1.5 text-sm font-semibold text-ak-navy sm:max-w-xs" for="materials-subject">Mata pelajaran
                <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 text-sm font-normal text-ak-ink disabled:bg-ak-paper disabled:text-ak-muted" id="materials-subject" disabled>
                    <option value="">Semua mata pelajaran</option>
                </select>
            </label>
        </div>

        <div id="materials-state" class="min-w-0" role="status" aria-live="polite" aria-busy="true">
            <div class="border-b border-ak-line py-10 text-sm text-ak-muted">Memuat materi pembelajaran…</div>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const state = document.getElementById('materials-state');
            const subjectSelect = document.getElementById('materials-subject');
            const className = document.getElementById('materials-class-name');
            const classMeta = document.getElementById('materials-class-meta');
            const icon = (name, classes = 'size-5 shrink-0') => `<svg class="${classes}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-${name}"></use></svg>`;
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
                    state.innerHTML = `<section class="materials-empty grid items-center gap-10 border-b border-ak-line py-12 sm:grid-cols-[minmax(0,1fr)_minmax(11rem,0.5fr)]"><div><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">Materi / Kosong</p><h2 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy">Belum ada materi</h2><p class="mt-3 max-w-xl text-base leading-7 text-ak-muted">${classAvailable ? 'Belum ada materi yang diterbitkan untuk mata pelajaran kelas Anda.' : 'Anda belum memiliki kelas aktif. Materi akan tersedia setelah kelas ditetapkan.'}</p></div><img class="mx-auto h-auto w-full max-w-60 object-contain" src="{{ asset('images/illustrations/digital-learning.png') }}" alt="" aria-hidden="true" width="395" height="300" loading="lazy"></section>`;
                    return;
                }
                const rows = loaded.map((material, index) => {
                    const publishedAt = material.published_at ? new Date(material.published_at) : null;
                    const publishedDate = publishedAt && !Number.isNaN(publishedAt.getTime())
                        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(publishedAt)
                        : null;
                    const detailUrl = `{{ url('/materi') }}/${encodeURIComponent(material.id)}`;
                    const contentKind = ['text', 'link', 'pdf', 'image', 'video'].includes(material.content_type) ? material.content_type : 'other';
                    const number = String(index + 1).padStart(2, '0');
                    return `<li class="materials-card materials-card--${contentKind} grid gap-4 py-7 transition-colors sm:grid-cols-[3.5rem_minmax(0,1fr)_auto] sm:items-start sm:gap-6"><span class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-ak-brand sm:pt-1">${number}</span><div class="min-w-0"><div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold uppercase tracking-[0.06em] text-ak-teal-dark"><span>${escapeHtml(material.subject?.name || 'Mata pelajaran belum tersedia')}</span><span aria-hidden="true">·</span><span class="text-ak-muted">${escapeHtml(typeLabel(material.content_type))}</span>${publishedDate ? `<span aria-hidden="true">·</span><time class="font-medium normal-case tracking-normal text-ak-muted" datetime="${escapeHtml(material.published_at)}">${escapeHtml(publishedDate)}</time>` : ''}</div><h2 class="mt-2 text-xl font-semibold leading-snug tracking-tight text-ak-navy sm:text-2xl"><a class="materials-detail-card-link rounded-sm transition-colors hover:text-ak-brand focus-visible:underline" href="${escapeHtml(detailUrl)}">${escapeHtml(material.title)}</a></h2>${material.description ? `<p class="mt-2 max-w-2xl text-sm leading-6 text-ak-muted">${escapeHtml(material.description)}</p>` : ''}</div><div class="sm:pt-1"><a class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(detailUrl)}">Buka materi ${icon('arrow-right', 'size-4 shrink-0')}</a></div></li>`;
                }).join('');
                state.innerHTML = `<ol class="divide-y divide-ak-line border-b border-ak-line">${rows}</ol>${currentPage < lastPage ? '<div class="mt-8 flex justify-center"><button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-5 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-more>Muat materi berikutnya</button></div>' : ''}`;
            };
            const loadPage = async (page = 1, append = false) => {
                if (page === 1) {
                    state.setAttribute('aria-busy', 'true');
                    state.innerHTML = '<div class="border-b border-ak-line py-10 text-sm text-ak-muted"><span class="mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand motion-reduce:animate-none" aria-hidden="true"></span>Memuat materi pembelajaran…</div>';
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
                    state.setAttribute('aria-busy', 'false');
                    if (error.message.startsWith('Sesi Anda') || error.message.startsWith('Akun ini')) {
                        loaded = [];
                        state.innerHTML = `<section class="materials-error border-y border-red-200 py-10" role="alert"><span class="grid size-11 place-items-center rounded-lg bg-red-50 text-red-800">${icon('circle-alert')}</span><h2 class="mt-4 text-2xl font-semibold text-ak-navy">Akses materi terhenti</h2><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(error.message)}</p>${error.message.startsWith('Sesi Anda') ? '<a class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" href="{{ route('login') }}">Masuk kembali</a>' : ''}</section>`;
                        return;
                    }
                    if (page > 1 && loaded.length) {
                        state.insertAdjacentHTML('beforeend', `<p class="mt-5 border-y border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900" role="alert">${escapeHtml(error.message)} <button class="ml-2 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" type="button" data-retry-more>Coba lagi</button></p>`);
                    } else {
                        state.innerHTML = `<section class="materials-error border-y border-red-200 py-10" role="alert"><span class="grid size-11 place-items-center rounded-lg bg-red-50 text-red-800">${icon('circle-alert')}</span><h2 class="mt-4 text-2xl font-semibold text-ak-navy">Materi belum dapat dimuat</h2><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(error.message)}</p><div class="mt-5 flex flex-wrap gap-3"><button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" type="button" data-retry>Coba lagi</button>${error.message.startsWith('Sesi Anda') ? '<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="{{ route('login') }}">Masuk kembali</a>' : ''}</div></section>`;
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
                    state.setAttribute('aria-busy', 'false');
                    state.innerHTML = `<section class="materials-error border-y border-red-200 py-10" role="alert"><span class="grid size-11 place-items-center rounded-lg bg-red-50 text-red-800">${icon('circle-alert')}</span><h2 class="mt-4 text-2xl font-semibold text-ak-navy">Materi belum dapat dimuat</h2><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(error.message)}</p><div class="mt-5 flex flex-wrap gap-3"><button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" type="button" data-retry>Coba lagi</button>${error.message.startsWith('Sesi Anda') ? '<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="{{ route('login') }}">Masuk kembali</a>' : ''}</div></section>`;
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
    </x-slot:bodyEnd>
</x-student.layout>
