<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Edit Materi | AksesKelas</title>
    @vite(['resources/css/app.css'])
</head>
<body>
@include('components.lucide-sprite')
<div class="teacher-app-shell min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]" data-sidebar-collapsed="false">
    @include('teacher.partials.sidebar')
    <main class="min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#teacher-content">Lewati ke konten utama</a>
        <header class="flex min-h-16 items-center justify-between gap-4 border-b border-ak-line bg-ak-surface px-4 sm:px-7 lg:px-10">
            <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft lg:hidden" type="button" data-sidebar-open aria-controls="teacher-sidebar" aria-expanded="false" aria-label="Buka navigasi Guru"><x-icon name="menu" class="size-5" /><span class="hidden sm:inline">Menu</span></button>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:bg-ak-brand-soft" href="{{ route('teacher.materials', ['classId' => $classId]) }}"><x-icon name="arrow-left" class="size-5" /><span class="hidden sm:inline">Daftar materi</span><span class="sm:hidden">Kembali</span></a>
            <div class="ml-auto text-right"><span class="block text-xs text-ak-muted">Guru</span><strong class="text-sm text-ak-navy">{{ $teacher->name }}</strong></div>
        </header>
        <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-7 sm:py-8 lg:px-10 lg:py-10" id="teacher-content" tabindex="-1">
            <div>
                <p class="text-sm text-ak-muted"><a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.dashboard') }}">Ruang Guru</a> / <a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.classes') }}">Kelas</a> / <a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.materials', ['classId' => $classId]) }}">Materi</a> / Edit</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Edit Materi</h1>
                <p class="mt-2 text-sm text-ak-muted">Perubahan disimpan ke materi ini tanpa mengubah kelas atau kepemilikannya.</p>
            </div>

            <section class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" aria-labelledby="material-identity-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ak-muted">Materi</p>
                        <h2 class="mt-1 break-words text-lg font-semibold text-ak-navy" id="material-identity-title">{{ $material->title }}</h2>
                        <p class="mt-1 break-words text-sm text-ak-muted">{{ $classroom->name }} · {{ $subject?->name ?? $subject?->code ?? 'Mata pelajaran belum tersedia' }}</p>
                        <p class="mt-1 break-words text-sm text-ak-muted">{{ $classroom->school?->name ?? 'Sekolah belum tersedia' }} · {{ $classroom->academic_year }}</p>
                    </div>
                    <span id="material-status" class="inline-flex min-h-8 items-center rounded-md bg-ak-paper px-2.5 text-xs font-semibold text-ak-navy" aria-live="polite">Memuat status…</span>
                </div>
                <div id="material-lifecycle-actions" class="mt-4 hidden flex flex-wrap gap-3 border-t border-ak-line pt-4" aria-label="Tindakan status materi">
                    <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" id="publish-material-button" type="button">Publikasikan</button>
                    <button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-red-300 px-4 text-sm font-semibold text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700" id="archive-material-button" type="button">Arsipkan</button>
                </div>
            </section>

            <div id="material-load-state" class="rounded-xl border border-ak-line bg-ak-surface p-5 text-sm text-ak-muted" role="status" aria-live="polite" aria-busy="true">
                <span class="mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand align-[-3px] motion-reduce:animate-none" aria-hidden="true"></span>Memuat data materi…
            </div>

            <form id="teacher-edit-material-form" class="hidden space-y-6 rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-7" novalidate aria-busy="true">
                <div id="form-message" class="hidden rounded-lg border border-ak-line bg-ak-paper p-4 text-sm text-ak-navy" role="status" aria-live="polite"></div>
                <p id="edit-restriction" class="hidden rounded-lg border border-ak-line bg-ak-paper p-4 text-sm leading-6 text-ak-navy"></p>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="title">Judul materi <span aria-hidden="true">*</span></label>
                    <input class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="title" name="title" type="text" maxlength="180" required aria-required="true" aria-describedby="error-title" autocomplete="off">
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-title" data-field-error="title"></p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="description">Deskripsi <span class="font-normal text-ak-muted">(opsional)</span></label>
                    <textarea class="min-h-24 w-full rounded-lg border border-ak-line bg-white px-3 py-2 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="description" name="description" maxlength="10000" aria-describedby="error-description"></textarea>
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-description" data-field-error="description"></p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="content_type">Format materi <span aria-hidden="true">*</span></label>
                    <select class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:cursor-not-allowed disabled:bg-ak-paper" id="content_type" name="content_type" required aria-required="true" aria-describedby="content-type-help error-content_type">
                        @foreach (\App\Models\LearningMaterial::CONTENT_TYPES as $type)
                            <option value="{{ $type }}">{{ ['text' => 'Teks', 'link' => 'Tautan', 'pdf' => 'PDF', 'image' => 'Gambar', 'video' => 'Video'][$type] ?? $type }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-sm text-ak-muted" id="content-type-help">Format hanya dapat diubah untuk draft yang belum memiliki lampiran.</p>
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-content_type" data-field-error="content_type"></p>
                </div>

                <div data-format-fields="text">
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="body">Isi materi <span aria-hidden="true">*</span></label>
                    <textarea class="min-h-40 w-full rounded-lg border border-ak-line bg-white px-3 py-2 text-sm leading-6 text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="body" name="body" maxlength="200000" aria-required="true" aria-describedby="error-body"></textarea>
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-body" data-field-error="body"></p>
                </div>

                <div class="hidden" data-format-fields="link">
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="external_url">URL materi <span aria-hidden="true">*</span></label>
                    <input class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="external_url" name="external_url" type="url" inputmode="url" maxlength="2048" aria-required="true" aria-describedby="error-external_url">
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-external_url" data-field-error="external_url"></p>
                    <p class="mt-1 text-sm text-ak-muted">Gunakan alamat HTTP atau HTTPS.</p>
                </div>

                <section class="hidden rounded-lg border border-ak-line bg-ak-paper p-4" id="attachments-panel" aria-labelledby="attachments-title">
                    <h3 class="font-semibold text-ak-navy" id="attachments-title">Lampiran yang sudah ada</h3>
                    <p class="mt-1 text-sm leading-6 text-ak-muted" id="attachments-help">Lampiran privat hanya dapat dikelola oleh Guru pemilik materi.</p>
                    <ul class="mt-3 space-y-2 text-sm text-ak-navy" id="attachments-list"></ul>
                    <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end" id="attachment-upload-controls">
                        <div>
                            <label class="mb-1 block text-sm font-semibold text-ak-navy" for="attachment-file">Tambah lampiran</label>
                            <input class="min-h-11 w-full rounded-lg border border-ak-line bg-white px-3 py-2 text-sm text-ak-navy file:mr-3 file:rounded-md file:border-0 file:bg-ak-brand-soft file:px-3 file:py-1 file:font-medium file:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:cursor-not-allowed disabled:bg-ak-paper" id="attachment-file" type="file" aria-describedby="attachment-file-help attachment-message">
                            <p class="mt-1 text-xs leading-5 text-ak-muted" id="attachment-file-help">Jenis dan batas ukuran file akan divalidasi kembali oleh server.</p>
                        </div>
                        <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy disabled:cursor-not-allowed disabled:opacity-60" id="upload-attachment-button" type="button">Unggah lampiran</button>
                    </div>
                    <p class="mt-3 hidden text-sm leading-6 text-ak-navy" id="attachment-message" role="status" aria-live="polite"></p>
                </section>

                <div class="flex flex-col-reverse gap-3 border-t border-ak-line pt-5 sm:flex-row sm:justify-end">
                    <a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $classId]) }}">Batal</a>
                    <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy disabled:cursor-wait disabled:opacity-70" id="save-material-button" type="submit"><span data-button-label>Simpan Perubahan</span></button>
                </div>
            </form>
        </div>
    </main>
