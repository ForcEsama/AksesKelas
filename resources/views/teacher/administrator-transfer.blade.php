<x-teacher.layout title="Permintaan Pengalihan Administrator" :teacher-name="$teacherName">
    <x-teacher.page-header
        number="06"
        kicker="Keamanan akun"
        title="Permintaan Pengalihan Administrator"
        description="Tinjau undangan yang ditujukan kepada akun Guru Anda. Role tidak berubah sebelum MFA aktif, penerimaan, dan konfirmasi akhir Administrator."
    />

    <section class="mx-auto w-full max-w-4xl space-y-5 px-4 py-8 sm:px-7 lg:px-10" aria-labelledby="transfer-heading">
        <h2 class="sr-only" id="transfer-heading">Undangan pengalihan administrator</h2>
        <div id="teacher-transfer-status" class="rounded-xl border border-ak-line bg-ak-surface p-5 text-sm text-ak-muted" role="status" aria-live="polite" aria-busy="true">Memuat permintaan…</div>
        <div id="teacher-transfer-security" class="space-y-4"></div>
    </section>

    <x-slot:bodyEnd>
        <script>
        (() => {
            const endpoint = @json(url('/api/teacher/administrator-transfers'));
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const status = document.getElementById('teacher-transfer-status');
            const security = document.getElementById('teacher-transfer-security');
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

            async function request(url, method = 'GET', body = null) {
                const response = await fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body ? { 'Content-Type': 'application/json' } : {}) },
                    body: body ? JSON.stringify(body) : undefined,
                });
                const payload = await response.json().catch(() => ({}));
                if (response.status === 401) { window.location.assign('/login'); throw new Error('Sesi berakhir. Silakan masuk kembali.'); }
                if (!response.ok) throw new Error(payload.message || `Permintaan gagal (${response.status}).`);
                return payload.data;
            }

            function render(items) {
                status.setAttribute('aria-busy', 'false');
                if (!items.length) {
                    status.textContent = 'Tidak ada permintaan pengalihan yang ditujukan kepada akun ini.';
                    security.replaceChildren();
                    return;
                }
                status.textContent = `${items.length} permintaan pengalihan tersedia.`;
                security.innerHTML = items.map((item) => `<article class="rounded-xl border border-ak-line bg-ak-surface p-5 sm:p-6" data-transfer="${Number(item.id)}"><p class="text-xs font-semibold uppercase tracking-wide text-ak-muted">Undangan dari Administrator</p><h3 class="mt-2 text-lg font-semibold text-ak-navy">${escapeHtml(item.school || 'Sekolah yang sama')}</h3><p class="mt-2 text-sm text-ak-muted">Status: ${escapeHtml(item.status)} · Berlaku sampai ${escapeHtml(item.expires_at)}</p><p class="mt-3 text-sm">Alasan: ${escapeHtml(item.reason)}</p><div class="mt-4 flex flex-wrap gap-3">${item.mfa_ready ? '' : `<button class="min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" type="button" data-action="enroll">Siapkan MFA</button>`}${item.mfa_ready ? `<button class="min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white" type="button" data-action="accept">Terima undangan</button>` : ''}</div><div class="mt-4" data-transfer-result aria-live="polite"></div></article>`).join('');
            }

            async function load() {
                status.setAttribute('aria-busy', 'true');
                try { const data = await request(endpoint); render(Array.isArray(data) ? data : Array.isArray(data.items) ? data.items : []); }
                catch (error) { status.setAttribute('aria-busy', 'false'); status.textContent = error.message; }
            }

            function promptCredentials({ includeCode = false } = {}) {
                const password = window.prompt('Masukkan kata sandi Guru. Kata sandi tidak akan disimpan.');
                if (!password) return null;
                const code = includeCode ? window.prompt('Masukkan kode authenticator terbaru.') : null;
                if (includeCode && !code) return null;
                return { password, ...(includeCode ? { code } : {}) };
            }

            security.addEventListener('click', async (event) => {
                const button = event.target.closest('[data-action]');
                if (!button) return;
                const card = button.closest('[data-transfer]');
                const id = card.dataset.transfer;
                const result = card.querySelector('[data-transfer-result]');
                button.disabled = true;
                try {
                    if (button.dataset.action === 'enroll') {
                        const credentials = promptCredentials();
                        if (!credentials) return;
                        const enrollment = await request(`${endpoint}/${id}/mfa/enrollment`, 'POST', credentials);
                        const qr = encodeURIComponent(enrollment.qr_svg);
                        result.innerHTML = `<div class="rounded-lg bg-ak-brand-soft p-4"><p class="text-sm font-semibold text-ak-navy">Pindai QR dengan aplikasi authenticator</p><img class="mt-3 size-48 max-w-full" alt="QR pengaturan authenticator" src="data:image/svg+xml;charset=utf-8,${qr}"><p class="mt-3 break-all font-mono text-sm">${escapeHtml(enrollment.secret)}</p><p class="mt-2 text-sm">QR dan secret hanya ditampilkan pada tahap ini. Simpan recovery code setelah aktivasi.</p><form data-confirm-mfa class="mt-4 grid gap-3"><label class="grid gap-1 text-sm"><span>Kata sandi</span><input class="min-h-11 rounded-lg border border-ak-line px-3" name="password" type="password" autocomplete="current-password" required></label><label class="grid gap-1 text-sm"><span>Kode dari authenticator</span><input class="min-h-11 rounded-lg border border-ak-line px-3" name="code" inputmode="numeric" autocomplete="one-time-code" required></label><button class="min-h-11 rounded-lg bg-ak-navy px-4 text-sm font-semibold text-white">Aktifkan MFA</button></form></div>`;
                        credentials.password = '';
                    } else {
                        const credentials = promptCredentials({ includeCode: true });
                        if (!credentials) return;
                        await request(`${endpoint}/${id}/accept`, 'POST', { ...credentials, accepted: true });
                        credentials.password = '';
                        credentials.code = '';
                        result.textContent = 'Undangan diterima. Role tetap Guru sampai Administrator menyelesaikan konfirmasi akhir.';
                        await load();
                    }
                } catch (error) { result.textContent = error.message; }
                finally { button.disabled = false; }
            });

            security.addEventListener('submit', async (event) => {
                const form = event.target.closest('[data-confirm-mfa]');
                if (!form) return;
                event.preventDefault();
                const card = form.closest('[data-transfer]');
                const id = card.dataset.transfer;
                const credentials = Object.fromEntries(new FormData(form));
                const submit = form.querySelector('button[type="submit"]');
                submit.disabled = true;
                try {
                    const data = await request(`${endpoint}/${id}/mfa/enrollment/confirm`, 'POST', credentials);
                    form.remove();
                    const output = document.createElement('div');
                    output.className = 'mt-4 rounded-lg border border-ak-line bg-ak-surface p-4';
                    const codes = document.createElement('pre');
                    codes.className = 'whitespace-pre-wrap break-all font-mono text-sm';
                    codes.textContent = (data.recovery_codes || []).join('\n');
                    output.append('MFA aktif. Simpan kode berikut di tempat aman; kode hanya ditampilkan sekali. Gunakan kode authenticator baru pada langkah penerimaan berikutnya.');
                    output.append(codes);
                    card.querySelector('[data-transfer-result]').append(output);
                    form.replaceWith(document.createTextNode('MFA aktif. Tunggu kode authenticator berikutnya sebelum menerima undangan.'));
                    const accept = document.createElement('button');
                    accept.className = 'mt-4 min-h-11 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white';
                    accept.type = 'button';
                    accept.dataset.action = 'accept';
                    accept.textContent = 'Terima undangan';
                    card.querySelector('.flex.flex-wrap.gap-3')?.append(accept);
                } catch (error) { card.querySelector('[data-transfer-result]').append(document.createTextNode(error.message)); }
                finally { credentials.password = ''; credentials.code = ''; submit.disabled = false; }
            });

            document.addEventListener('ak:navigated', load);
            load();
            window.akOnCleanup?.(() => document.removeEventListener('ak:navigated', load));
        })();
        </script>
    </x-slot:bodyEnd>
</x-teacher.layout>
