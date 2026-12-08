<x-teacher.layout
    title="Materi Kelas"
    :teacher-name="$teacher->name"
    :back-href="route('teacher.classes')"
    back-label="Kelas yang diampu"
>
    <x-teacher.page-header
        eyebrow="04 / Materi Pembelajaran"
        title="Daftar Materi"
        :subtitle="'Materi yang tersedia untuk kelas yang diampu.' . ($subject ? ' Filter mata pelajaran: ' . ($subject->code ? $subject->code . ' — ' : '') . $subject->name . '.' : '')"
    >
        <x-slot:actions>
            <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" href="{{ route('teacher.materials.create', ['classId' => $classId]) }}">
                <x-icon name="file-text" class="size-4" />
                <span>Buat Materi</span>
            </a>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.classes') }}">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke kelas</span>
            </a>
        </x-slot:actions>
    </x-teacher.page-header>

    <div class="mx-auto w-full max-w-6xl space-y-10 px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <section class="border-l-2 border-ak-brand pl-5" aria-labelledby="teacher-class-heading">
            <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark" id="teacher-class-heading">01 / Kelas yang dipilih</h2>
            <div id="teacher-class-state" class="mt-2 text-sm text-ak-muted" role="status" aria-live="polite" aria-busy="true">Memuat informasi kelas…</div>
        </section>

        <section class="space-y-5" aria-labelledby="materials-heading">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-ak-line pb-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">02 / Daftar materi</p>
                    <h2 class="mt-1.5 text-2xl font-semibold tracking-tight text-ak-navy" id="materials-heading">Materi pembelajaran</h2>
                    <p class="mt-1 text-sm text-ak-muted">Daftar mengikuti penugasan aktif dan tahun ajaran berjalan.</p>
                </div>
                <label class="grid gap-1.5 text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted" for="material-status">
                    <span>Filter status</span>
                    <select id="material-status" class="min-h-11 min-w-44 rounded-lg border border-ak-line bg-ak-surface px-3 text-sm font-normal normal-case tracking-normal text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" disabled>
                        <option value="">Semua status</option><option value="draft">Draft</option><option value="published">Published</option><option value="archived">Archived</option>
                    </select>
                </label>
            </div>
            <p id="teacher-material-created" class="hidden border-l-2 border-ak-brand bg-ak-paper px-5 py-3.5 text-sm font-medium text-ak-navy" role="status" aria-live="polite"></p>
            <div id="teacher-materials-state" class="min-w-0" role="status" aria-live="polite" aria-busy="true">Memuat materi…</div>
            <nav id="teacher-materials-pagination" class="hidden items-center justify-between gap-3 border-t border-ak-line pt-5" aria-label="Halaman daftar materi"></nav>
        </section>

        <dialog id="material-status-dialog" class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-xl border border-ak-line bg-ak-surface p-0 text-ak-navy shadow-xl backdrop:bg-ak-navy/40" aria-labelledby="material-status-title" aria-describedby="material-status-description">
            <div class="space-y-4 p-6">
                <div>
                    <h2 class="text-lg font-semibold text-ak-navy" id="material-status-title"></h2>
                    <p class="mt-2 text-sm leading-6 text-ak-muted" id="material-status-description"></p>
                </div>
                <div class="rounded-lg border border-ak-line bg-ak-paper p-4 text-sm leading-6" id="material-status-context" role="status" aria-live="polite"></div>
                <p class="hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm leading-6 text-red-900" id="material-status-error" role="alert"></p>
                <a class="hidden text-sm font-semibold text-ak-brand underline focus-visible:outline-2 focus-visible:outline-offset-2" id="material-edit-link">Lengkapi materi di halaman Edit</a>
                <div class="flex flex-col-reverse gap-3 border-t border-ak-line pt-4 sm:flex-row sm:justify-end">
                    <button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="material-status-cancel" type="button">Batal</button>
                    <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy disabled:cursor-wait disabled:opacity-60" id="material-status-confirm" type="button"></button>
                </div>
            </div>
        </dialog>
    </div>

    <x-slot:bodyEnd>
