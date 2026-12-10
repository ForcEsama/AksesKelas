<x-teacher.layout
    title="Buat Materi"
    :teacher-name="$teacher->name"
    :back-href="route('teacher.materials', ['classId' => $classId])"
    back-label="Daftar materi"
>
    <x-teacher.page-header
        eyebrow="04 / Materi · Buat Baru"
        title="Buat Materi"
        subtitle="Materi akan tersimpan sebagai draft dan belum dapat dilihat oleh Siswa."
    />

    <div class="mx-auto w-full max-w-4xl space-y-10 px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <section class="border-l-2 border-ak-brand pl-5" aria-labelledby="selected-class-title">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">01 / Konteks kelas</p>
            <h2 class="mt-1.5 text-xl font-semibold tracking-tight text-ak-navy" id="selected-class-title">{{ $classroom->name }}</h2>
            <p class="mt-1 text-sm text-ak-muted">{{ $classroom->school?->name ?? 'Sekolah belum tersedia' }} · {{ $classroom->academic_year }}</p>
        </section>

        <form id="teacher-create-material-form" class="space-y-6 border-t border-ak-line pt-8" novalidate>
            <div id="form-message" class="hidden border-l-2 border-ak-brand bg-ak-paper p-4 text-sm text-ak-navy" role="status" aria-live="polite"></div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="class_subject_id">Mata pelajaran <span aria-hidden="true">*</span></label>
                <select class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="class_subject_id" name="class_subject_id" required aria-required="true" aria-describedby="error-class_subject_id">
                    @foreach ($mappings as $mapping)
                        <option value="{{ $mapping->id }}" @selected($selectedClassSubjectId === (int) $mapping->id)>{{ $mapping->subject?->code ? $mapping->subject->code.' — ' : '' }}{{ $mapping->subject?->name ?? 'Mata pelajaran belum tersedia' }}</option>
                    @endforeach
                </select>
                <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-class_subject_id" data-field-error="class_subject_id"></p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="title">Judul materi <span aria-hidden="true">*</span></label>
                <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="title" name="title" type="text" maxlength="180" required aria-required="true" aria-describedby="error-title" autocomplete="off">
                <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-title" data-field-error="title"></p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="description">Deskripsi <span class="font-normal text-ak-muted">(opsional)</span></label>
                <textarea class="min-h-24 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 py-2.5 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="description" name="description" maxlength="10000" aria-describedby="error-description"></textarea>
                <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-description" data-field-error="description"></p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="content_type">Format materi <span aria-hidden="true">*</span></label>
                <select class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="content_type" name="content_type" required aria-required="true" aria-describedby="error-content_type">
                    @foreach ($contentTypes as $type)
                        <option value="{{ $type }}">{{ ['text' => 'Teks', 'link' => 'Tautan', 'pdf' => 'PDF', 'image' => 'Gambar', 'video' => 'Video'][$type] ?? $type }}</option>
                    @endforeach
                </select>
                <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-content_type" data-field-error="content_type"></p>
            </div>

            <div data-format-fields="text">
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="body">Isi materi <span aria-hidden="true">*</span></label>
                <textarea class="min-h-48 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 py-2.5 text-sm leading-6 text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="body" name="body" maxlength="200000" aria-required="true" aria-describedby="error-body"></textarea>
                <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-body" data-field-error="body"></p>
                <div class="mt-4 border-t border-ak-line pt-4">
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="studio-document">Ekstrak teks dari PDF/DOCX (opsional)</label>
                    <div class="flex flex-col gap-3 sm:flex-row"><input id="studio-document" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="min-h-11 w-full rounded-lg border border-ak-line bg-ak-surface px-3 py-2 text-sm"><button class="min-h-11 rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" id="studio-extract" type="button">Ekstrak ke isi draft</button></div>
                    <p class="mt-2 text-sm text-ak-muted" id="studio-extract-status" role="status" aria-live="polite">Dokumen diproses lokal oleh server. PDF scan membutuhkan OCR dan tidak akan ditebak.</p>
                </div>
            </div>

            <div class="hidden" data-format-fields="link">
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="external_url">URL materi <span aria-hidden="true">*</span></label>
                <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="external_url" name="external_url" type="url" inputmode="url" maxlength="2048" placeholder="https://contoh.id/materi" aria-required="true" aria-describedby="error-external_url">
                <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-external_url" data-field-error="external_url"></p>
                <p class="mt-1 text-sm text-ak-muted">Gunakan alamat HTTP atau HTTPS yang aman.</p>
            </div>

            <div class="hidden border-l-2 border-ak-brand bg-ak-paper p-4 text-sm leading-6 text-ak-navy" data-format-fields="file">
                Draft PDF, gambar, atau video dapat disimpan sekarang. Lampiran belum diunggah pada tahap ini dan akan tersedia pada tahap pengelolaan lampiran.
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-ak-line pt-6 sm:flex-row sm:justify-end">
                <a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $classId]) }}">Batal</a>
                <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy disabled:cursor-wait disabled:opacity-70" id="save-draft-button" type="submit"><span data-button-label>Simpan Draft</span></button>
            </div>
        </form>
    </div>

    <x-slot:bodyEnd>
