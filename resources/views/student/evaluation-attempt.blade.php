<x-student.layout
    title="Mengerjakan Evaluasi"
    active-page="evaluations"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
    :scripts="['resources/js/student-evaluations.js']"
>
    <div
        id="student-evaluations"
        data-mode="attempt"
        data-evaluation-id="{{ $evaluationId }}"
        data-endpoint="{{ url('/api/student/evaluations/'.$evaluationId.'/attempt') }}"
        data-detail-url="{{ url('/evaluasi/'.$evaluationId) }}"
        data-list-url="{{ route('student.evaluations') }}"
        data-login-url="{{ route('login') }}"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="mx-auto w-full max-w-5xl px-4 py-12 sm:px-7 lg:px-10">
            <div class="border-y border-ak-line py-10 text-sm text-ak-muted">Memuat percobaan evaluasi…</div>
        </div>
    </div>
</x-student.layout>