</div>
<dialog id="material-lifecycle-dialog" class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-xl border border-ak-line bg-ak-surface p-0 text-ak-navy shadow-xl backdrop:bg-slate-950/40" aria-labelledby="lifecycle-dialog-title" aria-describedby="lifecycle-dialog-description">
    <div class="space-y-4 p-5 sm:p-6">
        <div>
            <h2 class="text-lg font-semibold" id="lifecycle-dialog-title"></h2>
            <p class="mt-2 text-sm leading-6 text-ak-muted" id="lifecycle-dialog-description"></p>
        </div>
        <p class="rounded-lg bg-ak-paper p-4 text-sm leading-6 text-ak-navy" id="lifecycle-dialog-context" role="status" aria-live="polite"></p>
        <p class="hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm leading-6 text-red-900" id="lifecycle-dialog-error" role="alert"></p>
        <a class="hidden text-sm font-semibold text-ak-brand underline focus-visible:outline-2 focus-visible:outline-offset-2" id="lifecycle-edit-link" href="#teacher-edit-material-form">Periksa dan lengkapi materi</a>
        <div class="flex flex-col-reverse gap-3 border-t border-ak-line pt-4 sm:flex-row sm:justify-end">
            <button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="lifecycle-cancel" type="button">Batal</button>
            <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy disabled:cursor-wait disabled:opacity-60" id="lifecycle-confirm" type="button" disabled></button>
        </div>
    </div>
