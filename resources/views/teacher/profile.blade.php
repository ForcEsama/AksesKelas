<x-teacher.layout title="Profil Guru" :teacher-name="$teacherName">
    <x-teacher.page-header
        number="06"
        kicker="Akun & penugasan"
        title="Profil Guru"
        description="Informasi identitas akun guru, penugasan kelas aktif, serta pembaruan kata sandi."
    />

    <section class="mx-auto grid w-full max-w-7xl gap-8 px-4 py-10 sm:px-7 sm:py-12 lg:grid-cols-12 lg:px-10">
        <div class="space-y-6 lg:col-span-6">
            <article class="ak-surface-elevated rounded-2xl border border-ak-line p-6 sm:p-8" aria-labelledby="teacher-identity-title">
                <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">06.1 / Identitas Guru</p>
                <h2 class="mt-2 text-xl font-semibold text-ak-navy" id="teacher-identity-title">Informasi akun</h2>
                <div class="mt-5" id="teacher-profile-card" role="status" aria-live="polite" aria-busy="true">
                    <p class="text-sm text-ak-muted">Memuat profil guru…</p>
                </div>
            </article>
        </div>

        <div class="lg:col-span-6">
            <article class="ak-surface-elevated rounded-2xl border border-ak-line p-6 sm:p-8" aria-labelledby="teacher-password-title">
                <p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">06.2 / Keamanan</p>
                <h2 class="mt-2 text-xl font-semibold text-ak-navy" id="teacher-password-title">Ubah kata sandi</h2>
                <p class="mt-1.5 text-sm text-ak-muted">Gunakan kata sandi minimal 8 karakter untuk menjaga keamanan akun.</p>

                <div class="mt-4 hidden rounded-xl border px-4 py-3 text-sm" id="teacher-password-feedback" role="status" aria-live="polite"></div>

                <form class="mt-6 grid gap-4" id="teacher-password-form">
                    <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="teacher-current-password">
                        <span>Kata sandi saat ini</span>
                        <input class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-3.5 text-sm font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-ak-brand" id="teacher-current-password" name="current_password" type="password" autocomplete="current-password" required>
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="teacher-new-password">
                        <span>Kata sandi baru</span>
                        <input class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-3.5 text-sm font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-ak-brand" id="teacher-new-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    </label>
                    <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="teacher-new-password-confirm">
                        <span>Konfirmasi kata sandi baru</span>
                        <input class="min-h-11 rounded-xl border border-ak-line bg-ak-surface px-3.5 text-sm font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-ak-brand" id="teacher-new-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                    </label>
                    <div class="pt-2">
                        <button class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ak-brand px-5 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark disabled:opacity-60" id="teacher-password-submit" type="submit">Simpan kata sandi baru</button>
                    </div>
                </form>
            </article>
        </div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const profileUrl = @json(url('/api/teacher/profile'));
            const passwordUrl = @json(url('/api/teacher/profile/password'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const cardEl = document.getElementById('teacher-profile-card');
            const form = document.getElementById('teacher-password-form');
            const feedback = document.getElementById('teacher-password-feedback');
            const submitBtn = document.getElementById('teacher-password-submit');

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const loadProfile = async () => {
                cardEl.setAttribute('aria-busy', 'true');
                try {
                    const response = await fetch(profileUrl, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();
                    if (!response.ok) {
                        throw new Error(payload?.message || 'Gagal memuat profil.');
                    }
                    const data = payload?.data || {};
                    const classes = Array.isArray(data.assigned_classes) ? data.assigned_classes : [];
                    const classListHtml = classes.length > 0
                        ? classes.map((item) => `<span class="rounded-lg border border-ak-line bg-ak-paper px-3 py-1.5 text-xs font-semibold text-ak-navy">${escapeHtml(item.name)}</span>`).join('')
                        : '<span class="text-sm text-ak-muted">Belum ada kelas aktif yang diampu.</span>';

                    cardEl.innerHTML = `
                        <dl class="divide-y divide-ak-line border-t border-ak-line text-sm">
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                                <dt class="text-ak-muted">Nama lengkap</dt>
                                <dd class="font-semibold text-ak-navy">${escapeHtml(data.name)}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                                <dt class="text-ak-muted">Email</dt>
                                <dd class="font-semibold text-ak-navy">${escapeHtml(data.email)}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                                <dt class="text-ak-muted">Sekolah</dt>
                                <dd class="font-semibold text-ak-navy">${escapeHtml(data.school_name || 'Belum tersedia')}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                                <dt class="text-ak-muted">Tahun ajaran aktif</dt>
                                <dd class="font-semibold tabular-nums text-ak-navy">${escapeHtml(data.academic_year || 'Belum tersedia')}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                                <dt class="text-ak-muted">Total siswa diampu</dt>
                                <dd class="font-semibold tabular-nums text-ak-navy">${escapeHtml(data.students_in_classes ?? 0)} siswa</dd>
                            </div>
                        </dl>
                        <div class="mt-5 border-t border-ak-line pt-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Kelas yang diampu</p>
                            <div class="mt-2.5 flex flex-wrap gap-2">${classListHtml}</div>
                        </div>
                    `;
                } catch (error) {
                    cardEl.innerHTML = `<p class="text-sm text-red-700">${escapeHtml(error.message || 'Gagal memuat profil.')}</p>`;
                } finally {
                    cardEl.setAttribute('aria-busy', 'false');
                }
            };

            const showFeedback = (type, message) => {
                if (!feedback) return;
                feedback.className = type === 'success'
                    ? 'mt-4 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900'
                    : 'mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900';
                feedback.textContent = message;
            };

            form?.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!submitBtn) return;
                submitBtn.disabled = true;
                try {
                    const formData = new FormData(form);
                    const response = await fetch(passwordUrl, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            current_password: formData.get('current_password'),
                            password: formData.get('password'),
                            password_confirmation: formData.get('password_confirmation'),
                        }),
                    });
                    const payload = await response.json();
                    if (!response.ok) {
                        const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                        throw new Error(firstError || payload?.message || 'Gagal memperbarui kata sandi.');
                    }
                    form.reset();
                    showFeedback('success', payload?.message || 'Kata sandi berhasil diperbarui.');
                } catch (error) {
                    showFeedback('error', error.message || 'Gagal memperbarui kata sandi.');
                } finally {
                    submitBtn.disabled = false;
                }
            });

            loadProfile();
        })();
        </script>
    </x-slot:bodyEnd>
</x-teacher.layout>
