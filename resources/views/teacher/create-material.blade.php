<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Buat Materi | AksesKelas</title>
    @vite(['resources/css/app.css'])
</head>
<body>
@include('components.lucide-sprite')
<div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
    <aside class="hidden min-h-screen flex-col border-r border-ak-line bg-ak-surface px-5 py-6 lg:flex" aria-label="Navigasi guru">
        <a class="mb-10 flex min-h-11 items-center gap-3 px-2 font-semibold text-ak-navy" href="{{ route('teacher.dashboard') }}" aria-label="AksesKelas, Ruang Guru">
            <span class="grid size-10 place-items-center rounded-xl bg-ak-brand text-white"><x-icon name="book-open" class="size-6" /></span>
            <span><strong class="block">AksesKelas</strong><small class="font-normal text-ak-muted">Ruang kerja guru</small></span>
        </a>
        <p class="mb-2 px-3 text-xs font-semibold text-ak-muted">PEMBELAJARAN</p>
        <nav aria-label="Menu pembelajaran">
            <a class="flex min-h-12 items-center gap-3 rounded-xl bg-ak-brand-soft px-3 text-sm font-medium text-ak-brand" href="{{ route('teacher.classes') }}" aria-current="page"><x-icon name="school" />Kelas yang diampu</a>
        </nav>
        <div class="mt-auto rounded-xl bg-ak-teal-soft p-4 text-sm"><strong class="text-ak-navy">Ruang belajar</strong><p class="mt-1 leading-6 text-ak-muted">Buat draft materi untuk kelas yang Anda ampu.</p></div>
    </aside>
    <main class="min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#teacher-content">Lewati ke konten utama</a>
        <header class="flex min-h-16 items-center justify-between gap-4 border-b border-ak-line bg-ak-surface px-4 sm:px-7 lg:px-10">
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft focus-visible:bg-ak-brand-soft" href="{{ route('teacher.materials', ['classId' => $classId]) }}"><x-icon name="arrow-left" class="size-5" /><span class="hidden sm:inline">Daftar materi</span><span class="sm:hidden">Kembali</span></a>
            <div class="ml-auto text-right"><span class="block text-xs text-ak-muted">Guru</span><strong class="text-sm text-ak-navy">{{ $teacher->name }}</strong></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="min-h-11 rounded-lg px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:bg-ak-brand-soft" type="submit">Keluar</button></form>
        </header>
        <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-7 sm:py-8 lg:px-10 lg:py-10" id="teacher-content" tabindex="-1">
            <div>
                <p class="text-sm text-ak-muted"><a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.dashboard') }}">Ruang Guru</a> / <a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.classes') }}">Kelas</a> / <a class="rounded-sm hover:text-ak-brand focus-visible:underline" href="{{ route('teacher.materials', ['classId' => $classId]) }}">Materi</a> / Buat</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl">Buat Materi</h1>
                <p class="mt-2 text-sm text-ak-muted">Materi akan tersimpan sebagai draft dan belum dapat dilihat oleh Siswa.</p>
            </div>

            <section class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" aria-labelledby="selected-class-title">
                <p class="text-xs font-semibold uppercase tracking-wide text-ak-muted">Kelas</p>
                <h2 class="mt-1 text-lg font-semibold text-ak-navy" id="selected-class-title">{{ $classroom->name }}</h2>
                <p class="mt-1 text-sm text-ak-muted">{{ $classroom->school?->name ?? 'Sekolah belum tersedia' }} · {{ $classroom->academic_year }}</p>
            </section>

            <form id="teacher-create-material-form" class="space-y-6 rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-7" novalidate>
                <div id="form-message" class="hidden rounded-lg border border-ak-line bg-ak-paper p-4 text-sm text-ak-navy" role="status" aria-live="polite"></div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="class_subject_id">Mata pelajaran <span aria-hidden="true">*</span></label>
                    <select class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="class_subject_id" name="class_subject_id" required aria-required="true" aria-describedby="error-class_subject_id">
                        @foreach ($mappings as $mapping)
                            <option value="{{ $mapping->id }}">{{ $mapping->subject?->code ? $mapping->subject->code.' — ' : '' }}{{ $mapping->subject?->name ?? 'Mata pelajaran belum tersedia' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-class_subject_id" data-field-error="class_subject_id"></p>
                </div>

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
                    <select class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="content_type" name="content_type" required aria-required="true" aria-describedby="error-content_type">
                        @foreach ($contentTypes as $type)
                            <option value="{{ $type }}">{{ ['text' => 'Teks', 'link' => 'Tautan', 'pdf' => 'PDF', 'image' => 'Gambar', 'video' => 'Video'][$type] ?? $type }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-content_type" data-field-error="content_type"></p>
                </div>

                <div data-format-fields="text">
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="body">Isi materi <span aria-hidden="true">*</span></label>
                    <textarea class="min-h-40 w-full rounded-lg border border-ak-line bg-white px-3 py-2 text-sm leading-6 text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="body" name="body" maxlength="200000" aria-required="true" aria-describedby="error-body"></textarea>
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-body" data-field-error="body"></p>
                </div>

                <div class="hidden" data-format-fields="link">
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="external_url">URL materi <span aria-hidden="true">*</span></label>
                    <input class="min-h-12 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-navy placeholder:text-ak-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="external_url" name="external_url" type="url" inputmode="url" maxlength="2048" placeholder="https://contoh.id/materi" aria-required="true" aria-describedby="error-external_url">
                    <p class="mt-1 hidden text-sm font-medium text-red-700" id="error-external_url" data-field-error="external_url"></p>
                    <p class="mt-1 text-sm text-ak-muted">Gunakan alamat HTTP atau HTTPS yang aman.</p>
                </div>

                <div class="hidden rounded-lg border border-ak-line bg-ak-paper p-4 text-sm leading-6 text-ak-navy" data-format-fields="file">
                    Draft PDF, gambar, atau video dapat disimpan sekarang. Lampiran belum diunggah pada tahap ini dan akan tersedia pada tahap pengelolaan lampiran.
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-ak-line pt-5 sm:flex-row sm:justify-end">
                    <a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('teacher.materials', ['classId' => $classId]) }}">Batal</a>
                    <button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy disabled:cursor-wait disabled:opacity-70" id="save-draft-button" type="submit"><span data-button-label>Simpan Draft</span></button>
                </div>
            </form>
        </div>
    </main>
</div>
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
</body>
</html>
