<x-teacher.layout
    title="Kelas yang Diampu"
    :teacher-name="$teacher->name"
    :back-href="route('teacher.dashboard')"
    back-label="Ruang Guru"
    :material-intent="$materialIntent ?? null"
>
    <x-teacher.page-header
        :eyebrow="$materialIntent ? '02 / Materi' : '02 / Kelas Saya'"
        :title="match ($materialIntent) { 'create' => 'Pilih Kelas untuk Membuat Materi', 'draft' => 'Draf Materi', 'published' => 'Materi Terbit', 'materials' => 'Semua Materi', default => 'Kelas yang Diampu' }"
        :subtitle="$materialIntent ? 'Pilih kelas yang ditugaskan kepada Anda untuk melanjutkan.' : 'Kelas aktif yang ditugaskan kepada Anda pada tahun ajaran berjalan.'"
    >
        <x-slot:actions>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:border-ak-brand hover:bg-ak-brand-soft hover:text-ak-brand" href="{{ route('teacher.dashboard') }}">
                <x-icon name="arrow-left" class="size-4" />
                <span>Kembali ke Ruang Guru</span>
            </a>
        </x-slot:actions>
    </x-teacher.page-header>

    <div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-7 lg:px-10 lg:py-12" data-material-intent="{{ $materialIntent ?? '' }}">
        <section class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" aria-labelledby="teacher-classes-title">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">01 / Penugasan</p>
                <h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy" id="teacher-classes-title">Daftar kelas</h2>
                <p class="mt-2 text-sm leading-6 text-ak-muted">Informasi diambil dari penugasan aktif Anda.</p>
            </div>
            <div id="teacher-classes-state" class="min-w-0 border-y border-ak-line py-2" role="status" aria-live="polite" aria-busy="true">
                <p class="py-6 text-sm text-ak-muted"><span class="mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand align-[-3px] motion-reduce:animate-none" aria-hidden="true"></span>Memuat kelas…</p>
            </div>
        </section>
    </div>

    <x-slot:bodyEnd>
<script>
(() => {
    const state = document.getElementById('teacher-classes-state');
    const endpoint = @json(url('/api/teacher/classes'));
    const materialsPageBase = @json(url('/guru/kelas'));
    const loginUrl = @json(route('login'));
    const materialIntent = @json($materialIntent);
    const icon = '<svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#lucide-school"></use></svg>';
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);

    const renderClasses = (classes) => {
        state.setAttribute('aria-busy', 'false');
        if (!classes.length) {
            state.innerHTML = `<div class="rounded-lg bg-ak-paper p-6 text-center sm:p-8">${icon}<h3 class="mt-3 font-semibold text-ak-navy">Belum ada kelas aktif</h3><p class="mt-2 text-sm leading-6 text-ak-muted">Kelas akan tampil di sini setelah penugasan aktif tersedia.</p></div>`;
            return;
        }

        state.innerHTML = `<ul class="divide-y divide-ak-line">${classes.map((classroom) => {
            const details = [classroom.school?.name, classroom.academic_year].filter(Boolean).map(escapeHtml);
            const classMaterialsUrl = `${materialsPageBase}/${encodeURIComponent(classroom.id)}/materi`;
            const materialsUrl = materialIntent === 'create'
                ? `${classMaterialsUrl}/buat`
                : `${classMaterialsUrl}${materialIntent === 'draft' ? '?status=draft' : materialIntent === 'published' ? '?status=published' : ''}`;
            const actionLabel = materialIntent === 'create' ? 'Buat materi' : materialIntent === 'draft' ? 'Lihat draf' : materialIntent === 'published' ? 'Lihat materi terbit' : 'Lihat materi';
            return `<li><a class="flex min-h-16 min-w-0 items-start gap-4 rounded-lg py-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand hover:bg-ak-paper" href="${escapeHtml(materialsUrl)}"><span class="grid size-11 shrink-0 place-items-center rounded-lg bg-ak-brand-soft text-ak-brand">${icon}</span><div class="min-w-0 flex-1"><h3 class="break-words font-medium text-ak-navy">${escapeHtml(classroom.name || 'Nama kelas belum tersedia')}</h3>${details.length ? `<p class="mt-1 break-words text-sm text-ak-muted">${details.join(' · ')}</p>` : ''}<span class="mt-2 inline-flex min-h-9 items-center gap-1 text-sm font-semibold text-ak-brand">${actionLabel} <span aria-hidden="true">→</span></span></div><span class="shrink-0 rounded-md bg-ak-teal-soft px-2.5 py-1 text-xs font-medium text-ak-teal-dark">Aktif</span></a></li>`;
        }).join('')}</ul>`;
    };

    const showError = (message, link = '') => {
        state.setAttribute('aria-busy', 'false');
        state.setAttribute('role', 'alert');
        state.innerHTML = `<div class="rounded-lg border border-red-200 bg-white p-5"><h3 class="font-semibold text-ak-navy">Kelas belum dapat dimuat</h3><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(message)}</p><div class="mt-4 flex flex-wrap gap-3"><button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" type="button" data-retry>Coba lagi</button>${link}</div></div>`;
    };

    const loadClasses = async () => {
        state.setAttribute('role', 'status');
        state.setAttribute('aria-busy', 'true');
        state.innerHTML = '<p class="text-sm text-ak-muted"><span class="mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand align-[-3px] motion-reduce:animate-none" aria-hidden="true"></span>Memuat kelas…</p>';
        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            let body;
            try { body = await response.json(); } catch (_) { throw new Error('Respons server tidak dapat dibaca. Coba lagi.'); }
            if (response.status === 401) {
                showError('Sesi Anda telah berakhir. Silakan masuk kembali.', `<a class="inline-flex min-h-11 items-center px-3 text-sm font-semibold text-ak-brand" href="${escapeHtml(loginUrl)}">Masuk kembali</a>`);
                return;
            }
            if (response.status === 403) {
                showError(body.message || 'Akun ini tidak memiliki akses Guru atau sedang tidak aktif.');
                return;
            }
            if (!response.ok) throw new Error(response.status >= 500 ? 'Server sedang mengalami kendala. Coba lagi beberapa saat.' : (body.message || 'Permintaan tidak dapat diproses.'));
            renderClasses(Array.isArray(body.data) ? body.data : []);
        } catch (error) {
            showError(error.message || 'Koneksi terganggu. Periksa jaringan lalu coba lagi.');
        }
    };

    state.addEventListener('click', (event) => {
        if (event.target.closest('[data-retry]')) loadClasses();
    });
    loadClasses();
})();
</script>
    </x-slot:bodyEnd>
</x-teacher.layout>
