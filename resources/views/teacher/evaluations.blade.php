<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $mode === 'list' ? 'Evaluasi & Penilaian' : 'Penyusun Evaluasi' }} | AksesKelas</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-ak-paper text-ak-navy">
@include('components.lucide-sprite')
<div class="teacher-app-shell min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]" data-sidebar-collapsed="false">
    @include('teacher.partials.sidebar')
    <main class="min-w-0" id="konten-utama">
        <a class="sr-only rounded-md bg-white px-4 py-3 text-ak-brand focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50" href="#teacher-content">Lewati ke konten utama</a>
        <header class="flex min-h-16 items-center justify-between gap-4 border-b border-ak-line bg-ak-surface px-4 sm:px-7 lg:px-10">
            <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft lg:hidden" type="button" data-sidebar-open aria-controls="teacher-sidebar" aria-expanded="false" aria-label="Buka navigasi Guru"><x-icon name="menu" class="size-5" /></button>
            <div class="ml-auto min-w-0 text-right"><span class="block text-xs text-ak-muted">Guru</span><strong class="text-sm text-ak-navy">{{ $teacher->name }}</strong></div>
        </header>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-7 sm:py-8 lg:px-10 lg:py-10" id="teacher-content" tabindex="-1">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-ak-line pb-6">
                <div><p class="text-sm font-medium text-ak-teal-dark"><a href="{{ route('teacher.dashboard') }}" class="rounded-sm hover:underline focus-visible:underline">Ruang Guru</a> / <span class="tabular-nums">01</span> Evaluasi</p><h1 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl">{{ $mode === 'list' ? 'Evaluasi & Penilaian' : ($evaluation ? 'Penyusun Evaluasi' : 'Buat Evaluasi') }}</h1><p class="mt-3 max-w-3xl text-sm leading-6 text-ak-muted">Kelola evaluasi untuk kelas pada penugasan aktif tahun ajaran berjalan.</p></div>
                @if ($mode === 'list')<a href="{{ route('teacher.evaluations.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-navy"><x-icon name="plus" class="size-5" />Buat evaluasi</a>@else<a href="{{ route('teacher.evaluations.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft"><x-icon name="arrow-left" class="size-5" />Kembali ke daftar</a>@endif
            </div>
            <p id="evaluation-feedback" class="hidden rounded-lg border border-ak-line bg-ak-surface p-4 text-sm" role="status" aria-live="polite"></p>
            @if ($mode === 'list')
                <section class="space-y-5" aria-labelledby="evaluation-list-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-ak-line pb-4"><h2 class="text-xl font-semibold text-ak-navy" id="evaluation-list-title">Daftar evaluasi</h2><p class="text-sm text-ak-muted">Tahun ajaran berjalan · penugasan aktif</p></div>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <label class="text-sm font-medium" for="evaluation-search">Cari judul<input id="evaluation-search" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3" type="search" maxlength="120"></label>
                        <label class="text-sm font-medium" for="evaluation-class-filter">Kelas<select id="evaluation-class-filter" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3"><option value="">Semua kelas</option></select></label>
                        <label class="text-sm font-medium" for="evaluation-status-filter">Status<select id="evaluation-status-filter" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3"><option value="">Semua status</option><option value="draft">Draft</option><option value="published">Diterbitkan</option><option value="archived">Diarsipkan</option></select></label>
                        <label class="text-sm font-medium" for="evaluation-mapping-filter">Mata pelajaran<select id="evaluation-mapping-filter" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3"><option value="">Semua penugasan</option></select></label>
                    </div>
                    <div id="evaluation-list" class="space-y-3" aria-live="polite" aria-busy="true"><p class="rounded-lg bg-ak-paper p-5 text-sm">Memuat evaluasi…</p></div>
                    <nav id="evaluation-pagination" class="flex flex-wrap items-center justify-between gap-3" aria-label="Halaman daftar evaluasi"></nav>
                </section>
            @else
                <section class="rounded-xl border border-ak-line bg-ak-surface p-4 sm:p-6" aria-labelledby="evaluation-form-title">
                    <h2 class="text-lg font-semibold" id="evaluation-form-title">Informasi evaluasi</h2>
                    <form id="evaluation-form" class="mt-4 grid gap-4 md:grid-cols-2">
                        @if (! $evaluation)<label class="text-sm font-medium md:col-span-2" for="evaluation-mapping">Kelas dan mata pelajaran<select id="evaluation-mapping" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3" required><option value="">Pilih penugasan aktif</option>@foreach ($mappings as $mapping)<option value="{{ $mapping->id }}">{{ $mapping->classroom?->name }} · {{ $mapping->subject?->name }} · {{ $mapping->classroom?->academic_year }}</option>@endforeach</select></label>@endif
                        <label class="text-sm font-medium md:col-span-2" for="evaluation-title">Judul<input id="evaluation-title" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3" maxlength="180" value="{{ $evaluation?->title }}" placeholder="Contoh: Evaluasi Bab 1" {{ $evaluation && ($evaluation->status !== 'draft' || ! ($evaluationData['permissions']['can_edit'] ?? false)) ? 'disabled' : '' }}></label>
                        <label class="text-sm font-medium md:col-span-2" for="evaluation-instructions">Petunjuk<textarea id="evaluation-instructions" class="mt-1 min-h-24 w-full rounded-lg border border-ak-line bg-white p-3" maxlength="10000" {{ $evaluation && ($evaluation->status !== 'draft' || ! ($evaluationData['permissions']['can_edit'] ?? false)) ? 'disabled' : '' }}>{{ $evaluation?->instructions }}</textarea></label>
                        <label class="text-sm font-medium" for="evaluation-opens">Mulai (Waktu Jakarta)<input id="evaluation-opens" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3" type="datetime-local" value="{{ ! empty($evaluationData['opens_at'] ?? null) ? \Illuminate\Support\Carbon::parse($evaluationData['opens_at'])->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '' }}" {{ $evaluation && ($evaluation->status !== 'draft' || ! ($evaluationData['permissions']['can_edit'] ?? false)) ? 'disabled' : '' }}></label>
                        <label class="text-sm font-medium" for="evaluation-closes">Berakhir (Waktu Jakarta)<input id="evaluation-closes" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3" type="datetime-local" value="{{ ! empty($evaluationData['closes_at'] ?? null) ? \Illuminate\Support\Carbon::parse($evaluationData['closes_at'])->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '' }}" {{ $evaluation && ($evaluation->status !== 'draft' || ! ($evaluationData['permissions']['can_edit'] ?? false)) ? 'disabled' : '' }}></label>
                        @if (! $evaluation || ($evaluation->status === 'draft' && ($evaluationData['permissions']['can_edit'] ?? false)))<div class="flex flex-wrap gap-3 md:col-span-2"><button class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" type="submit">Simpan draft</button>@if ($evaluation)<button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand" id="evaluation-preview-open" type="button">Pratinjau</button><button class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand" id="evaluation-publish" type="button">Terbitkan</button>@endif</div>@elseif ($evaluation->status === 'published')<div class="flex flex-wrap gap-3 md:col-span-2"><button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand" id="evaluation-preview-open" type="button">Pratinjau</button><button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-navy" id="evaluation-archive" type="button">Arsipkan evaluasi</button></div>@elseif ($evaluation)<div class="md:col-span-2"><button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand" id="evaluation-preview-open" type="button">Pratinjau</button></div>@endif
                    </form>
                </section>
                <section class="rounded-xl border border-ak-line bg-ak-surface p-4 sm:p-6" aria-labelledby="questions-title">
                    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-semibold" id="questions-title">Soal</h2><p class="mt-1 text-sm text-ak-muted">Urutkan soal dengan tombol naik dan turun. Kunci jawaban hanya terlihat di ruang Guru.</p></div><button id="add-question" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand disabled:cursor-not-allowed disabled:opacity-50" type="button" {{ ! $evaluation || $evaluation->status !== 'draft' || ! ($evaluationData['permissions']['can_edit'] ?? false) ? 'disabled' : '' }}><x-icon name="plus" class="size-5" />Tambah soal</button></div>
                    <div id="evaluation-questions" class="mt-4 space-y-4" aria-live="polite"></div>
                </section>
                @if ($evaluation)
                    <dialog id="evaluation-preview" class="max-h-[90vh] w-[min(56rem,calc(100%-2rem))] overflow-y-auto rounded-xl border border-ak-line bg-ak-surface p-0 text-ak-navy shadow-xl backdrop:bg-ak-navy/50" aria-labelledby="evaluation-preview-title">
                        <div class="sticky top-0 flex items-center justify-between gap-3 border-b border-ak-line bg-ak-surface p-4 sm:px-6"><div><p class="text-xs font-semibold uppercase tracking-wide text-ak-brand">Pratinjau Guru</p><h2 id="evaluation-preview-title" class="mt-1 text-lg font-semibold">Pratinjau evaluasi</h2></div><button id="evaluation-preview-close" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-ak-line px-3 text-sm" type="button">Tutup</button></div>
                        <div id="evaluation-preview-content" class="space-y-4 p-4 sm:p-6"></div>
                    </dialog>
                @endif
            @endif
        </div>
    </main>
