<x-student.layout
    title="Detail Evaluasi"
    active-page="evaluations"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
    :scripts="['resources/js/student-evaluations.js']"
>
    <div class="border-b border-ak-line bg-ak-paper">
        <div class="mx-auto w-full max-w-6xl px-4 py-4 sm:px-7 lg:px-10">
            <a class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.evaluations') }}">
                <x-icon name="arrow-left" class="size-4" /><span>Kembali ke evaluasi</span>
            </a>
        </div>
    </div>

    <div
        id="student-evaluations"
        data-mode="detail"
        data-evaluation-id="{{ $evaluationId }}"
        data-endpoint="{{ url('/api/student/evaluations/'.$evaluationId) }}"
        data-attempt-url="{{ url('/evaluasi/'.$evaluationId.'/pengerjaan') }}"
        data-result-url="{{ url('/evaluasi/'.$evaluationId.'/hasil') }}"
        data-login-url="{{ route('login') }}"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10">
            <div class="border-y border-ak-line py-10 text-sm text-ak-muted">Memuat detail evaluasi…</div>
        </div>
    </div>
</x-student.layout>
