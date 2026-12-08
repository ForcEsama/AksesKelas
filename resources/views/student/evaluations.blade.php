<x-student.layout
    title="Tugas & Evaluasi"
    active-page="evaluations"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
    :scripts="['resources/js/student-evaluations.js']"
>
    <x-student.page-header
        number="04"
        kicker="Ruang belajar"
        title="Tugas & Evaluasi"
        description="Lihat jadwal, lanjutkan jawaban tersimpan, dan kirim evaluasi dari kelas aktif Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-12 sm:px-7 sm:py-16 lg:px-10">
        <div class="mb-8 flex flex-col gap-5 border-b border-ak-line pb-8 sm:flex-row sm:items-end sm:justify-between" aria-label="Filter evaluasi">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">04.1 / Daftar evaluasi</p>
                <p class="mt-2 text-base font-medium text-ak-navy" id="evaluation-summary" aria-live="polite">Memuat evaluasi…</p>
            </div>
            <label class="grid w-full gap-1.5 text-sm font-semibold text-ak-navy sm:max-w-xs" for="evaluation-status">Status
                <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 text-sm font-normal text-ak-ink" id="evaluation-status">
                    <option value="">Semua status</option>
                    <option value="upcoming">Akan datang</option>
                    <option value="available">Bisa dikerjakan</option>
                    <option value="in_progress">Sedang dikerjakan</option>
                    <option value="submitted">Sudah dikirim</option>
                    <option value="closed">Waktu berakhir</option>
                    <option value="expired">Percobaan kedaluwarsa</option>
                    <option value="archived">Diarsipkan</option>
                </select>
            </label>
        </div>

        <div
            id="student-evaluations"
            data-mode="list"
            data-endpoint="{{ url('/api/student/evaluations') }}"
            data-detail-base="{{ url('/evaluasi') }}"
            data-result-base="{{ url('/evaluasi') }}"
            data-login-url="{{ route('login') }}"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="border-b border-ak-line py-10 text-sm text-ak-muted">Memuat daftar evaluasi…</div>
        </div>
    </section>
</x-student.layout>