<script>
(() => {
    const classId = @json((string) $classId);
    const classSubjectId = @json($classSubjectId === null ? null : (string) $classSubjectId);
    const classesEndpoint = @json(url('/api/teacher/classes'));
    const materialsEndpoint = @json(url('/api/teacher/materials'));
    const editMaterialBase = @json(url("/guru/kelas/{$classId}/materi"));
    const editableMaterialIds = new Set(@json($editableMaterialIds));
    const classesUrl = @json(route('teacher.classes'));
    const loginUrl = @json(route('login'));
    const classState = document.getElementById('teacher-class-state');
    const materialsState = document.getElementById('teacher-materials-state');
    const pagination = document.getElementById('teacher-materials-pagination');
    const statusFilter = document.getElementById('material-status');
    const createdNotice = document.getElementById('teacher-material-created');
    const statusDialog = document.getElementById('material-status-dialog');
    const statusDialogTitle = document.getElementById('material-status-title');
    const statusDialogDescription = document.getElementById('material-status-description');
    const statusDialogContext = document.getElementById('material-status-context');
    const statusDialogError = document.getElementById('material-status-error');
    const statusEditLink = document.getElementById('material-edit-link');
    const statusConfirm = document.getElementById('material-status-confirm');
    const statusCancel = document.getElementById('material-status-cancel');
    let currentPage = 1;
    let selectedClass = null;
    const createdDraftKey = `akseskelas:teacher-material-created:${classId}`;
    const updatedMaterialKey = `akseskelas:teacher-material-updated:${classId}`;
    let createdDraftId = null;
    let updatedMaterialId = null;
    let pendingStatusChange = null;
    let changingStatus = false;

    const requestedStatus = new URLSearchParams(window.location.search).get('status');
    if (['draft', 'published', 'archived'].includes(requestedStatus)) statusFilter.value = requestedStatus;
    try {
        createdDraftId = sessionStorage.getItem(createdDraftKey);
        if (createdDraftId) statusFilter.value = 'draft';
        updatedMaterialId = sessionStorage.getItem(updatedMaterialKey);
    } catch (_) {}

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
    const typeLabels = { pdf: 'PDF', image: 'Gambar', video: 'Video', link: 'Tautan', text: 'Teks' };
    const statusLabels = { draft: 'Draft', published: 'Published', archived: 'Archived' };
    const statusEndpoints = { publish: 'publish', archive: 'archive' };

    const showSessionExpired = (target) => {
        target.setAttribute('role', 'alert');
        target.setAttribute('aria-busy', 'false');
        target.innerHTML = `<div class="rounded-lg border border-ak-line bg-ak-paper p-5"><h3 class="font-semibold text-ak-navy">Sesi telah berakhir</h3><p class="mt-2 text-sm text-ak-muted">Masuk kembali untuk melihat kelas dan materi.</p><a class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" href="${escapeHtml(loginUrl)}">Masuk kembali</a></div>`;
    };

    const requestJson = async (url) => {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        let body;
        try { body = await response.json(); } catch (_) { body = {}; }
        if (response.status === 401) return { expired: true };
        if (!response.ok) throw new Error(response.status === 403 ? 'Akun ini tidak memiliki akses Guru atau tidak memiliki penugasan aktif.' : (response.status >= 500 ? 'Server sedang mengalami kendala. Coba lagi beberapa saat.' : (body.message || 'Permintaan tidak dapat diproses.')));
        return { body };
    };

    const renderClass = (classroom) => {
        const details = [classroom.school?.name, classroom.academic_year].filter(Boolean).map(escapeHtml);
        classState.setAttribute('aria-busy', 'false');
        classState.innerHTML = `<p class="text-xl font-semibold text-ak-navy">${escapeHtml(classroom.name || 'Nama kelas belum tersedia')}</p>${details.length ? `<p class="mt-1 text-sm text-ak-muted">${details.join(' · ')}</p>` : ''}`;
    };

    const renderMaterials = (page) => {
        const items = Array.isArray(page?.data) ? page.data : [];
        materialsState.setAttribute('role', 'status');
        materialsState.setAttribute('aria-busy', 'false');
        const confirmations = [];
        if (createdDraftId) {
            const appearsInList = items.some((item) => String(item.id) === createdDraftId);
            confirmations.push(appearsInList
                ? 'Draft berhasil disimpan dan sudah muncul di daftar.'
                : 'Draft berhasil disimpan oleh server. Daftar belum menampilkan draft tersebut; coba muat ulang.');
            createdNotice.classList.remove('hidden');
            try { sessionStorage.removeItem(createdDraftKey); } catch (_) {}
            createdDraftId = null;
        }
        if (updatedMaterialId) {
            const appearsInList = items.some((item) => String(item.id) === updatedMaterialId);
            confirmations.push(appearsInList
                ? 'Perubahan berhasil disimpan dan data terbaru sudah muncul di daftar.'
                : 'Perubahan berhasil disimpan oleh server. Daftar belum menampilkan materi tersebut; coba muat ulang.');
            createdNotice.classList.remove('hidden');
            try { sessionStorage.removeItem(updatedMaterialKey); } catch (_) {}
            updatedMaterialId = null;
        }
        if (confirmations.length) createdNotice.textContent = confirmations.join(' ');
        if (!items.length) {
            const filtered = Boolean(statusFilter.value);
            materialsState.innerHTML = `<div class="rounded-lg bg-ak-paper p-6 sm:p-8"><h3 class="font-semibold text-ak-navy">${filtered ? 'Tidak ada materi dengan status ini' : 'Belum ada materi untuk kelas ini'}</h3><p class="mt-2 text-sm leading-6 text-ak-muted">${filtered ? 'Coba pilih status lain untuk melihat materi yang sesuai.' : 'Materi akan tampil di sini setelah tersedia untuk kelas ini.'}</p></div>`;
            pagination.classList.add('hidden');
            return;
        }

        materialsState.innerHTML = `<ul class="divide-y divide-ak-line">${items.map((material) => {
            const subject = material.subject?.name || material.subject?.code || 'Mata pelajaran belum tersedia';
            const date = material.published_at ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(material.published_at)) : 'Belum dipublikasikan';
            const label = statusLabels[material.status] || 'Status belum tersedia';
            const tone = material.status === 'published' ? 'bg-ak-teal-soft text-ak-teal-dark' : 'bg-ak-paper text-ak-navy';
            const canEdit = editableMaterialIds.has(String(material.id));
            const safeId = Number(material.id);
            const safeActionId = canEdit && Number.isSafeInteger(safeId) && safeId > 0 ? String(safeId) : '';
            const escapedStatus = escapeHtml(material.status);
            const actionContext = `data-material-title="${escapeHtml(material.title || 'Judul belum tersedia')}" data-material-subject="${escapeHtml(subject)}"`;
            const editAction = safeActionId
                ? `<a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(`${editMaterialBase}/${safeId}/edit`)}" aria-label="Edit ${escapeHtml(material.title || 'materi')}">Edit</a>`
                : '';
            const actions = [];
            if (safeActionId && material.status === 'draft') {
                actions.push(`<button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-3 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" type="button" data-status-action="publish" data-material-id="${safeActionId}" data-material-status="${escapedStatus}" ${actionContext}>Publikasikan</button>`);
            }
            if (safeActionId && ['draft', 'published'].includes(material.status)) {
                actions.push(`<button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-red-300 px-3 text-sm font-semibold text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700" type="button" data-status-action="archive" data-material-id="${safeActionId}" data-material-status="${escapedStatus}" ${actionContext}>Arsipkan</button>`);
            }
            return `<li class="flex min-w-0 flex-col gap-3 py-5 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><h3 class="break-words font-semibold text-ak-navy">${escapeHtml(material.title || 'Judul belum tersedia')}</h3><p class="mt-1 break-words text-sm text-ak-muted">${escapeHtml(subject)} · ${escapeHtml(typeLabels[material.content_type] || 'Format belum tersedia')}</p><p class="mt-1 text-sm text-ak-muted">${escapeHtml(date)}</p></div><div class="flex flex-wrap items-center gap-2 sm:justify-end"><span class="inline-flex min-h-8 w-fit items-center rounded-md px-2.5 text-xs font-semibold ${tone}">${escapeHtml(label)}</span>${editAction}${actions.join('')}</div></li>`;
        }).join('')}</ul>`;

        const pageNumber = Number(page.current_page || 1);
        const lastPage = Number(page.last_page || 1);
        const total = Number(page.total || items.length);
        pagination.classList.remove('hidden');
        pagination.classList.add('flex');
        pagination.innerHTML = `<p class="text-sm text-ak-muted">Halaman ${pageNumber} dari ${lastPage} · ${total} materi</p><div class="flex gap-2"><button class="min-h-11 rounded-lg border border-ak-line px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-ak-brand disabled:cursor-not-allowed disabled:opacity-50" type="button" data-page="${pageNumber - 1}" ${pageNumber <= 1 ? 'disabled' : ''}>Sebelumnya</button><button class="min-h-11 rounded-lg border border-ak-line px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-ak-brand disabled:cursor-not-allowed disabled:opacity-50" type="button" data-page="${pageNumber + 1}" ${pageNumber >= lastPage ? 'disabled' : ''}>Berikutnya</button></div>`;
    };

    const showError = (target, title, message, retry) => {
        target.setAttribute('role', 'alert');
        target.setAttribute('aria-busy', 'false');
        target.innerHTML = `<div class="rounded-lg border border-ak-line bg-white p-5"><h3 class="font-semibold text-ak-navy">${escapeHtml(title)}</h3><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(message)}</p><button class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" type="button" data-retry="${retry}">Coba lagi</button></div>`;
    };

    const completenessFor = (material) => {
        if (material.content_type === 'text') return Boolean(String(material.body ?? '').trim());
        if (material.content_type === 'link') {
            try {
                const url = new URL(String(material.external_url ?? ''));
                return ['http:', 'https:'].includes(url.protocol);
            } catch (_) { return false; }
        }
        return ['pdf', 'image', 'video'].includes(material.content_type)
            && Array.isArray(material.attachments)
            && material.attachments.length > 0;
    };

    const statusErrorMessage = (response, result) => {
        if (response.status === 401) return 'Sesi telah berakhir. Masuk kembali sebelum mengubah status materi.';
        if (response.status === 403 || response.status === 404) return 'Materi tidak tersedia dalam kewenangan akun ini.';
        if (response.status === 409) return result.message || 'Status materi sudah berubah. Muat ulang daftar sebelum mencoba lagi.';
        if (response.status === 422) return result.message || 'Materi belum memenuhi persyaratan publikasi. Periksa isi atau lampirannya.';
        if (response.status >= 500) return 'Server sedang mengalami kendala. Status perubahan belum dapat dipastikan; muat ulang daftar sebelum mencoba lagi.';
        return result.message || 'Perubahan status belum dapat diproses.';
    };

    const openStatusDialog = async (action, item, trigger) => {
        if (changingStatus || !selectedClass || !statusEndpoints[action]) return;
        const id = Number(item.id);
        if (!Number.isSafeInteger(id) || id < 1 || !editableMaterialIds.has(String(id))) return;

        pendingStatusChange = { action, item, id, trigger };
        statusDialogError.classList.add('hidden');
        statusEditLink.classList.add('hidden');
        statusConfirm.disabled = true;
        statusConfirm.textContent = action === 'publish' ? 'Memeriksa materi…' : 'Memproses…';
        statusDialogTitle.textContent = action === 'publish' ? 'Publikasikan materi?' : 'Arsipkan materi?';
        statusDialogDescription.textContent = action === 'publish'
            ? 'Materi akan tersedia bagi siswa yang memiliki akses ke kelas dan mata pelajaran ini.'
            : item.status === 'published'
                ? 'Materi terbit tidak lagi tersedia bagi siswa. Data dan lampiran tetap mengikuti kebijakan retensi sistem; materi tidak dihapus permanen.'
                : 'Draft dipindahkan ke status arsip dan tidak dipublikasikan. Data dan lampiran tetap mengikuti kebijakan retensi sistem; materi tidak dihapus permanen.';
        statusDialogContext.textContent = `Materi: ${item.title || 'Judul belum tersedia'} · Kelas: ${selectedClass.name || 'Belum tersedia'} · Mata pelajaran: ${item.subject?.name || item.subject?.code || 'Belum tersedia'}.`;
        statusConfirm.textContent = action === 'publish' ? 'Publikasikan' : 'Arsipkan';
        statusDialog.showModal();

        if (action === 'archive') {
            statusConfirm.disabled = false;
            return;
        }

        try {
            const detail = await requestJson(`${materialsEndpoint}/${encodeURIComponent(id)}`);
            if (!statusDialog.open || pendingStatusChange?.id !== id) return;
            if (detail.expired) {
                statusDialogError.textContent = 'Sesi telah berakhir. Masuk kembali untuk melanjutkan.';
                const login = document.createElement('a');
                login.href = loginUrl;
                login.className = 'ml-2 font-semibold underline';
                login.textContent = 'Masuk kembali';
                statusDialogError.append(login);
                statusDialogError.classList.remove('hidden');
                statusConfirm.disabled = true;
                return;
            }
            const material = detail.body.data;
            if (Number(material?.id) !== id || material.status !== 'draft') {
                statusDialogError.textContent = 'Status materi berubah atau materi tidak lagi dapat dipublikasikan. Muat ulang daftar.';
                statusDialogError.classList.remove('hidden');
                statusConfirm.disabled = true;
                return;
            }
            pendingStatusChange.item = material;
            statusDialogContext.textContent = `Materi: ${material.title || 'Judul belum tersedia'} · Kelas: ${selectedClass.name || 'Belum tersedia'} · Mata pelajaran: ${material.subject?.name || material.subject?.code || 'Belum tersedia'}.`;
            if (!completenessFor(material)) {
                statusDialogContext.textContent += ' Kelengkapan belum terpenuhi untuk format materi ini.';
                statusDialogError.textContent = 'Simpan isi teks atau tautan HTTP/HTTPS, atau tambahkan lampiran aktif melalui halaman Edit sebelum publikasi. Server tetap memeriksa ulang kelengkapan saat permintaan dikirim.';
                statusDialogError.classList.remove('hidden');
                statusEditLink.href = `${editMaterialBase}/${id}/edit`;
                statusEditLink.classList.remove('hidden');
                statusConfirm.disabled = true;
                return;
            }
            statusConfirm.disabled = false;
        } catch (error) {
            statusDialogError.textContent = error.message || 'Kelengkapan materi belum dapat diperiksa. Coba lagi setelah koneksi pulih.';
            statusDialogError.classList.remove('hidden');
            statusConfirm.disabled = true;
        }
    };

    const submitStatusChange = async () => {
        if (!pendingStatusChange || changingStatus || statusConfirm.disabled) return;
        changingStatus = true;
        const { action, item, id } = pendingStatusChange;
        statusConfirm.disabled = true;
        statusCancel.disabled = true;
        statusConfirm.textContent = action === 'publish' ? 'Mempublikasikan…' : 'Mengarsipkan…';
        statusDialogError.classList.add('hidden');
        let allowRetry = true;

        try {
            const response = await fetch(`${materialsEndpoint}/${encodeURIComponent(id)}/${statusEndpoints[action]}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (!response.ok) {
                allowRetry = false;
                statusDialogError.textContent = statusErrorMessage(response, result);
                statusDialogError.classList.remove('hidden');
                if (response.status === 422) {
                    statusEditLink.href = `${editMaterialBase}/${id}/edit`;
                    statusEditLink.classList.remove('hidden');
                } else if (response.status === 401) {
                    const login = document.createElement('a');
                    login.href = loginUrl;
                    login.className = 'ml-2 font-semibold underline';
                    login.textContent = 'Masuk kembali';
                    statusDialogError.append(login);
                }
                return;
            }

            const expectedStatus = action === 'publish' ? 'published' : 'archived';
            if (Number(result.data?.id) !== id || result.data?.status !== expectedStatus) {
                allowRetry = false;
                statusDialogError.textContent = 'Server belum mengonfirmasi status terbaru. Muat ulang daftar sebelum mencoba lagi.';
                statusDialogError.classList.remove('hidden');
                return;
            }

            statusDialog.close();
            pendingStatusChange = null;
            statusFilter.value = expectedStatus;
            currentPage = 1;
            statusFilter.focus();
            createdNotice.textContent = `Materi “${result.data.title || item.title || 'Judul belum tersedia'}” berhasil ${action === 'publish' ? 'dipublikasikan' : 'diarsipkan'} oleh server.`;
            createdNotice.classList.remove('hidden');
            await loadMaterials();
        } catch (_) {
            allowRetry = false;
            statusDialogError.textContent = 'Koneksi terganggu. Status perubahan belum dapat dipastikan; muat ulang daftar sebelum mencoba lagi.';
            statusDialogError.classList.remove('hidden');
            statusConfirm.disabled = true;
        } finally {
            changingStatus = false;
            statusCancel.disabled = false;
            if (pendingStatusChange) {
                statusConfirm.disabled = !allowRetry;
                statusConfirm.textContent = pendingStatusChange.action === 'publish' ? 'Publikasikan' : 'Arsipkan';
            }
        }
    };

    const loadMaterials = async () => {
        materialsState.setAttribute('role', 'status');
        materialsState.setAttribute('aria-busy', 'true');
        materialsState.innerHTML = '<p class="text-sm text-ak-muted"><span class="mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand align-[-3px] motion-reduce:animate-none" aria-hidden="true"></span>Memuat materi…</p>';
        pagination.classList.add('hidden');
        try {
            const params = new URLSearchParams({ class_id: classId, per_page: '10', page: String(currentPage) });
            if (classSubjectId) params.set('class_subject_id', classSubjectId);
            if (statusFilter.value) params.set('status', statusFilter.value);
            const result = await requestJson(`${materialsEndpoint}?${params.toString()}`);
            if (result.expired) { showSessionExpired(materialsState); return; }
            renderMaterials(result.body.data);
        } catch (error) {
            showError(materialsState, 'Materi belum dapat dimuat', error.message || 'Koneksi terganggu. Periksa jaringan lalu coba lagi.', 'materials');
        }
    };

    const loadClass = async () => {
        classState.setAttribute('aria-busy', 'true');
        classState.textContent = 'Memuat informasi kelas…';
        try {
            const result = await requestJson(classesEndpoint);
            if (result.expired) { showSessionExpired(classState); return; }
            selectedClass = (Array.isArray(result.body.data) ? result.body.data : []).find((classroom) => String(classroom.id) === classId) || null;
            if (!selectedClass) {
                classState.setAttribute('role', 'alert');
                classState.setAttribute('aria-busy', 'false');
                classState.innerHTML = `<p class="font-medium text-ak-navy">Kelas tidak tersedia atau tidak ditugaskan kepada akun ini.</p><a class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-ak-brand hover:underline" href="${escapeHtml(classesUrl)}">Kembali ke kelas yang diampu</a>`;
                materialsState.setAttribute('aria-busy', 'false');
                materialsState.textContent = 'Materi tidak dapat ditampilkan karena kelas tidak tersedia.';
                return;
            }
            renderClass(selectedClass);
            statusFilter.disabled = false;
            await loadMaterials();
        } catch (error) {
            showError(classState, 'Informasi kelas belum dapat dimuat', error.message || 'Koneksi terganggu. Periksa jaringan lalu coba lagi.', 'class');
        }
    };

    statusFilter.addEventListener('change', () => { currentPage = 1; loadMaterials(); });
    pagination.addEventListener('click', (event) => {
        const button = event.target.closest('[data-page]');
        if (!button || button.disabled) return;
        currentPage = Number(button.dataset.page);
        loadMaterials();
    });
    materialsState.addEventListener('click', (event) => {
        const button = event.target.closest('[data-status-action][data-material-id]');
        if (!button) return;
        openStatusDialog(button.dataset.statusAction, { id: button.dataset.materialId, status: button.dataset.materialStatus, title: button.dataset.materialTitle, subject: { name: button.dataset.materialSubject } }, button);
    });
    statusCancel.addEventListener('click', () => statusDialog.close());
    statusDialog.addEventListener('close', () => {
        if (!changingStatus) pendingStatusChange?.trigger?.focus();
        if (!changingStatus) pendingStatusChange = null;
    });
    statusConfirm.addEventListener('click', submitStatusChange);
    const handleRetryClick = (event) => {
        const button = event.target.closest('[data-retry]');
        if (!button) return;
        if (button.dataset.retry === 'class') loadClass();
        else if (selectedClass) loadMaterials();
    };
    document.addEventListener('click', handleRetryClick);
    window.akOnCleanup?.(() => document.removeEventListener('click', handleRetryClick));

    loadClass();
})();
</script>
    </x-slot:bodyEnd>
</x-teacher.layout>