<script>
(() => {
    const form = document.getElementById('teacher-create-material-form');
    const button = document.getElementById('save-draft-button');
    const buttonLabel = button.querySelector('[data-button-label]');
    const message = document.getElementById('form-message');
    const format = document.getElementById('content_type');
    const body = document.getElementById('body');
    const externalUrl = document.getElementById('external_url');
    const endpoint = @json(url('/api/teacher/materials'));
    const materialsUrl = @json(route('teacher.materials', ['classId' => $classId]));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const extractionInput = document.getElementById('studio-document');
    const extractionButton = document.getElementById('studio-extract');
    const extractionStatus = document.getElementById('studio-extract-status');
    const createdDraftKey = `akseskelas:teacher-material-created:${@json((string) $classId)}`;
    const fieldErrors = [...document.querySelectorAll('[data-field-error]')];
    const requiredInputs = [form.elements.class_subject_id, form.elements.title, format, body, externalUrl];

    const showMessage = (text, alert = false) => {
        message.textContent = text;
        message.classList.remove('hidden');
        message.classList.toggle('border-red-200', alert);
        message.classList.toggle('bg-red-50', alert);
        message.classList.toggle('text-red-900', alert);
        message.setAttribute('role', alert ? 'alert' : 'status');
    };

    const clearErrors = () => {
        fieldErrors.forEach((field) => {
            field.textContent = '';
            field.classList.add('hidden');
        });
        requiredInputs.forEach((input) => input?.removeAttribute('aria-invalid'));
    };

    const showValidationErrors = (errors) => {
        clearErrors();
        Object.entries(errors || {}).forEach(([name, messages]) => {
            const field = fieldErrors.find((candidate) => candidate.dataset.fieldError === name);
            const input = form.elements.namedItem(name);
            if (!field) return;
            field.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            field.classList.remove('hidden');
            input?.setAttribute('aria-invalid', 'true');
        });
        const firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) firstInvalid.focus();
    };

    const updateFormatFields = () => {
        const selectedType = format.value;
        document.querySelectorAll('[data-format-fields]').forEach((section) => {
            const visible = section.dataset.formatFields === selectedType || (section.dataset.formatFields === 'file' && ['pdf', 'image', 'video'].includes(selectedType));
            section.classList.toggle('hidden', !visible);
        });
        body.disabled = selectedType !== 'text';
        body.required = selectedType === 'text';
        body.setAttribute('aria-required', String(selectedType === 'text'));
        externalUrl.disabled = selectedType !== 'link';
        externalUrl.required = selectedType === 'link';
        externalUrl.setAttribute('aria-required', String(selectedType === 'link'));
    };

    const createPayload = () => {
        const payload = {
            class_subject_id: Number(form.elements.class_subject_id.value),
            title: form.elements.title.value.trim(),
            content_type: format.value,
        };
        const description = form.elements.description.value.trim();
        if (description) payload.description = description;
        if (format.value === 'text') payload.body = body.value;
        if (format.value === 'link') payload.external_url = externalUrl.value.trim();
        return payload;
    };

    format.addEventListener('change', updateFormatFields);
    extractionButton.addEventListener('click', async () => {
        const file = extractionInput.files?.[0];
        if (!file) { extractionStatus.textContent = 'Pilih file PDF atau DOCX terlebih dahulu.'; return; }
        extractionButton.disabled = true;
        extractionStatus.textContent = 'Mengekstrak teks…';
        const payload = new FormData(); payload.append('document', file);
        try {
            const response = await fetch(`${endpoint}/extract`, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken }, body: payload });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || `Ekstraksi gagal (${response.status}).`);
            body.value = result.data.text || '';
            format.value = 'text'; updateFormatFields(); body.dispatchEvent(new Event('input', { bubbles: true }));
            extractionStatus.textContent = result.data.truncated ? 'Sebagian teks dimasukkan sesuai batas. Periksa sebelum menyimpan draft.' : 'Teks dimasukkan ke isi draft. Tinjau dan koreksi sebelum menyimpan.';
        } catch (error) { extractionStatus.textContent = error.message || 'Ekstraksi gagal. Isi draft Anda tidak berubah.'; }
        finally { extractionButton.disabled = false; }
    });
    form.addEventListener('input', (event) => {
        const name = event.target?.name;
        const field = fieldErrors.find((candidate) => candidate.dataset.fieldError === name);
        if (field) {
            field.textContent = '';
            field.classList.add('hidden');
            event.target.removeAttribute('aria-invalid');
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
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

        button.disabled = true;
        buttonLabel.textContent = 'Menyimpan…';
        form.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(createPayload()),
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}

            if (response.status === 401) {
                showMessage('Sesi telah berakhir. Data form tetap tersedia; masuk kembali untuk menyimpan draft.', true);
                const loginLink = document.createElement('a');
                loginLink.href = @json(route('login'));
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
                showMessage('Penugasan kelas atau mata pelajaran tidak lagi tersedia. Kembali ke daftar materi untuk memeriksa kelas.', true);
                return;
            }

            if (!response.ok) {
                showMessage(response.status >= 500 ? 'Server sedang mengalami kendala. Draft belum dapat dikonfirmasi; coba lagi.' : (result.message || 'Draft belum dapat disimpan.'), true);
                return;
            }

            if (response.status !== 201 || result.data?.status !== 'draft') {
                showMessage('Server belum mengonfirmasi draft tersimpan. Periksa daftar materi sebelum mencoba kembali.', true);
                return;
            }

            try { sessionStorage.setItem(createdDraftKey, String(result.data.id)); } catch (_) {}
            window.location.assign(`${materialsUrl}?status=draft`);
        } catch (_) {
            showMessage('Koneksi terganggu. Draft belum dapat dikonfirmasi; periksa jaringan lalu coba lagi. Isi form tetap tersedia.', true);
        } finally {
            button.disabled = false;
            buttonLabel.textContent = 'Simpan Draft';
            form.removeAttribute('aria-busy');
        }
    });

    updateFormatFields();
})();
</script>
    </x-slot:bodyEnd>
</x-teacher.layout>
