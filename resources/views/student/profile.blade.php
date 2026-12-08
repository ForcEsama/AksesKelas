<x-student.layout
    title="Profil Saya"
    active-page="profile"
    :student-name="$studentName"
    :accessibility-preferences="$studentAccessibilityPreferences"
>
    <x-student.page-header
        number="08"
        kicker="Akun siswa"
        title="Profil saya"
        description="Perbarui nama tampilan atau kata sandi akun Anda. Email dan penugasan kelas dikelola oleh administrator sekolah."
    />

    <div class="mx-auto w-full max-w-4xl space-y-10 px-4 py-10 sm:px-7 lg:px-10 lg:py-12">
        <div id="student-profile-meta" class="border-l-2 border-ak-brand pl-5 text-sm text-ak-muted" role="status" aria-live="polite">Memuat profil…</div>

        <form id="student-profile-form" class="space-y-6 border-t border-ak-line pt-8" data-endpoint="{{ url('/api/student/profile') }}" novalidate>
            <p id="profile-feedback" class="hidden border-l-2 border-ak-brand bg-ak-paper p-4 text-sm text-ak-navy" role="status" aria-live="polite"></p>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="profile-name">Nama lengkap</label>
                <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy" id="profile-name" name="name" type="text" maxlength="120" required>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ak-navy" for="profile-email">Email akun</label>
                <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-paper px-3.5 text-sm text-ak-muted" id="profile-email" type="email" disabled>
            </div>

            <fieldset class="space-y-4 border-t border-ak-line pt-6">
                <legend class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Ubah kata sandi (opsional)</legend>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ak-navy" for="current-password">Kata sandi saat ini</label>
                    <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy" id="current-password" name="current_password" type="password" autocomplete="current-password">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ak-navy" for="new-password">Kata sandi baru</label>
                        <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy" id="new-password" name="new_password" type="password" minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ak-navy" for="new-password-confirm">Konfirmasi kata sandi baru</label>
                        <input class="min-h-12 w-full rounded-lg border border-ak-line bg-ak-surface px-3.5 text-sm text-ak-navy" id="new-password-confirm" name="new_password_confirmation" type="password" minlength="8" autocomplete="new-password">
                    </div>
                </div>
            </fieldset>

            <div class="flex justify-end border-t border-ak-line pt-6">
                <button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-5 text-sm font-semibold text-white hover:bg-ak-brand-dark disabled:opacity-60" id="profile-save-btn" type="submit">Simpan profil</button>
            </div>
        </form>
    </div>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const form = document.getElementById('student-profile-form');
            const meta = document.getElementById('student-profile-meta');
            const feedback = document.getElementById('profile-feedback');
            const saveBtn = document.getElementById('profile-save-btn');
            if (!form || !meta) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const showFeedback = (msg, isError = false) => {
                feedback.textContent = msg;
                feedback.className = `border-l-2 p-4 text-sm ${isError ? 'border-red-600 bg-red-50 text-red-900' : 'border-ak-brand bg-ak-paper text-ak-navy'}`;
                feedback.classList.remove('hidden');
            };

            const load = async () => {
                try {
                    const res = await fetch(form.dataset.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) throw new Error('Profil belum dapat dimuat.');
                    const json = await res.json();
                    const d = json.data || {};
                    document.getElementById('profile-name').value = d.name || '';
                    document.getElementById('profile-email').value = d.email || '';
                    meta.innerHTML = `<p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Informasi sekolah</p><p class="mt-1 text-base font-semibold text-ak-navy">${d.class_name ? 'Kelas ' + d.class_name : 'Belum ada kelas aktif'}</p><p class="mt-0.5 text-sm text-ak-muted">${d.school_name || 'Sekolah belum tersedia'}${d.academic_year ? ' · Tahun ajaran ' + d.academic_year : ''}</p>`;
                } catch (err) {
                    meta.textContent = err.message;
                }
            };

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                saveBtn.disabled = true;
                saveBtn.textContent = 'Menyimpan…';
                const payload = {
                    name: document.getElementById('profile-name').value.trim(),
                    current_password: document.getElementById('current-password').value || null,
                    new_password: document.getElementById('new-password').value || null,
                    new_password_confirmation: document.getElementById('new-password-confirm').value || null,
                };
                try {
                    const res = await fetch(form.dataset.endpoint, {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify(payload),
                    });
                    const body = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(body.message || 'Gagal menyimpan profil.');
                    document.getElementById('current-password').value = '';
                    document.getElementById('new-password').value = '';
                    document.getElementById('new-password-confirm').value = '';
                    showFeedback(body.message || 'Profil berhasil diperbarui.');
                } catch (err) {
                    showFeedback(err.message, true);
                } finally {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Simpan profil';
                }
            });

            load();
        })();
        </script>
    </x-slot:bodyEnd>
</x-student.layout>
