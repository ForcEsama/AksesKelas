<x-teacher.layout title="Studio Konten Inklusif" :teacher-name="$teacher->name" :back-href="route('teacher.classes')" back-label="Kelas yang diampu">
    <x-teacher.page-header eyebrow="Studio Guru" title="Studio Konten Inklusif" subtitle="Siapkan draft, periksa keterbacaan, dan tinjau versi sederhana sebelum disetujui." />
    <div class="mx-auto w-full max-w-6xl space-y-8 px-4 py-8 sm:px-7 lg:px-10">
        <p class="max-w-3xl border-l-2 border-ak-brand bg-ak-paper px-5 py-4 text-sm leading-6 text-ak-navy">AI adalah opsional. Materi asli tetap dipertahankan. Setiap permintaan eksternal memerlukan persetujuan Guru, dan hasil baru dapat dilihat Siswa setelah disetujui serta materi dipublikasikan.</p>
        <section aria-labelledby="studio-mappings-title">
            <h2 id="studio-mappings-title" class="mb-4 text-xl font-semibold text-ak-navy">Kelas dan mata pelajaran yang ditugaskan</h2>
            @if ($mappings->isEmpty())
                <p class="border border-ak-line bg-ak-surface p-5 text-sm text-ak-muted">Belum ada penugasan kelas dan mata pelajaran aktif pada tahun ajaran berjalan.</p>
            @else
                <ul class="divide-y divide-ak-line border-y border-ak-line">
                    @foreach ($mappings as $mapping)
                        <li class="flex flex-col gap-3 py-5 sm:flex-row sm:items-center sm:justify-between">
                            <div><h3 class="font-semibold text-ak-navy">{{ $mapping->classroom?->name ?? 'Kelas' }} · {{ $mapping->subject?->name ?? 'Mata pelajaran' }}</h3><p class="mt-1 text-sm text-ak-muted">{{ $mapping->classroom?->academic_year ?? 'Tahun ajaran berjalan' }}</p></div>
                            <div class="flex flex-wrap gap-2">
                                <a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-ak-line px-4 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="{{ route('teacher.materials', ['classId' => $mapping->class_id, 'class_subject_id' => $mapping->id]) }}">Buka materi</a>
                                <a class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark" href="{{ route('teacher.materials.create', ['classId' => $mapping->class_id, 'class_subject_id' => $mapping->id]) }}">Buat draft</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <p class="text-xs leading-5 text-ak-muted">Pemeriksaan otomatis memberi petunjuk, bukan sertifikasi kepatuhan WCAG. Mohon tetap tinjau konten, alternatif media, dan konteks pembelajaran secara manual.</p>
    </div>
</x-teacher.layout>