</dialog>
<script>
(() => {
    const classId = @json((string) $classId);
    const materialId = @json((string) $material->id);
    const detailEndpoint = @json(url('/api/teacher/materials/'.$material->id));
    const updateEndpoint = detailEndpoint;
    const materialsUrl = @json(route('teacher.materials', ['classId' => $classId]));
    const loginUrl = @json(route('login'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const loadState = document.getElementById('material-load-state');
    const form = document.getElementById('teacher-edit-material-form');
    const message = document.getElementById('form-message');
    const restriction = document.getElementById('edit-restriction');
    const statusBadge = document.getElementById('material-status');
    const lifecycleActions = document.getElementById('material-lifecycle-actions');
    const publishButton = document.getElementById('publish-material-button');
    const archiveButton = document.getElementById('archive-material-button');
    const lifecycleDialog = document.getElementById('material-lifecycle-dialog');
    const lifecycleTitle = document.getElementById('lifecycle-dialog-title');
    const lifecycleDescription = document.getElementById('lifecycle-dialog-description');
    const lifecycleContext = document.getElementById('lifecycle-dialog-context');
    const lifecycleError = document.getElementById('lifecycle-dialog-error');
    const lifecycleEditLink = document.getElementById('lifecycle-edit-link');
    const lifecycleCancel = document.getElementById('lifecycle-cancel');
    const lifecycleConfirm = document.getElementById('lifecycle-confirm');
    const title = form.elements.title;
    const description = form.elements.description;
    const format = form.elements.content_type;
    const body = form.elements.body;
    const externalUrl = form.elements.external_url;
    const attachmentsPanel = document.getElementById('attachments-panel');
    const attachmentsList = document.getElementById('attachments-list');
    const attachmentInput = document.getElementById('attachment-file');
    const attachmentUploadButton = document.getElementById('upload-attachment-button');
    const attachmentUploadControls = document.getElementById('attachment-upload-controls');
    const attachmentMessage = document.getElementById('attachment-message');
    const attachmentsHelp = document.getElementById('attachments-help');
    const attachmentEndpoint = `${detailEndpoint}/attachments`;
    const button = document.getElementById('save-material-button');
    const buttonLabel = button.querySelector('[data-button-label]');
    const fields = [...document.querySelectorAll('[data-field-error]')];
    const labelByType = { pdf: 'PDF', image: 'Gambar', video: 'Video', link: 'Tautan', text: 'Teks' };
    const labelByStatus = { draft: 'Draft', published: 'Published', archived: 'Archived' };
    let original = null;
    let saving = false;
    let managingAttachments = false;
    let changingStatus = false;
    let pendingStatusAction = null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);

    const showMessage = (text, alert = false) => {
        message.textContent = text;
        message.classList.remove('hidden');
        message.classList.toggle('border-red-200', alert);
        message.classList.toggle('bg-red-50', alert);
        message.classList.toggle('text-red-900', alert);
        message.setAttribute('role', alert ? 'alert' : 'status');
    };

    const clearErrors = () => {
        fields.forEach((field) => {
            field.textContent = '';
            field.classList.add('hidden');
        });
        [title, description, format, body, externalUrl].forEach((input) => input.removeAttribute('aria-invalid'));
    };

    const showValidationErrors = (errors) => {
        clearErrors();
        Object.entries(errors || {}).forEach(([name, messages]) => {
            const field = fields.find((candidate) => candidate.dataset.fieldError === name);
            const input = form.elements.namedItem(name);
            if (!field) return;
            field.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            field.classList.remove('hidden');
            input?.setAttribute('aria-invalid', 'true');
        });
        form.querySelector('[aria-invalid="true"]')?.focus();
    };

    const updateFormatFields = () => {
        document.querySelectorAll('[data-format-fields]').forEach((section) => {
            section.classList.toggle('hidden', section.dataset.formatFields !== format.value);
        });
        body.disabled = format.value !== 'text';
        body.required = format.value === 'text';
        body.setAttribute('aria-required', String(format.value === 'text'));
        externalUrl.disabled = format.value !== 'link';
        externalUrl.required = format.value === 'link';
        externalUrl.setAttribute('aria-required', String(format.value === 'link'));
    };

    const currentValues = () => ({
        title: title.value.trim(),
        description: description.value,
        content_type: format.value,
        body: body.value,
        external_url: externalUrl.value.trim(),
    });

    const createPatch = () => {
        const current = currentValues();
        const patch = {};
        if (current.title !== String(original.title ?? '')) patch.title = current.title;
        if (current.description !== String(original.description ?? '')) patch.description = current.description === '' ? null : current.description;
        if (current.content_type !== original.content_type) {
            patch.content_type = current.content_type;
            if (current.content_type === 'text') patch.body = current.body;
            if (current.content_type === 'link') patch.external_url = current.external_url;
        } else if (current.content_type === 'text' && current.body !== String(original.body ?? '')) {
            patch.body = current.body;
        } else if (current.content_type === 'link' && current.external_url !== String(original.external_url ?? '')) {
            patch.external_url = current.external_url;
        }
        return patch;
    };

    const renderAttachments = (attachments) => {
        const safeAttachments = Array.isArray(attachments) ? attachments : [];
        const acceptsFiles = ['pdf', 'image', 'video'].includes(original?.content_type);
        const canManage = acceptsFiles && original?.status !== 'archived';
        const acceptByType = { pdf: '.pdf,application/pdf', image: '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp', video: '.mp4,.webm,video/mp4,video/webm' };
        attachmentsPanel.classList.toggle('hidden', !acceptsFiles);
        attachmentInput.accept = acceptByType[original?.content_type] || '';
        attachmentInput.disabled = !canManage || managingAttachments;
        attachmentUploadButton.disabled = !canManage || managingAttachments;
        attachmentsHelp.textContent = original?.status === 'archived'
            ? 'Materi yang diarsipkan tidak dapat diubah.'
            : 'Lampiran privat dikelola oleh Guru pemilik materi. Penghapusan menonaktifkan metadata lampiran; file privat mengikuti kebijakan retensi yang berlaku.';
        attachmentsList.replaceChildren();

        safeAttachments.forEach((attachment) => {
            const item = document.createElement('li');
            item.className = 'flex flex-wrap items-center justify-between gap-3 rounded-lg border border-ak-line bg-white px-3 py-2';
            const details = document.createElement('span');
            details.className = 'min-w-0 break-words';
            details.textContent = `${attachment.original_name || 'Lampiran'} · ${attachment.mime_type || 'Tipe file belum tersedia'}`;
            item.append(details);

            if (canManage) {
                const removeButton = document.createElement('button');
                removeButton.className = 'inline-flex min-h-11 shrink-0 items-center rounded-lg px-3 text-sm font-semibold text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:cursor-wait disabled:opacity-60';
                removeButton.type = 'button';
                removeButton.textContent = 'Hapus';
                removeButton.disabled = managingAttachments;
                removeButton.setAttribute('aria-label', `Hapus lampiran ${attachment.original_name || 'tanpa nama'}`);
                removeButton.addEventListener('click', () => removeAttachment(attachment));
                item.append(removeButton);
            }

            attachmentsList.append(item);
        });

        if (original) {
            format.disabled = !(original.status === 'draft' && safeAttachments.length === 0);
            restriction.classList.toggle('hidden', !format.disabled);
            if (format.disabled) {
                restriction.textContent = safeAttachments.length
                    ? 'Format dikunci karena materi memiliki lampiran.'
                    : 'Format materi tidak dapat diubah setelah materi dipublikasikan.';
            }
        }
    };

    const fillForm = (material) => {
        original = {
            title: String(material.title ?? ''),
            description: material.description == null ? '' : String(material.description),
            content_type: String(material.content_type ?? ''),
            body: material.body == null ? '' : String(material.body),
            external_url: material.external_url == null ? '' : String(material.external_url),
            status: String(material.status ?? ''),
            attachments: Array.isArray(material.attachments) ? material.attachments : [],
        };
        title.value = original.title;
        description.value = original.description;
        format.value = original.content_type;
        body.value = original.body;
        externalUrl.value = original.external_url;
        statusBadge.textContent = labelByStatus[original.status] || 'Status belum tersedia';
        renderAttachments(original.attachments);
        lifecycleActions.classList.toggle('hidden', !['draft', 'published'].includes(original.status));
        publishButton.classList.toggle('hidden', original.status !== 'draft');
        archiveButton.classList.toggle('hidden', !['draft', 'published'].includes(original.status));
        updateFormatFields();
        loadState.classList.add('hidden');
        form.classList.remove('hidden');
        form.removeAttribute('aria-busy');
    };

    const isPublishableByCurrentData = () => {
        if (!original) return false;
        if (original.content_type === 'text') return Boolean(original.body.trim());
        if (original.content_type === 'link') {
            try {
                const url = new URL(original.external_url);
                return ['http:', 'https:'].includes(url.protocol);
            } catch (_) { return false; }
        }
        return ['pdf', 'image', 'video'].includes(original.content_type) && original.attachments.length > 0;
    };

    const openLifecycleDialog = (action, trigger) => {
        if (changingStatus || !original || !['publish', 'archive'].includes(action)) return;
        pendingStatusAction = { action, trigger };
        lifecycleError.classList.add('hidden');
        const complete = isPublishableByCurrentData();
        lifecycleEditLink.classList.toggle('hidden', action !== 'publish' || complete);
        lifecycleConfirm.disabled = action === 'publish' && !complete;
        lifecycleTitle.textContent = action === 'publish' ? 'Publikasikan materi?' : 'Arsipkan materi?';
        lifecycleDescription.textContent = action === 'publish'
            ? 'Materi akan tersedia bagi siswa yang memiliki akses ke kelas dan mata pelajaran ini setelah server mengonfirmasi publikasi.'
            : 'Materi tidak lagi tersedia bagi siswa. Materi tidak dihapus permanen dan lampiran mengikuti kebijakan retensi sistem.';
        lifecycleContext.textContent = `Judul: ${original.title || 'Judul belum tersedia'} · Kelas: ${@json($classroom->name)} · Mata pelajaran: ${@json($subject?->name ?? $subject?->code ?? 'Belum tersedia')}.`;
        if (action === 'publish' && !complete) {
            lifecycleError.textContent = 'Simpan isi teks atau tautan HTTP/HTTPS, atau tambahkan lampiran aktif sesuai format materi. Server akan memeriksa ulang sebelum menerbitkan.';
            lifecycleError.classList.remove('hidden');
        }
        lifecycleConfirm.textContent = action === 'publish' ? 'Publikasikan' : 'Arsipkan';
        lifecycleDialog.showModal();
    };

    async function submitLifecycleAction() {
        if (!pendingStatusAction || changingStatus || lifecycleConfirm.disabled) return;
        changingStatus = true;
        const { action } = pendingStatusAction;
        lifecycleConfirm.disabled = true;
        lifecycleCancel.disabled = true;
        lifecycleConfirm.textContent = action === 'publish' ? 'Mempublikasikan…' : 'Mengarsipkan…';
        lifecycleError.classList.add('hidden');
        let allowRetry = true;
        try {
            const response = await fetch(`${detailEndpoint}/${action === 'publish' ? 'publish' : 'archive'}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (!response.ok) {
                allowRetry = false;
                if (response.status === 401) {
                    lifecycleError.textContent = 'Sesi telah berakhir. Masuk kembali untuk mengubah status materi.';
                    const loginLink = document.createElement('a');
                    loginLink.href = loginUrl;
                    loginLink.className = 'ml-2 font-semibold underline';
                    loginLink.textContent = 'Masuk kembali';
                    lifecycleError.append(loginLink);
                } else if (response.status === 403 || response.status === 404) {
                    lifecycleError.textContent = 'Materi tidak tersedia dalam kewenangan akun ini.';
                } else if (response.status === 409) {
                    lifecycleError.textContent = result.message || 'Status materi sudah berubah. Muat ulang halaman sebelum mencoba lagi.';
                } else if (response.status === 422) {
                    lifecycleError.textContent = result.message || 'Materi belum memenuhi persyaratan publikasi.';
                    lifecycleEditLink.classList.remove('hidden');
                } else {
                    lifecycleError.textContent = response.status >= 500
                        ? 'Server sedang mengalami kendala. Status belum dapat dipastikan; periksa daftar materi sebelum mencoba lagi.'
                        : (result.message || 'Perubahan status belum dapat diproses.');
                }
                lifecycleError.classList.remove('hidden');
                return;
            }

            const nextStatus = action === 'publish' ? 'published' : 'archived';
            if (String(result.data?.id) !== materialId || result.data?.status !== nextStatus) {
                allowRetry = false;
                lifecycleError.textContent = 'Server belum mengonfirmasi status terbaru. Periksa daftar materi sebelum mencoba lagi.';
                lifecycleError.classList.remove('hidden');
                return;
            }
            try { sessionStorage.setItem(`akseskelas:teacher-material-updated:${classId}`, materialId); } catch (_) {}
            lifecycleDialog.close();
            pendingStatusAction = null;
            window.location.assign(`${materialsUrl}?${new URLSearchParams({ status: nextStatus })}`);
        } catch (_) {
            allowRetry = false;
            lifecycleError.textContent = 'Koneksi terganggu. Status perubahan belum dapat dipastikan; periksa daftar materi sebelum mencoba lagi.';
            lifecycleError.classList.remove('hidden');
            lifecycleConfirm.disabled = true;
        } finally {
            changingStatus = false;
            lifecycleCancel.disabled = false;
            if (pendingStatusAction) {
                lifecycleConfirm.disabled = !allowRetry || (pendingStatusAction.action === 'publish' && !isPublishableByCurrentData());
                lifecycleConfirm.textContent = pendingStatusAction.action === 'publish' ? 'Publikasikan' : 'Arsipkan';
            }
        }
    }

    const setAttachmentMessage = (text, isError = false) => {
        attachmentMessage.textContent = text;
        attachmentMessage.classList.remove('hidden');
        attachmentMessage.classList.toggle('text-red-800', isError);
        attachmentMessage.classList.toggle('text-ak-navy', !isError);
        attachmentMessage.setAttribute('role', isError ? 'alert' : 'status');
    };

    const attachmentErrorMessage = (response, result) => {
        if (response.status === 401) return 'Sesi telah berakhir. Masuk kembali untuk mengelola lampiran.';
        if (response.status === 403 || response.status === 404) return 'Lampiran atau materi tidak tersedia dalam kewenangan akun ini.';
        if (response.status === 409) return 'Status materi berubah. Lampiran tidak dapat diubah.';
        if (response.status === 422) return result.errors?.file?.[0] || result.message || 'File tidak memenuhi ketentuan lampiran.';
        return response.status >= 500 ? 'Server sedang mengalami kendala. Periksa daftar lampiran sebelum mencoba kembali.' : (result.message || 'Lampiran belum dapat diproses.');
    };

    const showAttachmentError = (response, result) => {
        setAttachmentMessage(attachmentErrorMessage(response, result), true);
        if (response.status === 401) {
            const loginLink = document.createElement('a');
            loginLink.className = 'ml-2 font-semibold text-ak-brand underline';
            loginLink.href = loginUrl;
            loginLink.textContent = 'Masuk kembali';
            attachmentMessage.append(loginLink);
        }
    };

    async function uploadAttachment() {
        const file = attachmentInput.files?.[0];
        if (!file || managingAttachments || !original) {
            if (!file) setAttachmentMessage('Pilih file yang akan diunggah.', true);
            return;
        }

        managingAttachments = true;
        attachmentUploadButton.textContent = 'Mengunggah…';
        renderAttachments(original.attachments);
        const payload = new FormData();
        payload.append('file', file);

        try {
            const response = await fetch(attachmentEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: payload,
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (!response.ok) {
                showAttachmentError(response, result);
                return;
            }
            if (response.status !== 201 || !Number.isSafeInteger(Number(result.data?.id)) || Number(result.data.id) < 1) {
                setAttachmentMessage('Server belum mengonfirmasi lampiran tersimpan. Periksa daftar sebelum mengunggah ulang.', true);
                return;
            }

            original.attachments.push(result.data);
            attachmentInput.value = '';
            renderAttachments(original.attachments);
            setAttachmentMessage('Lampiran berhasil ditambahkan.');
        } catch (_) {
            setAttachmentMessage('Koneksi terganggu. Status unggahan belum dapat dipastikan; periksa daftar lampiran sebelum mencoba kembali.', true);
        } finally {
            managingAttachments = false;
            attachmentUploadButton.textContent = 'Unggah lampiran';
            renderAttachments(original.attachments);
        }
    }

    async function removeAttachment(attachment) {
        if (managingAttachments || !original || !window.confirm(`Nonaktifkan lampiran “${attachment.original_name || 'Lampiran'}”?`)) return;

        managingAttachments = true;
        renderAttachments(original.attachments);
        attachmentUploadButton.textContent = 'Memproses…';
        try {
            const response = await fetch(`${attachmentEndpoint}/${encodeURIComponent(attachment.id)}`, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (!response.ok) {
                showAttachmentError(response, result);
                return;
            }

            original.attachments = original.attachments.filter((item) => String(item.id) !== String(attachment.id));
            renderAttachments(original.attachments);
            setAttachmentMessage('Lampiran dinonaktifkan.');
        } catch (_) {
            setAttachmentMessage('Koneksi terganggu. Status penghapusan belum dapat dipastikan; muat ulang materi untuk memeriksanya.', true);
        } finally {
            managingAttachments = false;
            attachmentUploadButton.textContent = 'Unggah lampiran';
            renderAttachments(original.attachments);
        }
    }

    const showLoadError = (text, expired = false) => {
        loadState.setAttribute('role', 'alert');
        loadState.setAttribute('aria-busy', 'false');
        loadState.innerHTML = `<p class="font-semibold text-ak-navy">${escapeHtml(expired ? 'Sesi telah berakhir' : 'Materi belum dapat dimuat')}</p><p class="mt-2 leading-6">${escapeHtml(text)}</p>${expired ? `<a class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" href="${escapeHtml(loginUrl)}">Masuk kembali</a>` : '<button class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy" type="button" id="retry-load">Coba lagi</button>'}`;
        document.getElementById('retry-load')?.addEventListener('click', loadMaterial);
    };

    async function loadMaterial() {
        loadState.classList.remove('hidden');
        loadState.setAttribute('aria-busy', 'true');
        loadState.setAttribute('role', 'status');
        loadState.textContent = 'Memuat data materi…';
        try {
            const response = await fetch(detailEndpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (response.status === 401) return showLoadError('Masuk kembali untuk mengedit materi ini.', true);
            if (response.status === 403 || response.status === 404) return showLoadError('Materi tidak tersedia atau tidak dapat diedit oleh akun ini.');
            if (!response.ok) return showLoadError(response.status >= 500 ? 'Server sedang mengalami kendala. Coba lagi.' : (result.message || 'Permintaan tidak dapat diproses.'));
            if (String(result.data?.id) !== materialId || !labelByType[result.data?.content_type]) return showLoadError('Respons materi tidak sesuai. Muat ulang halaman sebelum mengedit.');
            fillForm(result.data);
        } catch (_) {
            showLoadError('Koneksi terganggu. Periksa jaringan lalu coba lagi.');
        }
    }

    format.addEventListener('change', () => {
        clearErrors();
        if (original && format.value !== original.content_type && (original.body.trim() || original.external_url.trim())) {
            const confirmed = window.confirm('Mengubah format akan menghapus isi teks atau tautan yang tersimpan pada draft ini. Lanjutkan?');
            if (!confirmed) format.value = original.content_type;
        }
        updateFormatFields();
    });

    form.addEventListener('input', (event) => {
        const error = fields.find((field) => field.dataset.fieldError === event.target?.name);
        if (error) {
            error.textContent = '';
            error.classList.add('hidden');
            event.target.removeAttribute('aria-invalid');
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (saving || !original) return;
        clearErrors();
        message.classList.add('hidden');
        if (!form.reportValidity()) return;
        if (format.value === 'link') {
            let parsedUrl;
            try { parsedUrl = new URL(externalUrl.value.trim()); } catch (_) {}
            if (!parsedUrl || !['http:', 'https:'].includes(parsedUrl.protocol)) {
                showValidationErrors({ external_url: ['Tautan materi harus menggunakan alamat HTTP atau HTTPS yang valid.'] });
                showMessage('Periksa kembali field yang ditandai.', true);
                return;
            }
        }
        const patch = createPatch();
        if (!Object.keys(patch).length) {
            showMessage('Belum ada perubahan untuk disimpan.');
            return;
        }

        saving = true;
        button.disabled = true;
        buttonLabel.textContent = 'Menyimpan…';
        form.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(updateEndpoint, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(patch),
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (response.status === 401) {
                showMessage('Sesi telah berakhir. Data form tetap tersedia; masuk kembali untuk menyimpan perubahan.', true);
                const loginLink = document.createElement('a');
                loginLink.href = loginUrl;
                loginLink.textContent = 'Masuk kembali';
                loginLink.className = 'ml-2 font-semibold text-ak-brand underline';
                message.append(loginLink);
                return;
            }
            if (response.status === 422) {
                showValidationErrors(result.errors || {});
                showMessage('Periksa kembali field yang ditandai.', true);
                return;
            }
            if (response.status === 403 || response.status === 404) {
                showMessage('Materi tidak lagi tersedia atau tidak dapat diubah oleh akun ini.', true);
                return;
            }
            if (response.status === 409) {
                showMessage('Status materi berubah sehingga perubahan ini tidak dapat disimpan. Muat ulang data materi sebelum mencoba lagi.', true);
                return;
            }
            if (!response.ok) {
                showMessage(response.status >= 500 ? 'Server sedang mengalami kendala. Perubahan belum dapat dikonfirmasi; coba lagi.' : (result.message || 'Perubahan belum dapat disimpan.'), true);
                return;
            }
            if (String(result.data?.id) !== materialId || !labelByStatus[result.data?.status]) {
                showMessage('Server belum mengonfirmasi data materi yang diperbarui. Periksa daftar materi sebelum mencoba kembali.', true);
                return;
            }
            try { sessionStorage.setItem(`akseskelas:teacher-material-updated:${classId}`, materialId); } catch (_) {}
            const query = new URLSearchParams({ status: result.data.status });
            window.location.assign(`${materialsUrl}?${query.toString()}`);
        } catch (_) {
            showMessage('Koneksi terganggu. Perubahan belum dapat dikonfirmasi; periksa jaringan lalu coba lagi. Isi form tetap tersedia.', true);
        } finally {
            saving = false;
            button.disabled = false;
            buttonLabel.textContent = 'Simpan Perubahan';
            form.removeAttribute('aria-busy');
        }
    });

    attachmentUploadButton.addEventListener('click', uploadAttachment);
    publishButton.addEventListener('click', (event) => openLifecycleDialog('publish', event.currentTarget));
    archiveButton.addEventListener('click', (event) => openLifecycleDialog('archive', event.currentTarget));
    lifecycleCancel.addEventListener('click', () => lifecycleDialog.close());
    lifecycleDialog.addEventListener('close', () => {
        if (!changingStatus) pendingStatusAction?.trigger?.focus();
        if (!changingStatus) pendingStatusAction = null;
    });
    lifecycleConfirm.addEventListener('click', submitLifecycleAction);

    loadMaterial();
})();
</script>
</body>
</html>
