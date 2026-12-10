<x-student.layout title="Rekomendasi Belajar" active-page="recommendations" :accessibility-preferences="$studentAccessibilityPreferences" :scripts="['resources/js/student-recommendations.js']">
    <main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-7 lg:px-10 lg:py-12">
        <header class="grid gap-5 border-b border-ak-line pb-7 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">Ruang belajar / Materi berikutnya</p>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight text-ak-navy sm:text-4xl">Rekomendasi belajar</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-ak-muted">Urutan ini memakai materi kelas aktif, progres, dan bookmark Anda. Rekomendasi bersifat saran; Anda tetap bebas memilih materi lain.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <label class="grid gap-1 text-sm font-medium text-ak-navy" for="recommendation-subject">Mata pelajaran
                    <select id="recommendation-subject" class="min-h-11 min-w-48 rounded-lg border border-ak-line bg-ak-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand">
                        <option value="">Semua mata pelajaran</option>
                    </select>
                </label>
                <button class="mt-auto inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-refresh>Perbarui</button>
            </div>
        </header>
        <div id="student-recommendations-page" class="mt-8 space-y-10" data-endpoint="{{ url('/api/student/recommendations') }}" data-detail-url="{{ url('/materi') }}" aria-live="polite" aria-busy="true">
            <p class="border-y border-ak-line py-8 text-sm text-ak-muted">Memuat rekomendasi belajar…</p>
        </div>
    </main>
</x-student.layout>