</div>
<script>
(() => {
    const mode = @json($mode);
    const evaluationId = @json($evaluation?->id);
    const evaluationStatus = @json($evaluation?->status);
    const initial = @json($evaluationData);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const base = @json(url('/api/teacher/evaluations'));
    const evaluationCreateUrl = @json(route('teacher.evaluations.create'));
    const evaluationEmptyIllustration = @json(asset('images/illustrations/teacher-classroom.png'));
    const loginUrl = @json(route('login'));
    const feedback = document.getElementById('evaluation-feedback');
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const showMessage = (message, isError = false) => { feedback.textContent = message; feedback.className = `rounded-lg border p-4 text-sm ${isError ? 'border-red-200 bg-red-50 text-red-900' : 'border-ak-line bg-ak-surface text-ak-navy'}`; feedback.focus?.(); };
    const request = async (url, method = 'GET', body = null, isForm = false) => {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
        if (!isForm) headers['Content-Type'] = 'application/json';
        const response = await fetch(url, { method, credentials: 'same-origin', headers, body: body === null ? undefined : (isForm ? body : JSON.stringify(body)) });
        if (response.status === 401) { window.location.assign(loginUrl); throw new Error('Sesi berakhir. Silakan masuk kembali.'); }
        let payload = null; try { payload = await response.json(); } catch (_) { throw new Error('Server mengirim respons yang tidak dapat dibaca.'); }
        if (!response.ok) throw new Error(payload?.message || 'Permintaan tidak dapat diproses.');
        return payload?.data;
    };
    if (mode === 'list') {
        const list = document.getElementById('evaluation-list');
        const pageNav = document.getElementById('evaluation-pagination');
        const search = document.getElementById('evaluation-search');
        const classFilter = document.getElementById('evaluation-class-filter');
        const statusFilter = document.getElementById('evaluation-status-filter');
        const mappingFilter = document.getElementById('evaluation-mapping-filter');
        let page = 1; let mappings = [];
        const load = async () => {
            list.setAttribute('aria-busy', 'true'); list.innerHTML = '<p class="rounded-lg bg-ak-paper p-5 text-sm">Memuat evaluasi…</p>';
            const params = new URLSearchParams({ page, per_page: '10' });
            if (search.value.trim()) params.set('search', search.value.trim());
            if (classFilter.value) params.set('class_id', classFilter.value);
            if (mappingFilter.value) params.set('class_subject_id', mappingFilter.value);
            if (statusFilter.value) params.set('status', statusFilter.value);
            try {
                const data = await request(`${base}?${params}`); mappings = data.mappings || [];
                if (classFilter.options.length === 1) [...new Map(mappings.map((m) => [m.class_id, m])).values()].forEach((m) => classFilter.add(new Option(m.class_name, m.class_id)));
                if (mappingFilter.options.length === 1) mappings.forEach((m) => mappingFilter.add(new Option(`${m.class_name} · ${m.subject_name}`, m.id)));
                list.setAttribute('aria-busy', 'false');
                list.innerHTML = data.items.length ? data.items.map((item) => `<article class="flex flex-col gap-3 border-b border-ak-line py-5 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><h3 class="font-semibold text-ak-navy">${esc(item.title || 'Draft tanpa judul')}</h3><p class="mt-1 text-sm text-ak-muted">${esc(item.class.name)} · ${esc(item.subject.name)} · ${esc(item.class.academic_year)} · ${esc(item.question_count)} soal</p><span class="mt-2 inline-flex rounded-md bg-ak-paper px-2 py-1 text-xs font-medium">${esc({draft:'Draft',published:'Diterbitkan',archived:'Diarsipkan'}[item.status])}</span></div><div class="flex flex-wrap gap-2"><a class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft" href="/guru/evaluasi/${item.id}">${item.permissions.can_edit ? 'Lanjutkan draft' : 'Lihat detail'}</a>${item.status !== 'draft' ? `<a class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" href="/guru/evaluasi/${item.id}/penilaian">Penilaian siswa</a>` : ''}</div></article>`).join('') : `<div class="grid items-center gap-6 border-y border-ak-line bg-ak-surface px-5 py-7 sm:grid-cols-[minmax(0,1fr)_minmax(10rem,0.4fr)] sm:px-8" role="status"><div><h3 class="text-lg font-semibold text-ak-navy">Belum ada evaluasi</h3><p class="mt-2 max-w-lg text-sm leading-6 text-ak-muted">Evaluasi yang dibuat pada penugasan Anda akan tampil di sini.</p><a class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${evaluationCreateUrl}">Buat evaluasi</a></div><img class="mx-auto h-auto w-full max-w-56 object-contain" src="${evaluationEmptyIllustration}" alt="" aria-hidden="true" width="355" height="355" loading="lazy"></div>`;
                const p = data.pagination; pageNav.innerHTML = `<span class="text-sm text-ak-muted">Halaman ${p.current_page} dari ${p.last_page} · ${p.total} evaluasi</span><div class="flex gap-2"><button class="min-h-11 rounded-lg border border-ak-line px-3 text-sm disabled:opacity-50" ${page <= 1 ? 'disabled' : ''} data-page="${page - 1}">Sebelumnya</button><button class="min-h-11 rounded-lg border border-ak-line px-3 text-sm disabled:opacity-50" ${page >= p.last_page ? 'disabled' : ''} data-page="${page + 1}">Berikutnya</button></div>`;
            } catch (error) { list.setAttribute('aria-busy', 'false'); list.innerHTML = `<div class="rounded-lg border border-red-200 bg-red-50 p-5 text-sm text-red-900" role="alert"><p>${esc(error.message)}</p><button class="mt-3 min-h-11 rounded-lg border border-red-300 px-3" data-retry>Ulangi</button></div>`; }
        };
        [search, classFilter, statusFilter, mappingFilter].forEach((control) => control.addEventListener(control === search ? 'input' : 'change', () => { page = 1; window.clearTimeout(load.timer); load.timer = window.setTimeout(load, control === search ? 250 : 0); }));
        pageNav.addEventListener('click', (event) => { const next = event.target.closest('[data-page]'); if (next && !next.disabled) { page = Number(next.dataset.page); load(); } });
        list.addEventListener('click', (event) => { if (event.target.closest('[data-retry]')) load(); }); load();
        return;
    }
    let current = initial;
    const form = document.getElementById('evaluation-form');
    const questionList = document.getElementById('evaluation-questions');
    const mappingSelect = document.getElementById('evaluation-mapping');
    const canEdit = initial?.permissions?.can_edit ?? evaluationId === null;
    const locked = evaluationStatus !== null && (evaluationStatus !== 'draft' || !canEdit);
    const renderQuestions = () => {
        if (!questionList) return;
        const questions = current?.questions || [];
        questionList.innerHTML = questions.length ? questions.map((question, i) => `<form class="question-editor rounded-lg border border-ak-line p-4" data-question="${question.id}" data-index="${i}"><div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-semibold">Soal ${i + 1}</h3><div class="flex gap-1"><button type="button" class="min-h-11 rounded-lg border px-3" data-move="-1" aria-label="Naikkan soal ${i+1}" ${locked || i === 0 ? 'disabled' : ''}>Naik</button><button type="button" class="min-h-11 rounded-lg border px-3" data-move="1" aria-label="Turunkan soal ${i+1}" ${locked || i === questions.length-1 ? 'disabled' : ''}>Turun</button><button type="button" class="min-h-11 rounded-lg border border-red-200 px-3 text-red-800" data-delete ${locked ? 'disabled' : ''}>Hapus</button></div></div><label class="mt-3 block text-sm font-medium">Jenis soal<select name="type" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line bg-white px-3" ${locked ? 'disabled' : ''}><option value="multiple_choice" ${question.type==='multiple_choice'?'selected':''}>Pilihan ganda</option><option value="true_false" ${question.type==='true_false'?'selected':''}>Benar / Salah</option><option value="short_answer" ${question.type==='short_answer'?'selected':''}>Jawaban singkat</option></select></label><label class="mt-3 block text-sm font-medium">Teks soal<textarea name="prompt" class="mt-1 min-h-24 w-full rounded-lg border border-ak-line p-3" maxlength="20000" ${locked ? 'disabled' : ''}>${esc(question.prompt)}</textarea></label><label class="mt-3 block text-sm font-medium">Nilai maksimum<input name="max_points" type="number" min="0.01" max="10000" step="0.01" value="${esc(question.max_points)}" class="mt-1 min-h-11 w-full rounded-lg border border-ak-line px-3" ${locked ? 'disabled' : ''}></label><fieldset class="mt-4 rounded-lg bg-ak-paper p-3" ${question.type==='short_answer'?'hidden':''}><legend class="px-1 text-sm font-medium">Pilihan dan kunci jawaban</legend><p class="mb-2 text-xs text-ak-muted">Isi satu pilihan per baris; tandai satu jawaban benar. Untuk Benar/Salah, label dikunci.</p><div class="space-y-2">${(question.options||[]).map((option,j)=>`<label class="flex items-center gap-2 text-sm"><input type="radio" name="correct-${question.id}" value="${j}" ${option.is_correct?'checked':''} ${locked?'disabled':''}><input class="min-h-11 min-w-0 flex-1 rounded-lg border border-ak-line px-3" data-option-label value="${esc(option.label)}" ${question.type==='true_false'||locked?'readonly':''} aria-label="Pilihan ${j+1}"></label>`).join('')}</div>${question.type==='multiple_choice'&&!locked?`<button class="mt-2 min-h-11 text-sm font-medium text-ak-brand" type="button" data-add-option>Tambah pilihan</button>`:''}</fieldset><label class="mt-3 block text-sm font-medium">Gambar soal<input name="image" type="file" accept="image/png,image/jpeg" class="mt-1 block min-h-11 w-full rounded-lg border border-ak-line p-2" ${locked?'disabled':''}></label>${(question.attachments||[]).map(a=>`<div class="mt-2 flex flex-wrap items-center gap-3"><img src="${esc(a.preview_url)}" alt="${esc(a.alt_text)}" class="max-h-28 max-w-40 rounded-lg object-contain"><label class="text-sm">Teks alternatif<input data-alt value="${esc(a.alt_text)}" class="ml-2 min-h-11 rounded-lg border border-ak-line px-2" ${locked?'disabled':''}></label></div>`).join('')}<button class="mt-4 min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" type="submit" ${locked?'disabled':''}>Simpan soal</button></form>`).join('') : '<div class="rounded-lg bg-ak-paper p-5 text-sm" role="status">Belum ada soal. Tambahkan soal untuk melengkapi draft.</div>';
    };
    const apiError = (e) => showMessage(e.message, true);
    questionList?.addEventListener('change', (event) => {
        if (!(event.target instanceof HTMLInputElement) || event.target.name !== 'image' || !event.target.files?.length) return;
        if (event.target.closest('.question-editor')?.querySelector('[data-alt-new]')) return;
        const label = document.createElement('label');
        label.className = 'mt-2 block text-sm font-medium';
        label.textContent = 'Deskripsi gambar untuk pembaca layar';
        const input = document.createElement('input');
        input.dataset.altNew = '';
        input.maxLength = 500;
        input.className = 'mt-1 min-h-11 w-full rounded-lg border border-ak-line px-3';
        label.append(input);
        event.target.after(label);
        input.focus();
    });
    const scheduleData = () => ({ title: document.getElementById('evaluation-title').value.trim() || null, instructions: document.getElementById('evaluation-instructions').value || null, opens_at: document.getElementById('evaluation-opens').value || null, closes_at: document.getElementById('evaluation-closes').value || null });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            if (!evaluationId) {
                const payload = { ...scheduleData(), class_subject_id: Number(mappingSelect.value) };
                current = await request(base, 'POST', payload); showMessage('Draft tersimpan. Anda dapat menyusun soal sekarang.'); window.location.assign(`/guru/evaluasi/${current.id}`);
            } else { current = await request(`${base}/${evaluationId}`, 'PATCH', scheduleData()); showMessage('Draft berhasil disimpan.'); }
        } catch (error) { apiError(error); }
    });
    document.getElementById('add-question')?.addEventListener('click', async () => {
        try { current.questions.push(await request(`${base}/${evaluationId}/questions`, 'POST', { type: 'multiple_choice', prompt: '', max_points: null, options: [{label:'Pilihan 1',is_correct:false},{label:'Pilihan 2',is_correct:false}] })); renderQuestions(); }
        catch (error) { apiError(error); }
    });
    questionList?.addEventListener('submit', async (event) => {
        if (!event.target.matches('.question-editor')) return; event.preventDefault();
        const formEl = event.target; const q = current.questions.find((item) => String(item.id) === formEl.dataset.question);
        const labels = [...formEl.querySelectorAll('[data-option-label]')]; const correct = formEl.querySelector(`input[name="correct-${q.id}"]:checked`);
        const type = formEl.elements.type.value;
        const payload = { type, prompt: formEl.elements.prompt.value, max_points: formEl.elements.max_points.value || null, confirm_type_change: q.type !== type && type === 'short_answer', options: type === 'short_answer' ? [] : labels.map((input, index) => ({ label: type === 'true_false' ? ['Benar','Salah'][index] : input.value, is_correct: Number(correct?.value) === index })) };
        try {
            const saved = await request(`${base}/${evaluationId}/questions/${q.id}`, 'PATCH', payload);
            const file = formEl.elements.image.files[0];
            if (file) { const data = new FormData(); data.append('file', file); data.append('alt_text', formEl.querySelector('[data-alt-new]')?.value || window.prompt('Tulis deskripsi gambar untuk pembaca layar:') || ''); await request(`${base}/${evaluationId}/questions/${q.id}/attachments`, 'POST', data, true); }
            const alt = formEl.querySelector('[data-alt]'); if (alt && alt.value !== q.attachments?.[0]?.alt_text) await request(`${base}/${evaluationId}/questions/${q.id}/attachments/${q.attachments[0].id}`, 'PATCH', { alt_text: alt.value });
            current = await request(`${base}/${evaluationId}`); renderQuestions(); showMessage('Perubahan soal tersimpan.');
        } catch (error) { apiError(error); }
    });
    questionList?.addEventListener('click', async (event) => {
        const formEl = event.target.closest('.question-editor'); if (!formEl) return;
        const question = current.questions.find((item) => String(item.id) === formEl.dataset.question);
        try {
            if (event.target.closest('[data-delete]') && window.confirm('Hapus soal ini dari draft?')) { await request(`${base}/${evaluationId}/questions/${question.id}`, 'DELETE'); current = await request(`${base}/${evaluationId}`); renderQuestions(); }
            if (event.target.closest('[data-add-option]')) { const container = formEl.querySelector('fieldset .space-y-2'); const index = container.children.length; const row = document.createElement('label'); row.className = 'flex items-center gap-2 text-sm'; row.innerHTML = `<input type="radio" name="correct-${question.id}" value="${index}"><input class="min-h-11 min-w-0 flex-1 rounded-lg border border-ak-line px-3" data-option-label aria-label="Pilihan ${index+1}">`; container.append(row); }
            const move = event.target.closest('[data-move]')?.dataset.move;
            if (move) { const ids = current.questions.map((item) => item.id); const from = ids.indexOf(question.id); const to = from + Number(move); [ids[from], ids[to]] = [ids[to], ids[from]]; current = await request(`${base}/${evaluationId}/questions/reorder`, 'PATCH', { question_ids: ids }); renderQuestions(); }
        } catch (error) { apiError(error); }
    });
    document.getElementById('evaluation-publish')?.addEventListener('click', async () => { if (!window.confirm('Terbitkan evaluasi? Setelah diterbitkan, isi dan jadwal tidak dapat diubah.')) return; try { await request(`${base}/${evaluationId}/publish`, 'POST', {}); showMessage('Evaluasi telah diterbitkan.'); window.location.reload(); } catch (error) { apiError(error); } });
    document.getElementById('evaluation-archive')?.addEventListener('click', async () => { if (!window.confirm('Arsipkan evaluasi ini? Riwayat tetap dipertahankan.')) return; try { await request(`${base}/${evaluationId}/archive`, 'POST', {}); window.location.reload(); } catch (error) { apiError(error); } });
    const previewDialog = document.getElementById('evaluation-preview');
    const previewContent = document.getElementById('evaluation-preview-content');
    const formatPreviewSchedule = (value) => value
        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(value)) + ' WIB'
        : 'Belum ditentukan';
    const renderPreview = (data) => {
        const scheduleValue = (localValue, utcValue) => localValue ? `${localValue.replace('T', ' ')} WIB` : formatPreviewSchedule(utcValue);
        const questions = (data.questions || []).map((question, index) => {
            const controls = question.type === 'short_answer'
                ? '<textarea class="mt-3 min-h-24 w-full rounded-lg border border-ak-line bg-ak-paper p-3" aria-label="Jawaban singkat pratinjau" disabled></textarea>'
                : `<fieldset class="mt-3 space-y-2"><legend class="text-sm font-medium">Pilih satu jawaban</legend>${(question.options || []).map((option, optionIndex) => `<label class="flex min-h-11 items-center gap-3 rounded-lg border border-ak-line px-3"><input type="radio" name="preview-${question.id}" disabled><span>${esc(option.label || `Pilihan ${optionIndex + 1}`)}</span></label>`).join('')}</fieldset>`;
            const images = (question.attachments || []).map((attachment) => `<figure class="mt-3"><img src="${esc(attachment.preview_url)}" alt="${esc(attachment.alt_text)}" class="max-h-72 max-w-full rounded-lg border border-ak-line object-contain"><figcaption class="mt-1 text-xs text-ak-muted">Teks alternatif: ${esc(attachment.alt_text)}</figcaption></figure>`).join('');
            return `<article class="rounded-xl border border-ak-line p-4"><div class="flex flex-wrap items-start justify-between gap-2"><h3 class="font-semibold">Soal ${index + 1}</h3><span class="text-sm text-ak-muted">${esc(question.max_points || '0.00')} poin</span></div><p class="mt-3 whitespace-pre-wrap">${esc(question.prompt || 'Teks soal belum diisi')}</p>${images}${controls}</article>`;
        }).join('');
        previewContent.innerHTML = `<section class="rounded-lg bg-ak-paper p-4"><h3 class="text-xl font-semibold">${esc(document.getElementById('evaluation-title')?.value || data.title || 'Evaluasi tanpa judul')}</h3><p class="mt-2 text-sm">${esc(data.class?.name || 'Kelas belum tersedia')} · ${esc(data.subject?.name || 'Mata pelajaran belum tersedia')} · ${esc(data.class?.academic_year || '')}</p><p class="mt-2 text-sm">Jadwal: ${esc(scheduleValue(document.getElementById('evaluation-opens')?.value, data.opens_at))} – ${esc(scheduleValue(document.getElementById('evaluation-closes')?.value, data.closes_at))}</p><p class="mt-3 whitespace-pre-wrap text-sm">${esc(document.getElementById('evaluation-instructions')?.value || data.instructions || 'Tidak ada petunjuk.')}</p></section><p class="rounded-lg border border-ak-line px-3 py-2 text-sm" role="note">Pratinjau Guru. Kontrol jawaban hanya tampilan dan tidak membuat attempt atau menyimpan jawaban.</p><section class="space-y-3" aria-label="Urutan soal">${questions || '<p class="rounded-lg bg-ak-paper p-4 text-sm">Belum ada soal untuk ditampilkan.</p>'}</section><p class="text-right text-sm font-semibold">Total nilai maksimum: ${esc(data.maximum_points || '0.00')} poin</p>`;
    };
    document.getElementById('evaluation-preview-open')?.addEventListener('click', async () => {
        try {
            const data = await request(`${base}/${evaluationId}`);
            renderPreview(data);
            previewDialog.showModal();
        } catch (error) { apiError(error); }
    });
    document.getElementById('evaluation-preview-close')?.addEventListener('click', () => previewDialog.close());
    previewDialog?.addEventListener('click', (event) => { if (event.target === previewDialog) previewDialog.close(); });
    renderQuestions();
})();
</script>
</body>
</html>
