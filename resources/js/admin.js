import { registerPage } from './ak-lifecycle';

registerPage('admin', () => {
const root = document.querySelector('#admin-content');

if (!root) return;
    const section = root.dataset.section;
    const view = document.querySelector('#admin-view');
    const headingActions = document.querySelector('#admin-heading-actions');
    const dialog = document.querySelector('#admin-dialog');
    const dialogContent = document.querySelector('#admin-dialog-content');
    const feedback = document.querySelector('#admin-feedback');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const state = { schools: [], academicYears: [], rows: [], pageUrl: null, currentUrl: null, administratorTransfers: null };
    dialog.addEventListener('close', () => {
        dialogContent.querySelectorAll('input[type="password"], input[autocomplete="one-time-code"]').forEach((field) => { field.value = ''; });
        const needsLogin = dialogContent.dataset.reauthenticate === 'true';
        if (dialogContent.dataset.sensitive === 'true') dialogContent.replaceChildren();
        dialogContent.dataset.sensitive = 'false';
        dialogContent.dataset.reauthenticate = 'false';
        if (needsLogin) window.location.assign('/login');
    });
    const adminTailwindClasses = {
        'admin-feedback': 'mb-5 rounded-lg border p-4 text-sm leading-6',
        'admin-state': 'rounded-xl border p-6',
        'admin-state-error': 'border-red-200 bg-red-50 text-red-950',
        'admin-loading': 'rounded-xl border border-ak-line bg-white p-6 text-sm text-ak-muted',
        'admin-spinner': 'mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand motion-reduce:animate-none',
        'admin-status': 'inline-flex min-h-7 items-center rounded-full px-2.5 py-1 text-xs font-medium',
        'is-active': 'border border-teal-200 bg-ak-teal-soft text-ak-teal-dark',
        'is-inactive': 'border border-ak-line bg-ak-paper text-ak-muted',
        'is-error': 'border-red-200 bg-red-50 text-red-900',
        'admin-stat-grid': 'grid gap-3 sm:grid-cols-2 xl:grid-cols-5',
        'admin-stat': 'min-w-0 rounded-xl border border-ak-line bg-white p-4 sm:p-5',
        'admin-section-block': 'mt-6 rounded-xl border border-ak-line bg-white p-5 sm:p-6',
        'admin-section-heading': 'mb-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between',
        'admin-text-link': 'inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft',
        'admin-table-wrap': 'w-full overflow-x-auto rounded-lg border border-ak-line',
        'admin-cell-note': 'mt-1 block text-xs leading-5 text-ak-muted',
        'admin-empty': 'rounded-xl border border-dashed border-ak-line bg-white p-8 text-center',
        'admin-button': 'inline-flex min-h-11 items-center justify-center rounded-lg px-4 text-sm font-semibold transition-colors disabled:opacity-60',
        'admin-button-primary': 'bg-ak-brand text-white hover:bg-ak-brand-dark',
        'admin-button-secondary': 'border border-ak-line bg-white text-ak-navy hover:bg-ak-paper',
        'admin-quick-links': 'grid gap-3 sm:grid-cols-2 xl:grid-cols-4',
        'admin-inline-note': 'mt-4 rounded-lg bg-ak-teal-soft p-4 text-sm leading-6 text-ak-teal-dark',
        'admin-link-button': 'inline-flex min-h-10 items-center justify-center rounded-lg px-3 text-sm font-medium text-ak-brand hover:bg-ak-brand-soft disabled:text-ak-muted',
        'is-danger': 'text-red-800 hover:bg-red-50',
        'admin-row-actions': 'flex flex-wrap gap-1',
        'admin-list-toolbar': 'mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between',
        'admin-filter': 'grid min-w-40 gap-1.5 text-sm font-medium text-ak-navy',
        'admin-search': 'grid min-w-0 flex-1 gap-1.5 text-sm font-medium text-ak-navy sm:max-w-md',
        'admin-pagination': 'mt-4 flex flex-col gap-3 text-sm text-ak-muted sm:flex-row sm:items-center sm:justify-between',
        'visually-hidden': 'sr-only',
        'admin-field': 'grid min-w-0 gap-1.5 text-sm font-medium text-ak-navy',
        'admin-field-help': 'text-xs leading-5 font-normal text-ak-muted',
        'admin-check-field': 'flex min-h-11 items-center gap-2 text-sm text-ak-ink',
        'admin-form-grid': 'grid gap-4 sm:grid-cols-2',
        'admin-form': 'space-y-5 px-5 pb-6 sm:px-7',
        'admin-form-error': 'rounded-lg border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-950',
        'admin-dialog-heading': 'px-5 pb-5 sm:px-7',
        'admin-dialog-actions': 'mt-5 flex flex-wrap justify-end gap-2 border-t border-ak-line pt-4',
        'admin-assignment-form': 'mt-4 flex flex-col items-start gap-3 border-t border-ak-line pt-4 sm:flex-row sm:items-end',
        'admin-manager-empty': 'rounded-lg bg-ak-paper p-4 text-sm text-ak-muted',
        'admin-manager-loading': 'm-5 rounded-lg bg-ak-paper p-5 text-sm text-ak-muted',
        'admin-manager-section': 'space-y-3 border-t border-ak-line p-5 sm:p-6',
        'admin-manager-title': 'flex items-baseline justify-between gap-3',
        'admin-monitoring-class-list': 'mt-3 grid gap-2',
        'admin-monitoring-classes': 'mt-5 rounded-xl border border-ak-line p-4 sm:p-5',
        'admin-monitoring-empty': 'mt-3 rounded-lg bg-ak-paper p-4 text-sm text-ak-muted',
        'admin-monitoring-profile': 'grid gap-3 px-5 sm:grid-cols-2 sm:px-7',
        'admin-inline-error': 'mt-2 rounded-lg bg-red-50 p-3 text-sm text-red-900',
    };
    function applyAdminTailwind(rootElement) {
        Object.entries(adminTailwindClasses).forEach(([hook, classes]) => {
            if (rootElement.matches?.('.' + hook)) rootElement.classList.add(...classes.split(' '));
            rootElement.querySelectorAll('.' + hook).forEach((element) => element.classList.add(...classes.split(' ')));
        });
        rootElement.querySelectorAll('table').forEach((table) => {
            table.classList.add('w-full', 'min-w-[36rem]', 'border-collapse', 'text-left', 'text-sm');
            table.querySelectorAll('th').forEach((cell) => cell.classList.add('border-b', 'border-ak-line', 'bg-ak-paper', 'px-4', 'py-3', 'text-xs', 'font-semibold', 'text-ak-muted'));
            table.querySelectorAll('td').forEach((cell) => cell.classList.add('border-b', 'border-ak-line', 'px-4', 'py-3', 'align-top', 'text-ak-ink', 'last:border-0'));
        });
        rootElement.querySelectorAll('.admin-field input, .admin-field select, .admin-field textarea, .admin-search input, .admin-filter select').forEach((field) => {
            field.classList.add('min-h-11', 'w-full', 'rounded-lg', 'border', 'border-ak-line', 'bg-white', 'px-3', 'text-sm', 'text-ak-ink', 'focus-visible:border-ak-brand', 'disabled:bg-ak-paper');
        });
        rootElement.querySelectorAll('.admin-quick-links a').forEach((link) => link.classList.add('flex', 'min-h-20', 'flex-col', 'justify-center', 'rounded-xl', 'border', 'border-ak-line', 'bg-white', 'p-4', 'text-ak-navy', 'hover:border-ak-brand', 'hover:bg-ak-brand-soft'));
        rootElement.querySelectorAll('.admin-monitoring-class-list li').forEach((item) => item.classList.add('flex', 'flex-wrap', 'items-center', 'justify-between', 'gap-2', 'rounded-lg', 'bg-ak-paper', 'p-3', 'text-sm'));
        rootElement.querySelectorAll('.admin-monitoring-profile > div').forEach((item) => item.classList.add('rounded-lg', 'bg-ak-paper', 'p-4'));
        rootElement.querySelectorAll('.admin-monitoring-profile dt').forEach((item) => item.classList.add('text-xs', 'font-medium', 'text-ak-muted'));
        rootElement.querySelectorAll('.admin-monitoring-profile dd').forEach((item) => item.classList.add('mt-1', 'break-words', 'text-sm', 'font-medium', 'text-ak-navy'));
        rootElement.querySelectorAll('.admin-stat > span, .admin-stat > small').forEach((item) => item.classList.add('block', 'text-xs', 'leading-5', 'text-ak-muted'));
        rootElement.querySelectorAll('.admin-stat > strong').forEach((item) => item.classList.add('my-2', 'block', 'text-2xl', 'font-semibold', 'tabular-nums', 'text-ak-navy'));
        rootElement.querySelectorAll('.admin-section-heading h2, .admin-manager-title h3').forEach((item) => item.classList.add('text-base', 'font-semibold', 'text-ak-navy'));
        rootElement.querySelectorAll('.admin-section-heading p, .admin-dialog-heading > p').forEach((item) => item.classList.add('mt-1', 'text-sm', 'leading-6', 'text-ak-muted'));
        rootElement.querySelectorAll('.admin-dialog-heading h2').forEach((item) => item.classList.add('text-xl', 'font-semibold', 'text-ak-navy'));
        rootElement.querySelectorAll('.admin-empty > strong').forEach((item) => item.classList.add('block', 'font-semibold', 'text-ak-navy'));
        rootElement.querySelectorAll('.admin-empty > p').forEach((item) => item.classList.add('mt-2', 'text-sm', 'leading-6', 'text-ak-muted'));
        rootElement.querySelectorAll('.admin-state > strong').forEach((item) => item.classList.add('block', 'font-semibold'));
        rootElement.querySelectorAll('.admin-state > p').forEach((item) => item.classList.add('mt-2', 'text-sm', 'leading-6'));
        rootElement.querySelectorAll('.admin-pagination > div').forEach((item) => item.classList.add('flex', 'gap-2'));
    }
    const adminStylingObserver = new MutationObserver(() => {
        applyAdminTailwind(root);
        applyAdminTailwind(dialogContent);
        applyAdminTailwind(headingActions);
        applyAdminTailwind(feedback);
    });
    adminStylingObserver.observe(root.parentElement, { childList: true, subtree: true });
    adminStylingObserver.observe(dialogContent, { childList: true, subtree: true });

    const pageConfig = {
        students: { endpoint: '/api/admin/students', singular: 'siswa', plural: 'siswa', type: 'student' },
        teachers: { endpoint: '/api/admin/teachers', singular: 'guru', plural: 'guru', type: 'teacher' },
        'monitoring-students': { endpoint: '/api/admin/students', singular: 'siswa', plural: 'siswa', type: 'student', readOnly: true, detailEndpoint: '/api/admin/students' },
        'monitoring-teachers': { endpoint: '/api/admin/teachers', singular: 'guru', plural: 'guru', type: 'teacher', readOnly: true, detailEndpoint: '/api/admin/teachers' },
        classes: { endpoint: '/api/admin/classes', singular: 'kelas', plural: 'kelas', type: 'class' },
        subjects: { endpoint: '/api/admin/subjects', singular: 'mata pelajaran', plural: 'mata pelajaran', type: 'subject' },
        'academic-years': { endpoint: '/api/admin/academic-years', singular: 'tahun ajaran', plural: 'tahun ajaran', type: 'year' },
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);

    const formatDate = (value) => {
        if (!value) return '-';
        const date = new Date(`${value}T00:00:00`);
        return Number.isNaN(date.valueOf()) ? escapeHtml(value) : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(date);
    };

    async function request(url, options = {}) {
        const method = (options.method ?? 'GET').toUpperCase();
        const headers = { Accept: 'application/json', ...(options.headers ?? {}) };
        const config = { method, credentials: 'same-origin', headers };

        if (options.body !== undefined) {
            headers['Content-Type'] = 'application/json';
            config.body = JSON.stringify(options.body);
        }

        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) headers['X-CSRF-TOKEN'] = csrfToken;

        const response = await fetch(url, config);
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(payload.message || `Permintaan gagal (${response.status}).`);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    }

    function unwrap(payload) {
        return payload?.data ?? payload;
    }

    function listData(payload) {
        const data = unwrap(payload);
        return Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : []);
    }

    function showFeedback(message, kind = 'success') {
        feedback.textContent = message;
        feedback.className = `admin-feedback is-${kind}`;
        applyAdminTailwind(feedback);
        feedback.hidden = false;
        window.clearTimeout(showFeedback.timeout);
        showFeedback.timeout = window.setTimeout(() => { feedback.hidden = true; }, 5000);
    }

    function showPageError(error, retryAction = loadPage) {
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<div class="admin-state admin-state-error"><strong>Data belum dapat dimuat</strong><p>${escapeHtml(error.message)}</p><button type="button" class="admin-button admin-button-secondary" data-retry> Coba lagi</button></div>`;
        view.querySelector('[data-retry]')?.addEventListener('click', retryAction, { once: true });
    }

    function statusPill(active, label = null) {
        const text = label ?? (active ? 'Aktif' : 'Nonaktif');
        return `<span class="admin-status ${active ? 'is-active' : 'is-inactive'}">${escapeHtml(text)}</span>`;
    }

    async function issueSecurityGrant(action, targetType, targetId, parameters, password, code) {
        const payload = unwrap(await request('/api/admin/security/step-up', {
            method: 'POST',
            body: { action, target_type: targetType, target_id: String(targetId), parameters, reason: parameters.reason_code ?? 'ADMINISTRATOR_TRANSFER', password, code },
        }));
        return payload.grant;
    }

    function openSensitiveDialog(title, body) {
        dialogContent.dataset.sensitive = 'true';
        dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Keamanan akun administrator</p><h2 id="dialog-title">${escapeHtml(title)}</h2><p>Gunakan kredensial terkini. Data sensitif tidak disimpan setelah dialog ditutup.</p></div>${body}`;
        applyAdminTailwind(dialogContent);
        dialog.showModal();
    }

    function renderOneTimeRecoveryCodes(codes, note) {
        dialogContent.dataset.sensitive = 'true';
        dialogContent.dataset.reauthenticate = 'true';
        dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Recovery codes baru</p><h2 id="dialog-title">Simpan sekarang</h2><p>${escapeHtml(note)} Kode hanya ditampilkan pada layar ini.</p></div><div class="mx-5 grid grid-cols-1 gap-2 rounded-lg bg-ak-paper p-4 font-mono text-sm sm:mx-7 sm:grid-cols-2">${codes.map((code) => `<code class="select-all">${escapeHtml(code)}</code>`).join('')}</div><div class="admin-dialog-actions mx-5 mb-5 sm:mx-7"><button type="button" class="admin-button admin-button-primary" data-security-close>Saya sudah menyimpan kode</button></div>`;
        applyAdminTailwind(dialogContent);
    }

    async function openAdminSecurityAction(action) {
        const security = unwrap(await request('/api/admin/security/overview'));
        const factorId = security.mfa?.factor_id;
        const isPassword = action === 'password';
        const reason = action === 'password' ? 'PASSWORD_ROTATION' : action === 'mfa' ? 'AUTHENTICATOR_REPLACEMENT' : 'RECOVERY_CODE_ROTATION';
        openSensitiveDialog(action === 'password' ? 'Ubah kata sandi' : action === 'mfa' ? 'Ganti authenticator' : 'Buat ulang recovery codes', `<form class="admin-form admin-security-form" data-security-action="${action}"><label class="admin-field"><span>Kata sandi saat ini</span><input name="current_password" type="password" autocomplete="current-password" required></label><label class="admin-field"><span>Kode authenticator saat ini</span><input name="current_code" inputmode="numeric" autocomplete="one-time-code" required></label>${isPassword ? '<label class="admin-field"><span>Kata sandi baru</span><input name="new_password" type="password" autocomplete="new-password" minlength="12" required></label><label class="admin-field"><span>Ulangi kata sandi baru</span><input name="new_password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label>' : ''}<div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-security-close>Batal</button><button class="admin-button admin-button-primary" type="submit">Verifikasi</button></div><input type="hidden" name="reason_code" value="${reason}"><input type="hidden" name="factor_id" value="${escapeHtml(factorId ?? '')}"><input type="hidden" name="account_id" value="${escapeHtml(security.account_id ?? '')}"></form>`);
    }

    async function submitAdminSecurityForm(form) {
        const action = form.dataset.securityAction;
        const password = form.elements.current_password.value;
        const code = form.elements.current_code.value;
        const reason = form.elements.reason_code.value;
        const parameters = { confirmed: true, reason_code: reason };
        const targetType = action === 'password' ? 'user' : 'admin_mfa_factor';
        const targetId = action === 'password' ? form.elements.account_id.value : form.elements.factor_id.value;
        const submit = form.querySelector('[type="submit"]');
        const errorBox = form.querySelector('[role="alert"]');
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            let grant = await issueSecurityGrant(action === 'password' ? 'admin.password.change' : action === 'mfa' ? 'admin.mfa.replace.begin' : 'admin.mfa.recovery.regenerate', targetType, targetId, parameters, password, code);
            form.elements.current_password.value = '';
            form.elements.current_code.value = '';
            if (action === 'password') {
                await request('/api/admin/security/password', { method: 'POST', body: { step_up_grant: grant, password: form.elements.new_password.value, password_confirmation: form.elements.new_password_confirmation.value } });
                dialog.close();
                window.location.assign('/login');
                return;
            }
            if (action === 'recovery') {
                const result = unwrap(await request('/api/admin/security/mfa/recovery-codes/regenerate', { method: 'POST', body: { step_up_grant: grant } }));
                renderOneTimeRecoveryCodes(result.recovery_codes ?? [], 'Authenticator lama tetap aktif.');
                return;
            }
            const pending = unwrap(await request('/api/admin/security/mfa/replacement', { method: 'POST', body: { step_up_grant: grant } }));
            const qr = btoa(unescape(encodeURIComponent(pending.qr_svg ?? '')));
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Authenticator pengganti</p><h2 id="dialog-title">Konfirmasi authenticator</h2><p>Batas konfirmasi: ${escapeHtml(pending.expires_at ?? '')}. Authenticator lama tetap aktif sampai verifikasi berhasil.</p></div><div class="mx-5 grid justify-items-center gap-3 sm:mx-7"><img width="240" height="240" alt="QR code authenticator pengganti" src="data:image/svg+xml;base64,${qr}"><p class="text-sm">Kunci manual: <code class="select-all break-all">${escapeHtml(pending.secret)}</code></p></div><form class="admin-form admin-security-form" data-security-action="mfa-confirm"><label class="admin-field"><span>Kata sandi saat ini</span><input name="current_password" type="password" autocomplete="current-password" required></label><label class="admin-field"><span>Kode authenticator lama</span><input name="old_code" inputmode="numeric" autocomplete="one-time-code" required></label><label class="admin-field"><span>Kode authenticator pengganti</span><input name="new_code" inputmode="numeric" autocomplete="one-time-code" required></label><label class="admin-check-field"><input name="confirmed" type="checkbox" required><span>Saya sudah menyimpan authenticator pengganti.</span></label><div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-security-close>Batal</button><button class="admin-button admin-button-primary" type="submit">Aktifkan pengganti</button></div><input type="hidden" name="factor_id" value="${escapeHtml(targetId)}"></form>`;
            applyAdminTailwind(dialogContent);
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
        }
    }

    async function submitAuthenticatorReplacement(form) {
        const password = form.elements.current_password.value;
        const oldCode = form.elements.old_code.value;
        const newCode = form.elements.new_code.value;
        const parameters = { confirmed: true, reason_code: 'AUTHENTICATOR_REPLACEMENT' };
        const errorBox = form.querySelector('[role="alert"]');
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            const grant = await issueSecurityGrant('admin.mfa.replace.confirm', 'admin_mfa_factor', form.elements.factor_id.value, parameters, password, oldCode);
            form.elements.current_password.value = '';
            form.elements.old_code.value = '';
            const result = unwrap(await request('/api/admin/security/mfa/replacement/confirm', { method: 'POST', body: { step_up_grant: grant, code: newCode } }));
            renderOneTimeRecoveryCodes(result.recovery_codes ?? [], 'Authenticator baru aktif. Simpan kode sebelum masuk kembali.');
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
        }
    }

    async function revokeAdminCredential(button) {
        const type = button.dataset.revokeType;
        const identifier = button.dataset.revokeId;
        const body = `<form class="admin-form admin-session-revoke-form" data-session-type="${type}" data-session-id="${escapeHtml(identifier)}" data-user-id="${escapeHtml(button.dataset.userId ?? '')}"><p class="text-sm">Pencabutan akan mengakhiri akses pada perangkat tersebut.</p><label class="admin-field"><span>Kata sandi saat ini</span><input name="current_password" type="password" autocomplete="current-password" required></label><label class="admin-field"><span>Kode authenticator terbaru</span><input name="code" autocomplete="one-time-code" required></label><div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-security-close>Batal</button><button class="admin-button admin-button-primary" type="submit">Cabut sesi</button></div></form>`;
        openSensitiveDialog('Cabut sesi atau token', body);
    }

    async function openUserSessions(item) {
        openSensitiveDialog('Sesi akses akun', '<div class="admin-loading" role="status">Memuat sesi dan token…</div>');
        try {
            const [data, historyPage] = await Promise.all([
                request(`/api/admin/users/${item.id}/sessions`).then(unwrap),
                request(`/api/admin/users/${item.id}/access-history`).then(unwrap),
            ]);
            const sessions = Array.isArray(data.sessions) ? data.sessions : [];
            const tokens = Array.isArray(data.tokens) ? data.tokens : [];
            const history = Array.isArray(historyPage.data) ? historyPage.data : [];
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>${escapeHtml(item.name)}</p><h2 id="dialog-title">Sesi akses akun</h2><p>Isi sesi dan nilai token tidak ditampilkan.</p></div><section class="admin-section-block"><h3>Sesi Website</h3>${sessions.length ? `<ul class="grid gap-2">${sessions.map((entry) => `<li class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-ak-paper p-4 text-sm"><span>Aktivitas terakhir ${escapeHtml(entry.last_activity)}</span><button class="admin-button admin-button-secondary" data-revoke-type="user_web_session" data-user-id="${item.id}" data-revoke-id="${escapeHtml(entry.reference)}" type="button">Cabut sesi</button></li>`).join('')}</ul>` : '<p class="admin-empty">Tidak ada sesi Website.</p>'}</section><section class="admin-section-block"><h3>Token API</h3>${tokens.length ? `<ul class="grid gap-2">${tokens.map((entry) => `<li class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-ak-paper p-4 text-sm"><span>${escapeHtml(entry.label)} · ${escapeHtml(entry.created_at)}</span><button class="admin-button admin-button-secondary" data-revoke-type="user_api_token" data-user-id="${item.id}" data-revoke-id="${escapeHtml(entry.id)}" type="button">Cabut token</button></li>`).join('')}</ul>` : '<p class="admin-empty">Tidak ada token API.</p>'}</section><section class="admin-section-block"><h3>Riwayat perubahan akses</h3>${history.length ? `<ul class="grid gap-2">${history.map((entry) => `<li class="rounded-lg bg-ak-paper p-4 text-sm"><strong>${escapeHtml(entry.action)}</strong><span class="mt-1 block">${escapeHtml(entry.outcome)} · ${escapeHtml(entry.reason ?? entry.metadata?.reason_code ?? 'Tanpa alasan tercatat')} · ${escapeHtml(entry.created_at)}</span></li>`).join('')}</ul>` : '<p class="admin-empty">Belum ada perubahan akses tercatat.</p>'}<div class="admin-dialog-actions"><button class="admin-button admin-button-secondary" data-security-close type="button">Tutup</button></div></section>`;
            applyAdminTailwind(dialogContent);
        } catch (error) {
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Sesi akses akun</p><h2 id="dialog-title">Data belum tersedia</h2></div><div class="admin-state admin-state-error" role="alert"><p>${escapeHtml(error.message)}</p><button class="admin-button admin-button-secondary" data-security-close type="button">Tutup</button></div>`;
            applyAdminTailwind(dialogContent);
        }
    }

    async function submitSessionRevocation(form) {
        const type = form.dataset.sessionType;
        const identifier = form.dataset.sessionId;
        const isOthers = type === 'others';
        const parameters = { confirmed: true, reason_code: 'SESSION_REVIEW' };
        const errorBox = form.querySelector('[role="alert"]');
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            const userId = form.dataset.userId;
            const userCredential = type.startsWith('user_');
            const targetType = isOthers ? 'user' : userCredential ? 'user_credential' : type === 'web_session' ? 'web_session' : 'api_token';
            const targetId = userCredential ? `${userId}:${type === 'user_web_session' ? 'web' : 'api'}:${identifier}` : identifier;
            const action = userCredential ? 'admin.user.session.revoke' : isOthers ? 'admin.session.revoke_others' : 'admin.session.revoke';
            const grant = await issueSecurityGrant(action, targetType, targetId, parameters, form.elements.current_password.value, form.elements.code.value);
            form.elements.current_password.value = '';
            form.elements.code.value = '';
            if (userCredential) {
                const suffix = type === 'user_web_session' ? `sessions/web/${encodeURIComponent(identifier)}` : `sessions/tokens/${encodeURIComponent(identifier)}`;
                await request(`/api/admin/users/${encodeURIComponent(userId)}/${suffix}`, { method: 'DELETE', body: { step_up_grant: grant, confirmed: true } });
            } else if (isOthers) {
                await request('/api/admin/sessions/revoke-others', { method: 'POST', body: { step_up_grant: grant, confirmed: true } });
            } else {
                const path = type === 'web_session' ? `/api/admin/sessions/web/${encodeURIComponent(identifier)}` : `/api/admin/sessions/tokens/${encodeURIComponent(identifier)}`;
                await request(path, { method: 'DELETE', body: { step_up_grant: grant, confirmed: true } });
            }
            dialog.close();
            showFeedback(isOthers ? 'Sesi dan token lain berhasil dicabut.' : 'Akses yang dipilih berhasil dicabut.');
            await loadPage();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
        }
    }

    function setLoading() {
        view.setAttribute('aria-busy', 'true');
        view.innerHTML = '<div class="admin-loading"><span class="admin-spinner" aria-hidden="true"></span> Memuat data…</div>';
    }

    async function loadOptions() {
        const [schoolsPayload, yearsPayload] = await Promise.all([
            request('/api/admin/schools'),
            request('/api/admin/academic-years?is_active=1'),
        ]);
        state.schools = listData(schoolsPayload);
        state.academicYears = listData(yearsPayload);
    }

    async function loadPage() {
        setLoading();
        headingActions.innerHTML = '';
        try {
            if (section === 'overview') {
                await loadOverview();
                return;
            }
            if (section === 'profile') {
                await loadAdminProfile();
                return;
            }
            if (section === 'security') {
                renderSecurityOverview(unwrap(await request('/api/admin/security/overview')));
                return;
            }
            if (section === 'audit-log') {
                renderAuditLog(unwrap(await request('/api/admin/audit-events')));
                return;
            }
            if (section === 'emergency-activity') {
                renderAuditLog(unwrap(await request('/api/admin/emergency/activity')), { scope: 'emergency' });
                return;
            }
            if (section === 'sessions') {
                renderSessions(unwrap(await request('/api/admin/sessions')));
                return;
            }
            if (section === 'system-config') {
                renderSystemConfiguration(unwrap(await request('/api/admin/system-config')));
                return;
            }
            if (section === 'emergency-content') {
                await loadEmergencyContent();
                return;
            }
            if (section === 'emergency-notifications') {
                await loadEmergencyNotifications();
                return;
            }
            if (section === 'administrator-transfer') {
                await loadAdministratorTransfers();
                return;
            }
            if (!pageConfig[section]?.readOnly) await loadOptions();
            await loadListing();
        } catch (error) {
            showPageError(error);
        }
    }

    function renderUnavailableSection() {
        const details = {
            'system-config': 'Perubahan konfigurasi ditahan sampai opsi yang diizinkan, validasi, dan audit perubahan tersedia.',
            'emergency-content': 'Pembatasan belum dijalankan pada seluruh endpoint materi, evaluasi, lampiran privat, audio, dan konten aksesibilitas.',
            'emergency-notifications': 'Penerbitan belum tersedia karena cakupan penerima dan pencatatan status baca belum lengkap.',
        };
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<section class="admin-state admin-state-error" role="status"><strong>Belum tersedia dengan aman</strong><p>${escapeHtml(details[section])}</p><p>Belum ada perubahan data yang dapat dilakukan dari halaman ini.</p></section>`;
        applyAdminTailwind(view);
    }

    async function loadAdministratorTransfers() {
        const eligibility = unwrap(await request('/api/admin/administrator-transfers/eligibility'));
        const requests = eligibility.schema_available
            ? listData(await request('/api/admin/administrator-transfers'))
            : [];
        state.administratorTransfers = {
            eligibility,
            requests,
            preview: null,
        };
        renderAdministratorTransfers();
    }

    function renderAdministratorTransfers() {
        const stateData = state.administratorTransfers;
        const eligibility = stateData?.eligibility ?? {};
        const recipients = Array.isArray(eligibility.recipients) ? eligibility.recipients : [];
        const requests = Array.isArray(stateData?.requests) ? stateData.requests : [];
        const preview = stateData?.preview;
        const rows = requests.length ? `<div class="admin-table-wrap mt-5"><table class="admin-table"><thead><tr><th>Penerima</th><th>Status</th><th>Berlaku sampai</th><th>Aksi</th></tr></thead><tbody>${requests.map((item) => `<tr><td><strong>${escapeHtml(item.recipient?.name ?? 'Guru')}</strong><small class="admin-cell-note">${escapeHtml(item.reason)}</small></td><td>${escapeHtml(item.status)}</td><td>${escapeHtml(item.expires_at)}</td><td>${item.status === 'accepted' ? `<button type="button" class="admin-link-button" data-transfer-action="execute" data-transfer-id="${Number(item.id)}" data-preview-hash="${escapeHtml(item.preview_hash ?? '')}">Konfirmasi pengalihan</button>` : item.status === 'pending' ? `<button type="button" class="admin-link-button" data-transfer-action="cancel" data-transfer-id="${Number(item.id)}" data-preview-hash="${escapeHtml(item.preview_hash ?? '')}">Batalkan</button>` : '—'}</td></tr>`).join('')}</tbody></table></div>` : '<div class="admin-empty mt-5"><strong>Belum ada permintaan pengalihan</strong><p>Permintaan baru akan tercatat setelah Guru yang memenuhi syarat menerima undangan.</p></div>';
        const previewPanel = preview ? `<section class="admin-section-block mt-5" aria-live="polite"><div class="admin-section-heading"><div><h2>Pratinjau dampak</h2><p>Penerima: ${escapeHtml(preview.recipient?.name)} · Transisi Admin lama ke Guru.</p></div></div><ul class="mt-3 list-disc space-y-2 pl-5 text-sm"><li>Kedua akun akan keluar dari seluruh sesi Website dan token.</li><li>Penugasan kelas dan riwayat akademik tetap dipertahankan apa adanya.</li><li>Permintaan kedaluwarsa dalam 24 jam jika tidak diselesaikan.</li></ul><label class="admin-check-field mt-4"><input name="confirmed" data-transfer-confirm type="checkbox"><span>Saya telah meninjau dampak dan ingin mengirim permintaan penerimaan.</span></label><button type="button" class="admin-button admin-button-primary mt-4" data-transfer-action="request" data-preview-hash="${escapeHtml(preview.preview_hash)}" data-recipient-id="${Number(preview.recipient?.id)}">Kirim permintaan penerimaan</button></section>` : '';

        view.setAttribute('aria-busy', 'false');
        const blockedMessage = eligibility.reason_code === 'TRANSFER_SCHEMA_PENDING'
            ? 'Skema transfer belum diterapkan. Tidak ada permintaan yang dapat dibuat atau diubah.'
            : `Prasyarat belum terpenuhi (${escapeHtml(eligibility.reason_code ?? 'TRANSFER_UNAVAILABLE')}).`;
        view.innerHTML = `<section class="admin-section-block"><div class="admin-section-heading"><div><h2>Permintaan pengalihan</h2><p>Penerima harus Guru aktif dengan penugasan berjalan di sekolah yang sama. Tidak ada perubahan role sebelum penerimaan MFA dan konfirmasi akhir.</p></div></div>${eligibility.available ? `<form id="admin-transfer-preview-form" class="admin-form-grid mt-5"><label class="admin-field"><span>Guru penerima</span><select name="recipient_user_id" required>${recipients.map((item) => `<option value="${Number(item.id)}" ${Number(item.id) === Number(preview?.recipient?.id) ? 'selected' : ''}>${escapeHtml(item.name)}${item.mfa_ready ? ' · MFA aktif' : ' · MFA perlu diaktifkan'}</option>`).join('')}</select></label><label class="admin-field"><span>Alasan pengalihan</span><textarea name="reason" minlength="3" maxlength="500" required>${escapeHtml(preview?.reason ?? '')}</textarea></label><div class="flex items-end"><button class="admin-button admin-button-secondary" type="submit">Hitung dampak</button></div><div class="admin-form-error" role="alert" hidden></div></form>${previewPanel}` : `<div class="admin-state admin-state-error mt-5" role="status"><strong>${eligibility.schema_available ? 'Pengalihan belum memenuhi prasyarat' : 'Pengalihan belum tersedia dengan aman'}</strong><p>${blockedMessage}</p></div>`}</section>${eligibility.schema_available ? `<section class="admin-section-block mt-6"><div class="admin-section-heading"><div><h2>Riwayat permintaan</h2><p>Transisi hanya selesai setelah penerima menerima dan Administrator mengonfirmasi ulang.</p></div></div>${rows}</section>` : ''}`;
        applyAdminTailwind(view);
    }

    async function previewAdministratorTransfer(form) {
        const data = new FormData(form);
        const reason = String(data.get('reason') ?? '').trim();
        const recipientId = Number(data.get('recipient_user_id'));
        const errorBox = form.querySelector('[role="alert"]');
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            const preview = unwrap(await request('/api/admin/administrator-transfers/preview', {
                method: 'POST',
                body: { recipient_user_id: recipientId, reason },
            }));
            state.administratorTransfers.preview = { ...preview, reason, recipient: { ...preview.recipient, id: recipientId } };
            renderAdministratorTransfers();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
        }
    }

    function openAdministratorTransferStepUp(button) {
        const action = button.dataset.transferAction;
        const transferId = Number(button.dataset.transferId ?? button.dataset.recipientId);
        const hash = button.dataset.previewHash;
        const isRequest = action === 'request';
        const confirmed = isRequest ? view.querySelector('[data-transfer-confirm]')?.checked : true;
        if (!confirmed) {
            showFeedback('Centang konfirmasi setelah meninjau dampak pengalihan.', 'error');
            return;
        }
        const title = isRequest ? 'Verifikasi pengiriman permintaan' : action === 'execute' ? 'Konfirmasi pengalihan akhir' : 'Batalkan permintaan pengalihan';
        openSensitiveDialog(title, `<form class="admin-form" data-transfer-step-up="${action}" data-transfer-id="${transferId}" data-preview-hash="${escapeHtml(hash)}"><p class="text-sm">Masukkan kata sandi dan kode authenticator terbaru. Otorisasi ini hanya berlaku untuk tindakan pengalihan yang ditampilkan.</p><label class="admin-field"><span>Kata sandi saat ini</span><input name="password" type="password" autocomplete="current-password" required></label><label class="admin-field"><span>Kode authenticator</span><input name="code" inputmode="numeric" autocomplete="one-time-code" required></label><div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-security-close>Batal</button><button class="admin-button admin-button-primary" type="submit">Verifikasi dan lanjutkan</button></div></form>`);
    }

    async function submitAdministratorTransferStepUp(form) {
        const action = form.dataset.transferStepUp;
        const id = form.dataset.transferId;
        const hash = form.dataset.previewHash;
        const password = form.elements.password.value;
        const code = form.elements.code.value;
        const errorBox = form.querySelector('[role="alert"]');
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            const grant = await issueSecurityGrant(`admin.transfer.${action}`, 'administrator_transfer', id, { preview_hash: hash }, password, code);
            if (action === 'request') {
                const preview = state.administratorTransfers.preview;
                await request('/api/admin/administrator-transfers', {
                    method: 'POST',
                    body: {
                        recipient_user_id: Number(preview.recipient.id),
                        reason: preview.reason,
                        preview_hash: hash,
                        step_up_grant: grant,
                        confirmed: true,
                    },
                });
                dialog.close();
                showFeedback('Permintaan pengalihan tercatat. Tunggu penerimaan Guru.', 'success');
                await loadPage();
                return;
            }
            await request(`/api/admin/administrator-transfers/${encodeURIComponent(id)}/${action}`, {
                method: 'POST',
                body: { step_up_grant: grant, confirmed: true },
            });
            dialog.close();
            if (action === 'execute') {
                window.location.assign('/login');
                return;
            }
            showFeedback('Permintaan pengalihan dibatalkan.', 'success');
            await loadPage();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
        } finally {
            form.elements.password.value = '';
            form.elements.code.value = '';
        }
    }

    function renderSystemConfiguration(data) {
        const schools = Array.isArray(data.schools) ? data.schools : [];
        view.setAttribute('aria-busy', 'false');
        if (!schools.length) {
            view.innerHTML = '<div class="admin-empty"><strong>Belum ada sekolah</strong><p>Identitas sekolah yang dapat diatur belum tersedia.</p></div>';
            return;
        }
        const school = schools.find((item) => String(item.id) === new URLSearchParams(location.search).get('school_id')) ?? schools[0];
        view.innerHTML = `<section class="admin-section-block"><div class="admin-section-heading"><div><h2>Identitas sekolah</h2><p>Hanya nama dan informasi kontak yang sudah tersedia pada data sekolah yang dapat diperbarui. Kode sekolah dan status akses tidak dapat diubah di sini.</p></div></div><label class="admin-field"><span>Sekolah</span><select id="system-config-school">${schools.map((item) => `<option value="${Number(item.id)}" ${Number(item.id) === Number(school.id) ? 'selected' : ''}>${escapeHtml(item.name)} · ${escapeHtml(item.code)}</option>`).join('')}</select></label><form id="system-config-form" class="admin-form-grid mt-5" data-school-id="${Number(school.id)}"><label class="admin-field"><span>Nama tampilan sekolah</span><input name="name" maxlength="255" required value="${escapeHtml(school.name ?? '')}"></label><label class="admin-field"><span>Email kontak</span><input name="email" type="email" maxlength="255" value="${escapeHtml(school.email ?? '')}"></label><label class="admin-field"><span>Telepon</span><input name="phone" maxlength="30" value="${escapeHtml(school.phone ?? '')}"></label><label class="admin-field sm:col-span-2"><span>Alamat</span><textarea name="address" maxlength="1000" rows="3">${escapeHtml(school.address ?? '')}</textarea></label><label class="admin-field"><span>Kode alasan</span><select name="reason_code" required><option value="SCHOOL_IDENTITY_UPDATE">Pembaruan identitas sekolah</option><option value="SCHOOL_CONTACT_UPDATE">Pembaruan informasi kontak</option></select></label><label class="admin-check-field sm:col-span-2"><input name="confirmed" type="checkbox" required><span>Saya memastikan perubahan ini benar dan disetujui untuk sekolah yang dipilih.</span></label><p class="admin-form-error sm:col-span-2" role="alert" hidden></p><div class="sm:col-span-2"><button class="admin-button admin-button-primary" type="submit">Simpan perubahan</button></div></form></section>`;
        applyAdminTailwind(view);
        view.querySelector('#system-config-school')?.addEventListener('change', (event) => {
            const url = new URL(location.href);
            url.searchParams.set('school_id', event.currentTarget.value);
            location.assign(url);
        });
        view.querySelector('#system-config-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const errorBox = form.querySelector('[role="alert"]');
            const submit = form.querySelector('[type="submit"]');
            const values = Object.fromEntries(['name', 'email', 'phone', 'address'].map((key) => [key, form.elements[key].value.trim() || null]));
            const reasonCode = form.elements.reason_code.value;
            const parameters = { confirmed: true, reason_code: reasonCode, values };
            submit.disabled = true;
            errorBox.hidden = true;
            try {
                const credentials = await collectStepUpCredentials('Verifikasi perubahan identitas sekolah');
                if (!credentials) return;
                let grant;
                try {
                    grant = await issueSecurityGrant('admin.system_config.school.update', 'school', form.dataset.schoolId, parameters, credentials.password, credentials.code);
                } finally {
                    credentials.password = '';
                    credentials.code = '';
                }
                await request(`/api/admin/system-config/schools/${encodeURIComponent(form.dataset.schoolId)}`, { method: 'PATCH', body: { ...values, reason_code: reasonCode, confirmed: true, step_up_grant: grant } });
                showFeedback('Identitas sekolah berhasil diperbarui.');
                await loadPage();
            } catch (error) {
                errorBox.textContent = error.message;
                errorBox.hidden = false;
            } finally {
                submit.disabled = false;
            }
        });
    }

    function collectStepUpCredentials(title) {
        return new Promise((resolve) => {
            dialogContent.dataset.sensitive = 'true';
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Verifikasi ulang</p><h2 id="dialog-title">${escapeHtml(title)}</h2><p>Gunakan kata sandi dan kode authenticator terbaru. Nilai tidak disimpan.</p></div><form id="system-config-step-up" class="admin-form mx-5 mb-5 sm:mx-7"><label class="admin-field"><span>Kata sandi saat ini</span><input name="password" type="password" autocomplete="current-password" required></label><label class="admin-field"><span>Kode authenticator</span><input name="code" inputmode="numeric" autocomplete="one-time-code" required></label><div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-cancel-step-up>Batal</button><button class="admin-button admin-button-primary" type="submit">Verifikasi</button></div></form>`;
            applyAdminTailwind(dialogContent);
            dialog.showModal();
            const form = dialogContent.querySelector('#system-config-step-up');
            let settled = false;
            const finish = (value) => {
                if (settled) return;
                settled = true;
                form.elements.password.value = '';
                form.elements.code.value = '';
                dialogContent.replaceChildren();
                delete dialogContent.dataset.sensitive;
                if (dialog.open) dialog.close();
                resolve(value);
            };
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const value = { password: form.elements.password.value, code: form.elements.code.value };
                finish(value);
            }, { once: true });
            form.querySelector('[data-cancel-step-up]').addEventListener('click', () => finish(null), { once: true });
            dialog.addEventListener('close', () => finish(null), { once: true });
        });
    }

    async function loadEmergencyContent(filters = {}) {
        const params = new URLSearchParams();
        Object.entries(filters).forEach(([key, value]) => { if (value) params.set(key, value); });
        const data = unwrap(await request(`/api/admin/emergency/content${params.size ? `?${params}` : ''}`));
        renderEmergencyContent(data, filters);
    }

    async function loadEmergencyNotifications() {
        const [payload, schoolPayload] = await Promise.all([
            request('/api/admin/emergency/notifications'),
            request('/api/admin/schools'),
        ]);
        renderEmergencyNotifications(unwrap(payload), listData(schoolPayload));
    }

    function renderEmergencyNotifications(data, schools) {
        const notifications = Array.isArray(data.data) ? data.data : [];
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<section class="admin-section-block"><div class="admin-section-heading"><div><h2>Notifikasi darurat</h2><p>Publikasi dibatasi pada penerima aktif di sekolah terpilih. Tidak ada layanan eksternal.</p></div></div><form id="emergency-notification-draft" class="admin-form-grid"><label class="admin-field"><span>Sekolah</span><select name="school_id" required>${schools.map((school) => `<option value="${Number(school.id)}">${escapeHtml(school.name)} · ${escapeHtml(school.code)}</option>`).join('')}</select></label><label class="admin-field"><span>Cakupan penerima</span><select name="recipient_type"><option value="all_school">Semua Guru dan Siswa</option><option value="teachers">Guru</option><option value="students">Siswa</option><option value="classes">Kelas tertentu</option></select></label><label class="admin-field"><span>ID kelas, pisahkan dengan koma</span><input name="recipient_ids" inputmode="numeric" placeholder="Wajib untuk cakupan kelas"></label><label class="admin-field"><span>Alasan draf</span><input name="reason" minlength="8" maxlength="500" required></label><label class="admin-field sm:col-span-2"><span>Judul</span><input name="title" maxlength="160" required></label><label class="admin-field sm:col-span-2"><span>Isi notifikasi</span><textarea name="body" maxlength="4000" rows="4" required></textarea></label><p class="admin-form-error sm:col-span-2" role="alert" hidden></p><div class="sm:col-span-2"><button class="admin-button admin-button-primary" type="submit" ${schools.length ? '' : 'disabled'}>Simpan draf</button></div></form></section>${notifications.length ? `<section class="admin-section-block"><div class="admin-table-wrap"><table><thead><tr><th>Judul</th><th>Sekolah</th><th>Cakupan</th><th>Status</th><th>Penerima</th><th>Aksi</th></tr></thead><tbody>${notifications.map((item) => `<tr><td><strong>${escapeHtml(item.title)}</strong></td><td>${escapeHtml(schools.find((school) => Number(school.id) === Number(item.school_id))?.name ?? item.school_id)}</td><td>${escapeHtml(item.recipient_type)}</td><td>${escapeHtml(item.status)}</td><td>${Number(item.recipients_count ?? 0)}</td><td><div class="admin-row-actions"><button class="admin-link-button" type="button" data-notification-preview="${Number(item.id)}">Pratinjau</button>${item.status === 'draft' ? `<button class="admin-link-button" type="button" data-notification-edit="${Number(item.id)}">Ubah draf</button><button class="admin-link-button" type="button" data-notification-action="publish" data-id="${Number(item.id)}">Terbitkan</button>` : item.status === 'published' ? `<button class="admin-link-button is-danger" type="button" data-notification-action="cancel" data-id="${Number(item.id)}">Batalkan</button>` : ''}</div></td></tr>`).join('')}</tbody></table></div><p class="admin-cell-note">Halaman ${Number(data.current_page ?? 1)} dari ${Number(data.last_page ?? 1)}</p></section>` : '<section class="admin-section-block"><div class="admin-empty"><strong>Belum ada notifikasi darurat</strong><p>Draf akan tampil di sini.</p></div></section>'}`;
        applyAdminTailwind(view);
        view.querySelector('#emergency-notification-draft')?.addEventListener('submit', createEmergencyDraft);
        view.querySelectorAll('[data-notification-preview]').forEach((button) => button.addEventListener('click', async () => {
            try {
                const id = button.dataset.notificationPreview;
                const detail = unwrap(await request(`/api/admin/emergency/notifications/${id}`));
                const preview = unwrap(await request(`/api/admin/emergency/notifications/${id}/preview`));
                openSensitiveDialog('Pratinjau notifikasi darurat', `<div class="admin-dialog-heading"><p>${escapeHtml(detail.status)} · ${escapeHtml(preview.scope)}</p><h2 id="dialog-title">${escapeHtml(detail.title)}</h2><p>${escapeHtml(detail.body)}</p><p>${Number(preview.recipient_count)} penerima aktif.</p></div><div class="admin-dialog-actions mx-5 mb-5"><button class="admin-button admin-button-secondary" data-security-close type="button">Tutup</button></div>`);
            } catch (error) { showFeedback(error.message, 'error'); }
        }));
        view.querySelectorAll('[data-notification-edit]').forEach((button) => button.addEventListener('click', () => {
            const item = notifications.find((row) => Number(row.id) === Number(button.dataset.notificationEdit));
            const form = view.querySelector('#emergency-notification-draft');
            if (!item || !form) return;
            form.dataset.editId = item.id;
            for (const field of ['school_id', 'recipient_type', 'reason', 'title', 'body']) form.elements[field].value = item[field] ?? '';
            form.elements.recipient_ids.value = (item.recipient_ids ?? []).join(',');
            form.querySelector('[type="submit"]').textContent = 'Simpan perubahan draf';
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }));
        view.querySelectorAll('[data-notification-action]').forEach((button) => button.addEventListener('click', () => actOnEmergencyNotification(button.dataset.id, button.dataset.notificationAction)));
    }

    async function createEmergencyDraft(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const error = form.querySelector('[role="alert"]');
        const scope = form.elements.recipient_type.value;
        const recipientIds = form.elements.recipient_ids.value.split(',').map((value) => Number(value.trim())).filter((value) => Number.isInteger(value) && value > 0);
        const body = Object.fromEntries(new FormData(form).entries());
        if (scope === 'classes') body.recipient_ids = recipientIds; else delete body.recipient_ids;
        if (scope === 'classes' && recipientIds.length === 0) { error.textContent = 'Masukkan minimal satu ID kelas dari sekolah yang dipilih.'; error.hidden = false; return; }
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        error.hidden = true;
        try {
            const editing = form.dataset.editId;
            await request(editing ? `/api/admin/emergency/notifications/${editing}` : '/api/admin/emergency/notifications', { method: editing ? 'PATCH' : 'POST', body });
            showFeedback(editing ? 'Draf diperbarui.' : 'Draf disimpan. Periksa cakupan penerima sebelum publikasi.');
            await loadEmergencyNotifications();
        } catch (exception) { error.textContent = exception.message; error.hidden = false; }
        finally { submit.disabled = false; }
    }

    async function actOnEmergencyNotification(id, action) {
        try {
            const detail = unwrap(await request(`/api/admin/emergency/notifications/${id}`));
            const preview = action === 'publish' ? unwrap(await request(`/api/admin/emergency/notifications/${id}/preview`)) : null;
            dialogContent.dataset.sensitive = 'true';
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>${action === 'publish' ? `Pratinjau: ${Number(preview.recipient_count)} penerima aktif` : 'Pembatalan notifikasi'}</p><h2 id="dialog-title">${escapeHtml(detail.title)}</h2><p>${escapeHtml(detail.body)}</p></div><form id="emergency-notification-action" class="admin-form" data-id="${Number(id)}" data-action="${action}" data-configuration-hash="${action === 'publish' ? escapeHtml(preview.configuration_hash) : ''}"><label class="admin-field"><span>Alasan tindakan</span><textarea name="reason" minlength="8" maxlength="500" required></textarea></label><label class="admin-field"><span>Kode alasan audit</span><input name="reason_code" value="EMERGENCY_RESPONSE" maxlength="80" required></label><label class="admin-check-field"><input name="confirmed" type="checkbox" required><span>Saya memastikan isi dan cakupan penerima telah diperiksa.</span></label><p class="admin-form-error" role="alert" hidden></p><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-security-close>Batal</button><button class="admin-button admin-button-primary" type="submit">${action === 'publish' ? 'Terbitkan' : 'Batalkan'}</button></div></form>`;
            applyAdminTailwind(dialogContent);
            dialog.showModal();
            dialogContent.querySelector('#emergency-notification-action').addEventListener('submit', submitEmergencyNotificationAction, { once: true });
        } catch (error) { showFeedback(error.message, 'error'); }
    }

    async function submitEmergencyNotificationAction(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const id = form.dataset.id;
        const action = form.dataset.action;
        const reason = form.elements.reason.value.trim();
        const reasonCode = form.elements.reason_code.value.trim();
        const parameters = { confirmed: true, reason_code: reasonCode, reason };
        if (action === 'publish') parameters.configuration_hash = form.dataset.configurationHash;
        const error = form.querySelector('[role="alert"]');
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const credentials = await collectStepUpCredentials(action === 'publish' ? 'Verifikasi publikasi notifikasi darurat' : 'Verifikasi pembatalan notifikasi darurat');
            if (!credentials) return;
            let grant;
            try {
                grant = await issueSecurityGrant(`admin.emergency.notification.${action}`, 'emergency_notification', id, parameters, credentials.password, credentials.code);
            } finally {
                credentials.password = '';
                credentials.code = '';
            }
            await request(`/api/admin/emergency/notifications/${id}/${action}`, { method: 'POST', body: { step_up_grant: grant, confirmed: true, reason, reason_code: reasonCode, ...(action === 'publish' ? { configuration_hash: form.dataset.configurationHash } : {}) } });
            dialog.close();
            showFeedback(action === 'publish' ? 'Notifikasi darurat diterbitkan.' : 'Notifikasi darurat dibatalkan.');
            await loadEmergencyNotifications();
        } catch (exception) { error.textContent = exception.message; error.hidden = false; button.disabled = false; }
    }

    function renderEmergencyContent(data, filters = {}) {
        const items = Array.isArray(data.items) ? data.items : [];
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<section class="admin-section-block"><div class="admin-section-heading"><div><h2>Kontrol akses konten</h2><p>Pembatasan sementara tidak mengubah isi, status publikasi, progres, jawaban, atau nilai.</p></div></div><form id="emergency-content-filters" class="admin-form-grid mb-5"><label class="admin-field"><span>Cari judul</span><input name="search" value="${escapeHtml(filters.search ?? '')}" maxlength="120"></label><label class="admin-field"><span>Jenis</span><select name="type"><option value="">Semua konten</option><option value="material" ${filters.type === 'material' ? 'selected' : ''}>Materi</option><option value="evaluation" ${filters.type === 'evaluation' ? 'selected' : ''}>Evaluasi</option></select></label><label class="admin-field"><span>Status pembatasan</span><select name="status"><option value="all" ${!filters.status || filters.status === 'all' ? 'selected' : ''}>Semua</option><option value="restricted" ${filters.status === 'restricted' ? 'selected' : ''}>Dibatasi</option><option value="available" ${filters.status === 'available' ? 'selected' : ''}>Tidak dibatasi</option></select></label><div class="flex items-end"><button class="admin-button admin-button-secondary" type="submit">Terapkan</button></div></form>${items.length ? `<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Konten</th><th>Kelas</th><th>Jenis</th><th>Status akademik</th><th>Akses</th><th>Aksi</th></tr></thead><tbody>${items.map((item) => `<tr><td><strong>${escapeHtml(item.title)}</strong><small class="admin-cell-note">${escapeHtml(item.academic_year ?? 'Tahun ajaran belum tersedia')}</small></td><td>${escapeHtml(item.class ?? 'Kelas tidak tersedia')}</td><td>${item.type === 'material' ? 'Materi' : 'Evaluasi'}</td><td>${escapeHtml(item.status)}</td><td>${item.is_restricted ? 'Dibatasi' : 'Tersedia'}</td><td><button type="button" class="admin-link-button" data-emergency-detail="${item.type}:${Number(item.id)}">Detail dan dampak</button></td></tr>`).join('')}</tbody></table></div>` : '<div class="admin-empty"><strong>Tidak ada konten</strong><p>Ubah filter atau periksa kembali data akademik.</p></div>'}</section>`;
        applyAdminTailwind(view);
        view.querySelector('#emergency-content-filters')?.addEventListener('submit', async (event) => { event.preventDefault(); const values = Object.fromEntries(new FormData(event.currentTarget).entries()); await loadEmergencyContent(values); });
        view.querySelectorAll('[data-emergency-detail]').forEach((button) => button.addEventListener('click', async () => {
            const [type, id] = button.dataset.emergencyDetail.split(':');
            const detail = unwrap(await request(`/api/admin/emergency/content/${type}/${id}`));
            openEmergencyContentDetail(detail);
        }));
    }

    function openEmergencyContentDetail(item) {
        const restricted = item.is_restricted;
        const action = restricted ? 'restore' : 'restrict';
        const title = restricted ? 'Pulihkan akses konten' : 'Batasi akses konten';
        dialogContent.dataset.sensitive = 'true';
        dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>${item.type === 'material' ? 'Materi' : 'Evaluasi'} · ${escapeHtml(item.class ?? 'Kelas')}</p><h2 id="dialog-title">${escapeHtml(item.title)}</h2><p>Konten asli, jadwal, attempt, jawaban terkonfirmasi, dan nilai tetap dipertahankan.</p></div><dl class="admin-monitoring-profile"><div><dt>Status publikasi</dt><dd>${escapeHtml(item.status)}</dd></div><div><dt>Siswa aktif terdampak</dt><dd>${Number(item.impact?.active_students ?? 0)}</dd></div>${item.type === 'evaluation' ? `<div><dt>Attempt berjalan dipertahankan</dt><dd>${Number(item.impact?.in_progress_attempts ?? 0)}</dd></div><div><dt>Attempt terkumpul dipertahankan</dt><dd>${Number(item.impact?.submitted_attempts_preserved ?? 0)}</dd></div>` : ''}${item.restriction_reason ? `<div><dt>Alasan pembatasan terakhir</dt><dd>${escapeHtml(item.restriction_reason)}</dd></div>` : ''}</dl><form id="emergency-content-action" class="admin-form mx-5 mb-5 sm:mx-7" data-type="${item.type}" data-id="${Number(item.id)}" data-action="${action}"><label class="admin-field"><span>Alasan tindakan</span><textarea name="reason" minlength="8" maxlength="500" required></textarea></label><label class="admin-field"><span>Kode alasan audit</span><select name="reason_code"><option>SAFETY_REVIEW</option><option>CONTENT_RISK</option><option>POLICY_REVIEW</option></select></label><label class="admin-check-field"><input name="confirmed" type="checkbox" required><span>Saya memahami tindakan ini membatasi akses sementara tanpa menghapus atau mengubah konten akademik.</span></label><div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-security-close>Batal</button><button class="admin-button ${restricted ? 'admin-button-secondary' : 'admin-button-primary'}" type="submit">${title}</button></div></form>`;
        applyAdminTailwind(dialogContent);
        dialogContent.querySelector('#emergency-content-action').addEventListener('submit', submitEmergencyContentAction, { once: true });
        dialog.showModal();
    }

    async function submitEmergencyContentAction(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const errorBox = form.querySelector('[role="alert"]');
        const submit = form.querySelector('[type="submit"]');
        const type = form.dataset.type;
        const id = form.dataset.id;
        const action = form.dataset.action;
        const reason = form.elements.reason.value.trim();
        const reasonCode = form.elements.reason_code.value;
        const parameters = { confirmed: true, reason_code: reasonCode, reason };
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            const credentials = await collectStepUpCredentials(action === 'restrict' ? 'Verifikasi pembatasan konten' : 'Verifikasi pemulihan konten');
            if (!credentials) return;
            const operation = `admin.emergency.content.${action}`;
            let grant;
            try {
                grant = await issueSecurityGrant(operation, type, id, parameters, credentials.password, credentials.code);
            } finally {
                credentials.password = '';
                credentials.code = '';
            }
            await request(`/api/admin/emergency/content/${type}/${id}/${action}`, { method: 'POST', body: { step_up_grant: grant, confirmed: true, reason, reason_code: reasonCode } });
            dialog.close();
            showFeedback(action === 'restrict' ? 'Akses konten dibatasi.' : 'Akses konten dipulihkan.');
            await loadEmergencyContent();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
        }
    }

    function renderSecurityOverview(data) {
        view.setAttribute('aria-busy', 'false');
        const events = Array.isArray(data.recent_security_events) ? data.recent_security_events : [];
        view.innerHTML = `
            <section class="admin-stat-grid" aria-label="Status keamanan">
                <article class="admin-stat"><span>MFA administrator</span><strong>${data.mfa?.enabled ? 'Aktif' : 'Belum aktif'}</strong><small>${data.mfa?.enabled ? `Terdaftar ${escapeHtml(data.mfa.enrolled_at ?? '')}` : 'Enrolmen diperlukan sebelum workspace tersedia'}</small></article>
                <article class="admin-stat"><span>Sesi ini</span><strong>${data.current_session_verified ? 'Terverifikasi' : 'Tidak terverifikasi'}</strong><small>Verifikasi server untuk sesi Website saat ini</small></article>
            </section>
            <section class="admin-section-block"><div class="admin-section-heading"><div><h2>Keamanan akun</h2><p>Perubahan sensitif meminta kata sandi dan TOTP terbaru, lalu mengakhiri sesi dan token lama.</p></div></div>
                <div class="flex flex-wrap gap-2"><button class="admin-button admin-button-secondary" data-admin-security-action="password" type="button">Ubah kata sandi</button>${data.mfa?.enabled ? '<button class="admin-button admin-button-secondary" data-admin-security-action="mfa" type="button">Ganti authenticator</button><button class="admin-button admin-button-secondary" data-admin-security-action="recovery" type="button">Buat ulang recovery codes</button>' : ''}</div>
            </section>
            <section class="admin-section-block"><div class="admin-section-heading"><div><h2>Aksi yang ditahan</h2><p>Operasi berikut tetap nonaktif sampai reauth berbasis aksi dan audit wajib tersedia.</p></div></div>
                <ul class="grid gap-2 sm:grid-cols-2">${Object.entries(data.high_impact_actions ?? {}).map(([key, enabled]) => `<li class="rounded-lg bg-ak-paper p-3 text-sm"><strong>${escapeHtml(key.replaceAll('_', ' '))}</strong><span class="ml-2">${enabled ? 'Tersedia' : 'Ditahan'}</span></li>`).join('')}</ul>
            </section>
            <section class="admin-section-block"><div class="admin-section-heading"><div><h2>Aktivitas keamanan terbaru</h2><p>Catatan MFA untuk akun administrator ini.</p></div><a class="admin-text-link" href="/admin/audit-log">Buka log audit</a></div>
                ${events.length ? `<div class="admin-table-wrap"><table><thead><tr><th>Aksi</th><th>Hasil</th><th>Waktu</th></tr></thead><tbody>${events.map((event) => `<tr><td>${escapeHtml(event.action)}</td><td>${escapeHtml(event.outcome)}</td><td>${escapeHtml(event.created_at)}</td></tr>`).join('')}</tbody></table></div>` : '<div class="admin-empty"><strong>Belum ada aktivitas keamanan</strong><p>Peristiwa akan muncul setelah skema keamanan diterapkan.</p></div>'}
            </section>`;
        applyAdminTailwind(view);
    }

    function renderAuditLog(data, filters = {}) {
        const events = Array.isArray(data.data) ? data.data : [];
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<section class="admin-section-block"><div class="admin-section-heading"><div><h2>Peristiwa tercatat</h2><p>Metadata hanya menampilkan ringkasan aman; nilai rahasia dan jawaban pribadi tidak disertakan.</p></div></div><form id="audit-filter-form" class="admin-form-grid mb-5"><label class="admin-field"><span>Cari aksi, target, alasan, atau correlation ID</span><input name="search" maxlength="120" value="${escapeHtml(filters.search ?? '')}"></label><label class="admin-field"><span>Hasil</span><select name="outcome"><option value="">Semua hasil</option>${['success', 'denied', 'failed', 'challenge_required'].map((value) => `<option value="${value}" ${filters.outcome === value ? 'selected' : ''}>${value}</option>`).join('')}</select></label><label class="admin-field"><span>Aktivitas</span><select name="scope"><option value="all" ${filters.scope !== 'emergency' ? 'selected' : ''}>Semua audit</option><option value="emergency" ${filters.scope === 'emergency' ? 'selected' : ''}>Aktivitas darurat</option></select></label><div class="flex items-end"><button class="admin-button admin-button-primary" type="submit">Terapkan filter</button></div></form>${events.length ? `<div class="admin-table-wrap"><table><thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Target</th><th>Hasil</th><th>Detail</th></tr></thead><tbody>${events.map((event) => `<tr><td>${escapeHtml(event.created_at)}</td><td>${escapeHtml(event.actor_role ?? 'Sistem')} Â· ${escapeHtml(event.actor_id ?? '-')}</td><td>${escapeHtml(event.action)}</td><td>${escapeHtml(event.target_type ?? '-')} ${escapeHtml(event.target_id ?? '')}</td><td>${escapeHtml(event.outcome)}</td><td><button class="admin-link-button" data-audit-id="${event.id}" type="button">Lihat</button></td></tr>`).join('')}</tbody></table></div><p class="admin-cell-note">Halaman ${Number(data.current_page ?? 1)} dari ${Number(data.last_page ?? 1)}</p>` : '<div class="admin-empty"><strong>Tidak ada peristiwa yang cocok</strong><p>Ubah atau hapus filter pencarian.</p></div>'}</section>`;
        applyAdminTailwind(view);
        view.querySelector('#audit-filter-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const values = Object.fromEntries(new FormData(event.currentTarget).entries());
            const query = new URLSearchParams();
            Object.entries(values).forEach(([key, value]) => { if (value) query.set(key, value); });
            try {
                const endpoint = section === 'emergency-activity' ? '/api/admin/emergency/activity' : '/api/admin/audit-events';
                if (section === 'emergency-activity') query.set('scope', 'emergency');
                renderAuditLog(unwrap(await request(`${endpoint}?${query}`)), { ...values, scope: section === 'emergency-activity' ? 'emergency' : values.scope });
            } catch (error) {
                showFeedback(error.message, 'error');
            }
        });
        view.querySelectorAll('[data-audit-id]').forEach((button) => button.addEventListener('click', () => openAuditEvent(button.dataset.auditId)));
    }

    async function openAuditEvent(id) {
        openSensitiveDialog('Detail log audit', '<div class="admin-loading" role="status">Memuat detail peristiwa…</div>');
        try {
            const event = unwrap(await request(`/api/admin/audit-events/${encodeURIComponent(id)}`));
            const metadata = event.metadata ?? {};
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Peristiwa #${Number(event.id)}</p><h2 id="dialog-title">${escapeHtml(event.action)}</h2></div><dl class="grid gap-2 px-5 sm:px-7">${[['Waktu', event.created_at], ['Aktor', `${event.actor_role ?? 'Sistem'} · ${event.actor_id ?? '-'}`], ['Target', `${event.target_type ?? '-'} ${event.target_id ?? ''}`], ['Alasan', event.reason ?? '-'], ['Hasil', event.outcome], ['Correlation ID', event.correlation_id], ['Metadata aman', JSON.stringify(metadata)]].map(([label, value]) => `<div class="rounded-lg bg-ak-paper p-3"><dt class="text-xs text-ak-muted">${escapeHtml(label)}</dt><dd class="mt-1 break-all text-sm">${escapeHtml(value)}</dd></div>`).join('')}</dl><div class="admin-dialog-actions mx-5 mb-5 sm:mx-7"><button class="admin-button admin-button-secondary" data-security-close type="button">Tutup</button></div>`;
            applyAdminTailwind(dialogContent);
        } catch (error) {
            dialogContent.innerHTML = `<div class="admin-state admin-state-error" role="alert"><strong>Detail belum dapat dimuat</strong><p>${escapeHtml(error.message)}</p><button class="admin-button admin-button-secondary" data-security-close type="button">Tutup</button></div>`;
            applyAdminTailwind(dialogContent);
        }
    }

    function renderSessions(data) {
        const sessions = Array.isArray(data.sessions) ? data.sessions : [];
        const tokens = Array.isArray(data.tokens) ? data.tokens : [];
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<section class="admin-section-block"><div class="admin-section-heading"><div><h2>Sesi Website</h2><p>Isi sesi tidak dikirim ke browser. Sesi aktif tidak dapat dicabut dari dirinya sendiri.</p></div></div>${sessions.length ? `<ul class="grid gap-2">${sessions.map((item) => `<li class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-ak-paper p-4 text-sm"><span>Website Â· ${item.is_current ? 'perangkat ini' : 'sesi lain'} Â· aktivitas terakhir ${escapeHtml(item.last_activity)}</span>${item.is_current ? '<span class="font-medium text-ak-muted">Sesi aktif</span>' : `<button class="admin-button admin-button-secondary" data-revoke-type="web_session" data-revoke-id="${escapeHtml(item.reference)}" type="button">Cabut sesi</button>`}</li>`).join('')}</ul>` : '<div class="admin-empty"><strong>Tidak ada sesi Website tercatat</strong><p>Periksa kembali setelah sesi tersimpan.</p></div>'}</section><section class="admin-section-block"><div class="admin-section-heading"><div><h2>Token API</h2><p>Nilai token tidak ditampilkan.</p></div></div>${tokens.length ? `<ul class="grid gap-2">${tokens.map((item) => `<li class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-ak-paper p-4 text-sm"><span><strong>${escapeHtml(item.label)}</strong><span class="mt-1 block">Dibuat ${escapeHtml(item.created_at)} Â· digunakan ${escapeHtml(item.last_used_at ?? 'belum tercatat')} Â· berakhir ${escapeHtml(item.expires_at ?? 'sesuai kebijakan token')}</span></span>${item.is_current ? '<span class="font-medium text-ak-muted">Token aktif</span>' : `<button class="admin-button admin-button-secondary" data-revoke-type="api_token" data-revoke-id="${escapeHtml(item.id)}" type="button">Cabut token</button>`}</li>`).join('')}</ul>` : '<div class="admin-empty"><strong>Tidak ada token API aktif</strong><p>Token yang dicabut atau kedaluwarsa tidak ditampilkan.</p></div>'}<button class="admin-button admin-button-secondary mt-4" data-revoke-type="others" data-revoke-id="${escapeHtml(data.account_id ?? '')}" type="button">Cabut sesi dan token lain</button></section>`;
        applyAdminTailwind(view);
    }

    async function loadAdminProfile() {
        const payload = await request('/api/user');
        const user = unwrap(payload);
        view.setAttribute('aria-busy', 'false');
        view.innerHTML = `<form id="admin-profile-form" class="admin-form max-w-2xl rounded-xl border border-ak-line bg-white p-5 sm:p-7"><label class="admin-field"><span>Nama yang ditampilkan</span><input name="name" value="${escapeHtml(user.name ?? '')}" maxlength="255" required></label><label class="admin-field mt-4"><span>Email akun</span><input value="${escapeHtml(user.email ?? '')}" readonly aria-describedby="admin-profile-email-note"><small id="admin-profile-email-note" class="text-sm font-normal text-ak-muted">Perubahan email dan kata sandi memerlukan alur verifikasi khusus dan tidak tersedia di sini.</small></label><div class="admin-dialog-actions"><button class="admin-button admin-button-primary" type="submit">Simpan nama</button></div></form>`;
        applyAdminTailwind(view);
        view.querySelector('#admin-profile-form').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const button = form.querySelector('[type="submit"]');
            button.disabled = true;
            try {
                const saved = unwrap(await request('/api/admin/profile', { method: 'PATCH', body: { name: form.elements.name.value.trim() } }));
                form.elements.name.value = saved.name;
                document.querySelector('.sticky strong')?.replaceChildren(document.createTextNode(saved.name));
                showFeedback('Nama profil berhasil diperbarui.');
            } catch (error) {
                showFeedback(error.message, 'error');
            } finally {
                button.disabled = false;
            }
        });
    }

    async function loadOverview() {
        const [dashboardPayload, schoolsPayload] = await Promise.all([
            request('/api/admin/dashboard'),
            request('/api/admin/schools'),
        ]);
        const dashboard = unwrap(dashboardPayload);
        const schools = listData(schoolsPayload);
        view.setAttribute('aria-busy', 'false');

        const stats = [
            ['Sekolah aktif', dashboard.schools?.active, `${dashboard.schools?.total ?? 0} terdaftar`],
            ['Pengguna aktif', dashboard.users?.active, `${dashboard.users?.total ?? 0} akun`],
            ['Siswa', dashboard.students?.active, `${dashboard.students?.total ?? 0} akun siswa`],
            ['Guru', dashboard.teachers?.active, `${dashboard.teachers?.total ?? 0} akun guru`],
            ['Kelas aktif', dashboard.classes?.active, `${dashboard.classes?.total ?? 0} kelas`],
        ];

        const currentYears = dashboard.academic_years?.current_by_school ?? [];
        view.innerHTML = `
            <section class="admin-stat-grid" aria-label="Ringkasan data">
                ${stats.map(([label, value, note]) => `<article class="admin-stat"><span>${escapeHtml(label)}</span><strong>${Number(value ?? 0).toLocaleString('id-ID')}</strong><small>${escapeHtml(note)}</small></article>`).join('')}
            </section>
            <section class="admin-section-block">
                <div class="admin-section-heading"><div><h2>Tahun ajaran berjalan</h2><p>Status periode aktif pada tiap sekolah.</p></div><a class="admin-text-link" href="/admin/academic-years">Kelola tahun ajaran</a></div>
                ${currentYears.length ? `<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Sekolah</th><th>Tahun ajaran</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead><tbody>${currentYears.map((year) => `<tr><td><strong>${escapeHtml(year.school?.name)}</strong><small class="admin-cell-note">${escapeHtml(year.school?.code ?? '')}</small></td><td>${escapeHtml(year.name)}</td><td>${formatDate(year.start_date)}</td><td>${formatDate(year.end_date)}</td><td>${statusPill(true, 'Berjalan')}</td></tr>`).join('')}</tbody></table></div>` : '<div class="admin-empty"><strong>Belum ada tahun ajaran berjalan</strong><p>Tetapkan tahun ajaran berjalan agar data kelas dapat dikelola.</p><a class="admin-button admin-button-primary" href="/admin/academic-years">Atur tahun ajaran</a></div>'}
            </section>
            <section class="admin-section-block">
                <div class="admin-section-heading"><div><h2>Akses cepat</h2><p>Lanjutkan ke data yang perlu dikelola.</p></div></div>
                <div class="admin-quick-links"><a href="/admin/students"><strong>Akun siswa</strong><span>Kelola akses dan data siswa</span></a><a href="/admin/teachers"><strong>Akun guru</strong><span>Kelola akun pengajar</span></a><a href="/admin/classes"><strong>Kelas</strong><span>Atur kelas dan penugasan</span></a><a href="/admin/subjects"><strong>Mata pelajaran</strong><span>Kelola mata pelajaran</span></a></div>
            </section>
            ${schools.length === 0 ? '<p class="admin-inline-note">Belum ada sekolah aktif. Tambahkan data sekolah sebelum membuat akun atau kelas.</p>' : ''}`;
    }

    function listingUrl(pageUrl = null) {
        if (pageUrl) return pageUrl;
        const config = pageConfig[section];
        const params = new URLSearchParams();
        const status = document.querySelector('#admin-status-filter')?.value;
        const query = document.querySelector('#admin-search')?.value.trim();
        if (status != null && status !== '' && ['students', 'teachers', 'subjects', 'monitoring-students', 'monitoring-teachers'].includes(section)) params.set('is_active', status);
        if (query && ['students', 'teachers', 'subjects', 'monitoring-students', 'monitoring-teachers'].includes(section)) params.set('search', query);
        return `${config.endpoint}${params.size ? `?${params}` : ''}`;
    }

    function cellRow(item) {
        const school = item.school?.name ?? '-';
        const active = Boolean(item.is_active);
        if (pageConfig[section]?.readOnly) {
            return `<td><strong>${escapeHtml(item.name)}</strong><small class="admin-cell-note">${escapeHtml(item.email)}</small></td><td>${escapeHtml(school)}</td><td>${statusPill(active)}</td><td><button class="admin-link-button" data-action="monitor" data-id="${item.id}" aria-label="Lihat ringkasan ${escapeHtml(item.name)}">Lihat ringkasan</button></td>`;
        }
        if (section === 'students' || section === 'teachers') {
            return `<td><strong>${escapeHtml(item.name)}</strong><small class="admin-cell-note">${escapeHtml(item.email)}</small></td><td>${escapeHtml(school)}</td><td>${statusPill(active)}</td><td><div class="admin-row-actions"><button class="admin-link-button" data-action="edit" data-id="${item.id}">Ubah</button><button class="admin-link-button" data-action="sessions" data-id="${item.id}">Sesi akses</button><button class="admin-link-button ${active ? 'is-danger' : ''}" data-action="toggle" data-id="${item.id}" data-active="${active}">${active ? 'Nonaktifkan' : 'Aktifkan'}</button></div></td>`;
        }
        if (section === 'classes') {
            return `<td><strong>${escapeHtml(item.name)}</strong><small class="admin-cell-note">Tingkat ${escapeHtml(item.grade_level)}</small></td><td>${escapeHtml(school)}</td><td>${escapeHtml(item.academic_year)}</td><td>${statusPill(active)}</td><td><div class="admin-row-actions"><button class="admin-link-button" data-action="manage" data-id="${item.id}" data-name="${escapeHtml(item.name)}" data-school="${item.school_id}">Kelola isi</button><button class="admin-link-button" data-action="edit" data-id="${item.id}">Ubah</button><button class="admin-link-button is-danger" data-action="toggle" data-id="${item.id}" data-active="${active}" ${active ? '' : 'disabled'}>Nonaktifkan</button></div></td>`;
        }
        if (section === 'subjects') {
            return `<td><strong>${escapeHtml(item.name)}</strong><small class="admin-cell-note">${escapeHtml(item.code)}</small></td><td>${escapeHtml(school)}</td><td>${statusPill(active)}</td><td><div class="admin-row-actions"><button class="admin-link-button" data-action="edit" data-id="${item.id}">Ubah</button><button class="admin-link-button ${active ? 'is-danger' : ''}" data-action="toggle" data-id="${item.id}" data-active="${active}">${active ? 'Nonaktifkan' : 'Aktifkan'}</button></div></td>`;
        }
        return `<td><strong>${escapeHtml(item.name)}</strong></td><td>${escapeHtml(school)}</td><td>${formatDate(item.start_date)} – ${formatDate(item.end_date)}</td><td>${item.is_current ? statusPill(true, 'Berjalan') : statusPill(active)}</td><td><div class="admin-row-actions"><button class="admin-link-button" data-action="edit" data-id="${item.id}">Ubah</button>${item.is_current ? '' : `<button class="admin-link-button" data-action="switch-year" data-id="${item.id}" ${active ? '' : 'disabled'}>Jadikan berjalan</button>`}<button class="admin-link-button ${active ? 'is-danger' : ''}" data-action="toggle" data-id="${item.id}" data-active="${active}" ${item.is_current ? 'disabled' : ''}>${active ? 'Nonaktifkan' : 'Aktifkan'}</button></div></td>`;
    }

    async function loadListing(pageUrl = null) {
        const config = pageConfig[section];
        state.pageUrl = pageUrl;
        const url = listingUrl(pageUrl);
        state.currentUrl = url;
        setLoading();
        try {
            const payload = await request(url);
            const data = unwrap(payload);
            const rows = Array.isArray(data) ? data : (data?.data ?? []);
            const meta = Array.isArray(data) ? null : data;
            state.rows = rows;
            view.setAttribute('aria-busy', 'false');
            headingActions.innerHTML = config.readOnly ? '' : `<button type="button" class="admin-button admin-button-primary" data-action="create">Tambah ${escapeHtml(config.singular)}</button>`;
            renderListing(rows, meta);
        } catch (error) {
            showPageError(error, () => loadListing(pageUrl));
        }
    }

    function renderListing(rows, meta = null) {
        const config = pageConfig[section];
        const headers = config.readOnly
            ? ['Nama dan email', 'Sekolah', 'Status akun', 'Ringkasan']
            : section === 'students' || section === 'teachers'
            ? ['Nama dan email', 'Sekolah', 'Status', 'Aksi']
            : section === 'classes'
                ? ['Kelas', 'Sekolah', 'Tahun ajaran', 'Status', 'Aksi']
                : section === 'subjects'
                    ? ['Mata pelajaran', 'Sekolah', 'Status', 'Aksi']
                    : ['Tahun ajaran', 'Sekolah', 'Periode', 'Status', 'Aksi'];
        const filter = ['students', 'teachers', 'subjects', 'monitoring-students', 'monitoring-teachers'].includes(section)
            ? `<label class="admin-filter">Status<select id="admin-status-filter"><option value="">Semua</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label>` : '';
        const search = `<label class="admin-search"><span class="visually-hidden">Cari ${escapeHtml(config.plural)}</span><input id="admin-search" type="search" placeholder="Cari ${escapeHtml(config.plural)}" autocomplete="off"></label>`;
        const pagination = meta?.last_page > 1 ? `<div class="admin-pagination"><span>Halaman ${meta.current_page} dari ${meta.last_page}, ${meta.total} data</span><div><button class="admin-button admin-button-secondary" data-page="${meta.current_page - 1}" ${meta.current_page <= 1 ? 'disabled' : ''}>Sebelumnya</button><button class="admin-button admin-button-secondary" data-page="${meta.current_page + 1}" ${meta.current_page >= meta.last_page ? 'disabled' : ''}>Berikutnya</button></div></div>` : '';
        view.innerHTML = `
            <div class="admin-list-toolbar">${search}${filter}</div>
            ${section === 'academic-years' ? '<p class="admin-inline-note mb-4">Pergantian memerlukan pratinjau dampak, kata sandi, dan kode authenticator terbaru.</p>' : ''}
            ${rows.length ? `<div class="admin-table-wrap"><table class="admin-table"><thead><tr>${headers.map((header) => `<th scope="col">${header}</th>`).join('')}</tr></thead><tbody id="admin-table-body">${rows.map((item) => `<tr data-search="${escapeHtml([item.name, item.email, item.code, item.school?.name, item.academic_year].filter(Boolean).join(' ').toLowerCase())}">${cellRow(item)}</tr>`).join('')}</tbody></table></div>${pagination}` : `<div class="admin-empty"><strong>Belum ada ${escapeHtml(config.plural)}</strong><p>${config.readOnly ? 'Belum ada akun untuk ditampilkan pada monitoring.' : 'Tambahkan data pertama untuk mulai mengelolanya.'}</p>${config.readOnly ? '' : `<button type="button" class="admin-button admin-button-primary" data-action="create">Tambah ${escapeHtml(config.singular)}</button>`}</div>`}`;

        const params = new URLSearchParams(state.currentUrl?.split('?')[1] ?? '');
        const searchInput = document.querySelector('#admin-search');
        if (searchInput && ['students', 'teachers', 'subjects', 'monitoring-students', 'monitoring-teachers'].includes(section)) searchInput.value = params.get('search') ?? '';
        const statusInput = document.querySelector('#admin-status-filter');
        if (statusInput) statusInput.value = params.get('is_active') ?? '';

        let searchTimer;
        document.querySelector('#admin-search')?.addEventListener('input', (event) => {
            const serverSearch = ['students', 'teachers', 'subjects', 'monitoring-students', 'monitoring-teachers'].includes(section);
            if (serverSearch) {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(() => loadListing(), 250);
                return;
            }
            const query = event.target.value.trim().toLocaleLowerCase('id-ID');
            document.querySelectorAll('#admin-table-body tr').forEach((row) => { row.hidden = !row.dataset.search.includes(query); });
        });
        document.querySelector('#admin-status-filter')?.addEventListener('change', () => loadListing());
        view.querySelectorAll('[data-page]').forEach((button) => button.addEventListener('click', () => {
            const next = Number(button.dataset.page);
            if (next >= 1) {
                const params = new URLSearchParams(state.currentUrl?.split('?')[1] ?? '');
                params.set('page', String(next));
                loadListing(`${pageConfig[section].endpoint}?${params}`);
            }
        }));
    }

    function optionsHtml(items, selected, emptyLabel) {
        return `<option value="">${escapeHtml(emptyLabel)}</option>${items.map((item) => `<option value="${item.id}" ${String(item.id) === String(selected ?? '') ? 'selected' : ''}>${escapeHtml(item.name)}${item.code ? ` (${escapeHtml(item.code)})` : ''}</option>`).join('')}`;
    }

    function fieldHtml({ name, label, type = 'text', value = '', required = false, help = '', options = null }) {
        const requiredAttr = required ? 'required' : '';
        const helpHtml = help ? `<small class="admin-field-help">${escapeHtml(help)}</small>` : '';
        if (type === 'select') return `<label class="admin-field"><span>${escapeHtml(label)}${required ? ' *' : ''}</span><select name="${name}" ${requiredAttr}>${options}</select>${helpHtml}</label>`;
        if (type === 'checkbox') return `<label class="admin-check-field"><input type="checkbox" name="${name}" value="1" ${value ? 'checked' : ''}><span>${escapeHtml(label)}</span>${helpHtml}</label>`;
        return `<label class="admin-field"><span>${escapeHtml(label)}${required ? ' *' : ''}</span><input name="${name}" type="${type}" value="${escapeHtml(value)}" ${requiredAttr} ${type === 'password' ? 'autocomplete="new-password"' : ''}>${helpHtml}</label>`;
    }

    function openForm(type, item = null) {
        const editing = Boolean(item);
        const schoolSelect = fieldHtml({ name: 'school_id', label: 'Sekolah', type: 'select', required: true, value: item?.school_id, options: optionsHtml(state.schools, item?.school_id, 'Pilih sekolah') });
        const yearItems = state.academicYears.filter((year) => !item?.school_id || Number(year.school_id) === Number(item.school_id));
        const yearSelect = fieldHtml({ name: 'academic_year', label: 'Tahun ajaran', type: 'select', required: true, value: item?.academic_year, options: optionsHtml(yearItems.map((year) => ({ id: year.name, name: year.name })), item?.academic_year, 'Pilih tahun ajaran aktif') });
        let fields = '';
        let title = '';

        if (type === 'student' || type === 'teacher') {
            const label = type === 'student' ? 'siswa' : 'guru';
            title = `${editing ? 'Ubah' : 'Tambah'} akun ${label}`;
            fields = `${schoolSelect}${fieldHtml({ name: 'name', label: 'Nama lengkap', value: item?.name ?? '', required: true })}${fieldHtml({ name: 'email', label: 'Email', type: 'email', value: item?.email ?? '', required: true })}${fieldHtml({ name: 'password', label: editing ? 'Kata sandi baru (opsional)' : 'Kata sandi sementara', type: 'password', required: !editing, help: editing ? 'Kosongkan jika tidak ingin mengganti kata sandi.' : 'Minimal 8 karakter. Berikan kata sandi awal secara aman.' })}<label class="admin-field"><span>Kata sandi administrator saat ini</span><input name="admin_current_password" type="password" autocomplete="current-password" required></label><label class="admin-field"><span>Kode authenticator terbaru</span><input name="admin_current_code" inputmode="numeric" autocomplete="one-time-code" required minlength="6" maxlength="32"></label>`;
        } else if (type === 'class') {
            title = `${editing ? 'Ubah' : 'Tambah'} kelas`;
            fields = `${schoolSelect}${fieldHtml({ name: 'name', label: 'Nama kelas', value: item?.name ?? '', required: true })}${fieldHtml({ name: 'grade_level', label: 'Tingkat', value: item?.grade_level ?? '', required: true, help: 'Contoh: VII, VIII, IX, X, XI, atau XII.' })}${yearSelect}<label class="admin-field"><span>Keterangan</span><textarea name="description" rows="3" maxlength="1000">${escapeHtml(item?.description ?? '')}</textarea></label>`;
        } else if (type === 'subject') {
            title = `${editing ? 'Ubah' : 'Tambah'} mata pelajaran`;
            fields = `${schoolSelect}${fieldHtml({ name: 'code', label: 'Kode mata pelajaran', value: item?.code ?? '', required: true })}${fieldHtml({ name: 'name', label: 'Nama mata pelajaran', value: item?.name ?? '', required: true })}<label class="admin-field"><span>Keterangan</span><textarea name="description" rows="3" maxlength="5000">${escapeHtml(item?.description ?? '')}</textarea></label>`;
        } else {
            title = `${editing ? 'Ubah' : 'Tambah'} tahun ajaran`;
            fields = `${schoolSelect}${fieldHtml({ name: 'name', label: 'Nama tahun ajaran', value: item?.name ?? '', required: true, help: 'Gunakan format 2026/2027.' })}${fieldHtml({ name: 'start_date', label: 'Tanggal mulai', type: 'date', value: item?.start_date ?? '' })}${fieldHtml({ name: 'end_date', label: 'Tanggal selesai', type: 'date', value: item?.end_date ?? '' })}<p class="admin-inline-note sm:col-span-2">Tahun ajaran berjalan tidak dapat diganti dari workspace ini sampai tersedia verifikasi keamanan tambahan.</p>`;
        }

        dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Data administrator</p><h2 id="dialog-title">${escapeHtml(title)}</h2><p>Kolom bertanda * wajib diisi.</p></div><form class="admin-form" id="record-form" data-type="${type}" data-id="${item?.id ?? ''}"><div class="admin-form-grid">${fields}</div><div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Batal</button><button type="submit" class="admin-button admin-button-primary">${editing ? 'Simpan perubahan' : 'Simpan data'}</button></div></form>`;
        dialog.showModal();
        dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());

        const schoolField = dialogContent.querySelector('[name="school_id"]');
        schoolField?.addEventListener('change', () => {
            if (type !== 'class') return;
            const select = dialogContent.querySelector('[name="academic_year"]');
            const available = state.academicYears.filter((year) => String(year.school_id) === schoolField.value);
            select.innerHTML = optionsHtml(available.map((year) => ({ id: year.name, name: year.name })), '', 'Pilih tahun ajaran aktif');
        });
    }

    async function saveRecord(form) {
        const type = form.dataset.type;
        const id = form.dataset.id;
        const values = Object.fromEntries(new FormData(form).entries());
        const adminPassword = values.admin_current_password;
        const adminCode = values.admin_current_code;
        delete values.admin_current_password;
        delete values.admin_current_code;
        if (type === 'student' || type === 'teacher') {
            if (id && !values.password) delete values.password;
        }

        const paths = {
            student: id ? `/api/admin/students/${id}` : '/api/admin/students',
            teacher: id ? `/api/admin/teachers/${id}` : '/api/admin/teachers',
            class: id ? `/api/admin/classes/${id}` : '/api/admin/classes',
            subject: id ? `/api/admin/subjects/${id}` : '/api/admin/subjects',
            year: id ? `/api/admin/academic-years/${id}` : '/api/admin/academic-years',
        };
        const method = id ? (type === 'student' || type === 'teacher' ? 'PUT' : type === 'class' ? 'PUT' : 'PATCH') : 'POST';
        const errorBox = form.querySelector('.admin-form-error');
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        submit.textContent = 'Menyimpan…';
        errorBox.hidden = true;

        try {
            if (type === 'student' || type === 'teacher') {
                const fields = Object.keys(values).sort();
                const creating = !id;
                const parameters = creating
                    ? { confirmed: true, reason_code: 'ACCOUNT_CREATION', role: type, school_id: String(values.school_id), fields }
                    : { confirmed: true, reason_code: 'ACCOUNT_DETAILS_CHANGE', role: type, fields };
                values.step_up_grant = await issueSecurityGrant(
                    creating ? 'admin.user.create' : 'admin.user.update',
                    creating ? 'user_creation' : 'user',
                    creating ? 'new' : id,
                    parameters,
                    adminPassword,
                    adminCode,
                );
            }
            const payload = await request(paths[type], { method, body: values });
            dialog.close();
            showFeedback(payload.message ?? 'Perubahan berhasil disimpan.');
            await loadListing(state.pageUrl);
        } catch (error) {
            submit.disabled = false;
            submit.textContent = id ? 'Simpan perubahan' : 'Simpan data';
            const errors = error.payload?.errors;
            if (errors) {
                errorBox.innerHTML = `<strong>Periksa kembali data berikut:</strong><ul>${Object.values(errors).flat().map((message) => `<li>${escapeHtml(message)}</li>`).join('')}</ul>`;
            } else {
                errorBox.textContent = error.message;
            }
            errorBox.hidden = false;
        } finally {
            if (form.elements.password) form.elements.password.value = '';
            if (form.elements.admin_current_password) form.elements.admin_current_password.value = '';
            if (form.elements.admin_current_code) form.elements.admin_current_code.value = '';
        }
    }

    async function toggleRecord(button) {
        const id = button.dataset.id;
        const wasActive = button.dataset.active === 'true';
        const config = pageConfig[section];
        if (section === 'students' || section === 'teachers') {
            await openAccountAccessChange(id, config.type, wasActive);
            return;
        }
        const prompt = wasActive
            ? `Nonaktifkan ${config.singular} ini? Akses akun akan dicabut.`
            : `Aktifkan kembali ${config.singular} ini?`;
        if (!window.confirm(prompt)) return;

        let endpoint = `${config.endpoint}/${id}`;
        let method = 'PATCH';
        if (section === 'classes') method = 'DELETE';
        if (section === 'students') endpoint += wasActive ? '/deactivate' : '/activate';
        if (section === 'teachers') endpoint += wasActive ? '/deactivate' : '/activate';
        if (section === 'subjects' || section === 'academic-years') endpoint += wasActive ? '/deactivate' : '/activate';
        try {
            const payload = await request(endpoint, { method });
            showFeedback(payload.message ?? 'Status berhasil diperbarui.');
            await loadListing(state.pageUrl);
        } catch (error) {
            showFeedback(error.message, 'error');
        }
    }

    async function openAccountAccessChange(id, type, wasActive) {
        const roleLabel = type === 'student' ? 'siswa' : 'guru';
        const action = wasActive ? 'user_access.deactivate' : 'user_access.activate';
        const reasonCode = wasActive ? 'POLICY_REVIEW' : 'REQUESTED_REACTIVATION';
        dialogContent.innerHTML = `
            <div class="admin-dialog-heading"><p>Kontrol akses akun</p><h2 id="dialog-title">${wasActive ? 'Nonaktifkan' : 'Aktifkan kembali'} ${roleLabel}</h2><p>Semua token dan sesi website yang dapat dicabut akan dibatalkan bersama perubahan status.</p></div>
            <form id="account-access-form" class="admin-form" data-id="${Number(id)}" data-role="${type}" data-active="${!wasActive}" data-action="${action}" data-reason="${reasonCode}">
                <label class="admin-field"><span>Kata sandi saat ini</span><input name="password" type="password" autocomplete="current-password" required></label>
                <label class="admin-field"><span>Kode authenticator terbaru</span><input name="code" inputmode="numeric" autocomplete="one-time-code" required minlength="6" maxlength="32"></label>
                <label class="admin-check-field"><input name="confirmed" type="checkbox" required><span>Saya mengonfirmasi perubahan akses akun ini.</span></label>
                <div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Batal</button><button type="submit" class="admin-button admin-button-primary">Verifikasi dan ubah akses</button></div>
            </form>`;
        applyAdminTailwind(dialogContent);
        dialog.showModal();
        dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
    }

    async function submitAccountAccessChange(form) {
        const submit = form.querySelector('[type="submit"]');
        const errorBox = form.querySelector('.admin-form-error');
        const id = form.dataset.id;
        const type = form.dataset.role;
        const active = form.dataset.active === 'true';
        const action = form.dataset.action;
        const reasonCode = form.dataset.reason;
        const parameters = { confirmed: true, reason_code: reasonCode };
        const endpoint = `/api/admin/${type === 'student' ? 'students' : 'teachers'}/${id}/${active ? 'activate' : 'deactivate'}`;
        submit.disabled = true;
        errorBox.hidden = true;
        try {
            const grant = unwrap(await request('/admin/security/step-up', { method: 'POST', body: {
                action, target_type: 'user', target_id: id, parameters, reason: reasonCode,
                password: form.elements.password.value, code: form.elements.code.value,
            } }));
            form.elements.password.value = '';
            form.elements.code.value = '';
            await request(endpoint, { method: 'PATCH', body: { ...parameters, step_up_grant: grant.grant } });
            dialog.close();
            showFeedback(`Status ${type === 'student' ? 'siswa' : 'guru'} berhasil diperbarui.`);
            await loadListing(state.pageUrl);
        } catch (error) {
            form.elements.password.value = '';
            form.elements.code.value = '';
            submit.disabled = false;
            errorBox.textContent = error.message;
            errorBox.hidden = false;
        }
    }

    async function openAcademicYearSwitch(item) {
        dialogContent.innerHTML = '<div class="admin-dialog-heading"><p>Perubahan berdampak luas</p><h2 id="dialog-title">Memuat dampak</h2></div><div class="admin-manager-loading" role="status">Menghitung kelas dan keanggotaan…</div>';
        dialog.showModal();
        try {
            const preview = unwrap(await request(`/api/admin/academic-years/${item.id}/switch-preview`));
            const current = preview.current;
            dialogContent.innerHTML = `
                <div class="admin-dialog-heading"><p>${escapeHtml(preview.school?.name ?? 'Sekolah')}</p><h2 id="dialog-title">Ganti tahun ajaran berjalan</h2><p>Riwayat kelas dan keanggotaan tetap dipertahankan.</p></div>
                <dl class="admin-monitoring-profile"><div><dt>Tahun berjalan</dt><dd>${escapeHtml(current?.name ?? 'Belum ditetapkan')} · ${Number(current?.classes ?? 0)} kelas · ${Number(current?.memberships ?? 0)} keanggotaan</dd></div><div><dt>Tahun tujuan</dt><dd>${escapeHtml(preview.target.name)} · ${Number(preview.target.classes ?? 0)} kelas · ${Number(preview.target.memberships ?? 0)} keanggotaan</dd></div></dl>
                <form id="academic-year-switch-form" class="admin-form" data-id="${Number(preview.target.id)}">
                    <label class="admin-field"><span>Alasan perubahan</span><select name="reason_code" required><option value="NEW_ACADEMIC_PERIOD">Memasuki periode akademik baru</option><option value="CORRECT_SELECTION">Memperbaiki pilihan tahun berjalan</option></select></label>
                    <label class="admin-field"><span>Kata sandi saat ini</span><input name="password" type="password" autocomplete="current-password" required></label>
                    <label class="admin-field"><span>Kode authenticator terbaru</span><input name="code" inputmode="numeric" autocomplete="one-time-code" required minlength="6" maxlength="32"></label>
                    <label class="admin-check-field"><input name="confirmed" type="checkbox" required><span>Saya telah memeriksa dampak dan menyetujui pergantian ini.</span></label>
                    <div class="admin-form-error" role="alert" hidden></div><div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Batal</button><button type="submit" class="admin-button admin-button-primary">Verifikasi dan ganti</button></div>
                </form>`;
            applyAdminTailwind(dialogContent);
            dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        } catch (error) {
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Tahun ajaran</p><h2 id="dialog-title">Pratinjau tidak tersedia</h2></div><div class="admin-state admin-state-error" role="alert"><p>${escapeHtml(error.message)}</p><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Tutup</button></div>`;
            dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        }
    }

    async function submitAcademicYearSwitch(form) {
        const submit = form.querySelector('[type="submit"]');
        const errorBox = form.querySelector('.admin-form-error');
        const reasonCode = form.elements.reason_code.value;
        const parameters = { confirmed: true, reason_code: reasonCode };
        const targetId = form.dataset.id;
        submit.disabled = true;
        submit.textContent = 'Memverifikasi…';
        errorBox.hidden = true;
        try {
            const grant = unwrap(await request('/admin/security/step-up', { method: 'POST', body: {
                action: 'academic_year.switch', target_type: 'academic_year', target_id: targetId,
                parameters, reason: reasonCode, password: form.elements.password.value, code: form.elements.code.value,
            } }));
            form.elements.password.value = '';
            form.elements.code.value = '';
            await request(`/api/admin/academic-years/${targetId}/switch`, { method: 'POST', body: { ...parameters, step_up_grant: grant.grant } });
            dialog.close();
            showFeedback('Tahun ajaran berjalan berhasil diperbarui.');
            await loadListing(state.pageUrl);
        } catch (error) {
            submit.disabled = false;
            submit.textContent = 'Verifikasi dan ganti';
            errorBox.textContent = error.message;
            errorBox.hidden = false;
        }
    }

    function renderManagerTable(headers, rows, renderRow, emptyMessage) {
        return rows.length
            ? `<div class="admin-table-wrap admin-manager-table"><table class="admin-table"><thead><tr>${headers.map((header) => `<th scope="col">${escapeHtml(header)}</th>`).join('')}</tr></thead><tbody>${rows.map(renderRow).join('')}</tbody></table></div>`
            : `<p class="admin-manager-empty">${escapeHtml(emptyMessage)}</p>`;
    }

    async function openClassManager(id, name, schoolId) {
        dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Pengaturan kelas</p><h2 id="dialog-title">${escapeHtml(name)}</h2><p>Penempatan hanya tersedia untuk akun aktif dari sekolah yang sama.</p></div><div class="admin-manager-loading">Memuat penugasan…</div>`;
        dialog.showModal();
        const endpoints = [`/api/admin/classes/${id}/students`, `/api/admin/classes/${id}/teachers`, `/api/admin/classes/${id}/subjects`];
        try {
            const payloads = await Promise.all(endpoints.map((endpoint) => request(endpoint)));
            const students = listData(payloads[0]);
            const teachers = listData(payloads[1]);
            const subjects = listData(payloads[2]).filter((mapping) => mapping.is_active);
            const [studentOptions, teacherOptions, subjectOptions] = await Promise.all([
                request(`/api/admin/students?school_id=${schoolId}&is_active=1`),
                request(`/api/admin/teachers?school_id=${schoolId}&is_active=1`),
                request(`/api/admin/subjects?school_id=${schoolId}&is_active=1`),
            ]);

            const assignedStudentIds = new Set(students.map((member) => member.user?.id));
            const assignedTeacherIds = new Set(teachers.map((teacher) => teacher.id));
            const assignedSubjectIds = new Set(subjects.map((mapping) => mapping.subject?.id));
            const availableStudents = listData(studentOptions).filter((student) => !assignedStudentIds.has(student.id));
            const availableTeachers = listData(teacherOptions).filter((teacher) => !assignedTeacherIds.has(teacher.id));
            const availableSubjects = listData(subjectOptions).filter((subject) => !assignedSubjectIds.has(subject.id));
            const studentSelect = optionsHtml(availableStudents, '', 'Pilih siswa aktif');
            const teacherSelect = optionsHtml(availableTeachers, '', 'Pilih guru aktif');
            const subjectSelect = optionsHtml(availableSubjects, '', 'Pilih mata pelajaran aktif');

            dialogContent.innerHTML = `
                <div class="admin-dialog-heading"><p>Pengaturan kelas</p><h2 id="dialog-title">${escapeHtml(name)}</h2><p>Penempatan hanya tersedia untuk akun aktif dari sekolah yang sama.</p></div>
                <section class="admin-manager-section"><div class="admin-manager-title"><h3>Siswa</h3><span>${students.length} terdaftar</span></div>${renderManagerTable(['Nama', 'Email'], students, (member) => `<tr><td>${escapeHtml(member.user?.name)}</td><td>${escapeHtml(member.user?.email)}</td></tr>`, 'Belum ada siswa di kelas ini.')}<form class="admin-assignment-form" data-assignment="student" data-class="${id}"><label class="admin-field"><span>Tambahkan siswa</span><select name="student_id" required>${studentSelect}</select></label><button class="admin-button admin-button-secondary" type="submit" ${availableStudents.length ? '' : 'disabled'}>Tambahkan</button></form></section>
                <section class="admin-manager-section"><div class="admin-manager-title"><h3>Guru pengampu</h3><span>${teachers.length} ditugaskan</span></div>${renderManagerTable(['Nama', 'Email'], teachers, (teacher) => `<tr><td>${escapeHtml(teacher.name)}</td><td>${escapeHtml(teacher.email)}</td></tr>`, 'Belum ada guru yang ditugaskan.')}<form class="admin-assignment-form" data-assignment="teacher" data-class="${id}"><label class="admin-field"><span>Tugaskan guru</span><select name="teacher_id" required>${teacherSelect}</select></label><button class="admin-button admin-button-secondary" type="submit" ${availableTeachers.length ? '' : 'disabled'}>Tugaskan</button></form></section>
                <section class="admin-manager-section"><div class="admin-manager-title"><h3>Mata pelajaran</h3><span>${subjects.length} aktif</span></div>${renderManagerTable(['Kode', 'Mata pelajaran', 'Aksi'], subjects, (mapping) => `<tr><td>${escapeHtml(mapping.subject?.code)}</td><td>${escapeHtml(mapping.subject?.name)}</td><td><button type="button" class="admin-link-button is-danger" data-remove-subject="${mapping.subject?.id}" data-class="${id}">Lepas</button></td></tr>`, 'Belum ada mata pelajaran di kelas ini.')}<form class="admin-assignment-form" data-assignment="subject" data-class="${id}"><label class="admin-field"><span>Tambahkan mata pelajaran</span><select name="subject_id" required>${subjectSelect}</select></label><button class="admin-button admin-button-secondary" type="submit" ${availableSubjects.length ? '' : 'disabled'}>Tambahkan</button></form></section>
                <div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Tutup</button></div>`;
            applyAdminTailwind(dialogContent);
            dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        } catch (error) {
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Pengaturan kelas</p><h2 id="dialog-title">${escapeHtml(name)}</h2></div><div class="admin-state admin-state-error"><strong>Penugasan belum dapat dimuat</strong><p>${escapeHtml(error.message)}</p><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Tutup</button></div>`;
            dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        }
    }

    async function saveAssignment(form) {
        const kind = form.dataset.assignment;
        const classId = form.dataset.class;
        const body = Object.fromEntries(new FormData(form).entries());
        const endpoint = `/api/admin/classes/${classId}/${kind === 'subject' ? 'subjects' : `${kind === 'student' ? 'students' : 'teachers'}`}`;
        try {
            const payload = await request(endpoint, { method: 'POST', body });
            showFeedback(payload.message ?? 'Penempatan berhasil disimpan.');
            const schoolId = Number(dialogContent.dataset.schoolId);
            const className = dialogContent.querySelector('#dialog-title')?.textContent ?? 'Kelas';
            await openClassManager(classId, className, schoolId);
            await loadListing(state.pageUrl);
        } catch (error) {
            const note = document.createElement('p');
            note.className = 'admin-inline-error';
            note.setAttribute('role', 'alert');
            note.textContent = error.message;
            form.after(note);
        }
    }

    async function handleRemoveSubject(button) {
        const classId = button.dataset.class;
        try {
            const payload = await request(`/api/admin/classes/${classId}/subjects/${button.dataset.removeSubject}`, { method: 'DELETE' });
            showFeedback(payload.message ?? 'Mata pelajaran dilepas dari kelas.');
            const heading = dialogContent.querySelector('#dialog-title')?.textContent ?? 'Kelas';
            await openClassManager(classId, heading, Number(dialogContent.dataset.schoolId));
            await loadListing(state.pageUrl);
        } catch (error) {
            showFeedback(error.message, 'error');
        }
    }

    async function openMonitoringDetail(item) {
        const config = pageConfig[section];
        const label = config.type === 'student' ? 'Siswa' : 'Guru';
        dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Monitoring ${label.toLowerCase()}</p><h2 id="dialog-title">Memuat ringkasan…</h2></div><div class="admin-loading"><span class="admin-spinner" aria-hidden="true"></span> Memuat data akun…</div>`;
        dialog.showModal();

        try {
            const payload = await request(`${config.detailEndpoint}/${item.id}/monitoring`);
            const monitoring = unwrap(payload);
            const account = monitoring.user ?? {};
            const classes = monitoring.classes ?? [];
            const classList = classes.length
                ? `<ul class="admin-monitoring-class-list">${classes.map((classroom) => `<li><strong>${escapeHtml(classroom.name)}</strong><span>${escapeHtml(classroom.grade_level ? `Tingkat ${classroom.grade_level}` : '')}${classroom.grade_level && classroom.academic_year ? ' · ' : ''}${escapeHtml(classroom.academic_year ?? '')}</span></li>`).join('')}</ul>`
                : `<p class="admin-monitoring-empty">${config.type === 'student' ? 'Belum ada kelas aktif yang tercatat.' : 'Belum ada kelas yang diampu.'}</p>`;
            const activity = config.type === 'student'
                ? `<section class="admin-monitoring-classes"><h3>Progres belajar</h3><p>${monitoring.learning?.materials_completed ?? 0} dari ${monitoring.learning?.materials_total ?? 0} materi selesai</p><p class="admin-cell-note">Akses terakhir: ${escapeHtml(formatDate(monitoring.learning?.last_accessed_at))}</p><ul class="admin-monitoring-class-list">${(monitoring.learning?.recent_materials ?? []).map((material) => `<li><strong>${escapeHtml(material.title)}</strong><span>${material.completed ? 'Selesai' : 'Belum selesai'} · ${escapeHtml(material.content_type)}</span></li>`).join('') || '<li>Belum ada progres materi tercatat.</li>'}</ul></section><section class="admin-monitoring-classes"><h3>Evaluasi</h3><p>${monitoring.evaluations?.attempted ?? 0} dari ${monitoring.evaluations?.total ?? 0} evaluasi dikerjakan</p><ul class="admin-monitoring-class-list">${(monitoring.evaluations?.records ?? []).map((evaluation) => `<li><strong>${escapeHtml(evaluation.title ?? 'Evaluasi')}</strong><span>${escapeHtml(evaluation.status)}${evaluation.score !== null ? ` · Nilai terbit: ${escapeHtml(evaluation.score)}` : ''}</span></li>`).join('') || '<li>Belum ada evaluasi terbit di kelas aktif.</li>'}</ul></section>`
                : `<section class="admin-monitoring-classes"><h3>Aktivitas materi</h3><p>${monitoring.materials?.total ?? 0} materi · ${monitoring.materials?.published ?? 0} terbit · ${monitoring.materials?.draft ?? 0} draft</p><ul class="admin-monitoring-class-list">${(monitoring.materials?.recent ?? []).map((material) => `<li><strong>${escapeHtml(material.title)}</strong><span>${escapeHtml(material.status)}</span></li>`).join('') || '<li>Belum ada materi dari Guru ini pada kelas aktif.</li>'}</ul></section><section class="admin-monitoring-classes"><h3>Evaluasi dan penilaian</h3><p>${monitoring.evaluations?.total ?? 0} evaluasi · ${monitoring.evaluations?.submitted_attempts ?? 0} pengumpulan</p><p>${monitoring.grading?.graded_answers ?? 0} jawaban dinilai · ${monitoring.grading?.pending_short_answers ?? 0} jawaban singkat menunggu penilaian</p></section>`;

            dialogContent.innerHTML = `
                <div class="admin-dialog-heading"><p>Monitoring ${label.toLowerCase()} · hanya-baca</p><h2 id="dialog-title">${escapeHtml(account.name)}</h2><p>Informasi akun dan penugasan yang tercatat di AksesKelas.</p></div>
                <dl class="admin-monitoring-profile">
                    <div><dt>Email</dt><dd>${escapeHtml(account.email || '-')}</dd></div>
                    <div><dt>Sekolah</dt><dd>${escapeHtml(account.school?.name || '-')}</dd></div>
                    <div><dt>Status akun</dt><dd>${statusPill(Boolean(account.is_active))}</dd></div>
                </dl>
                <section class="admin-monitoring-classes" aria-labelledby="monitoring-classes-title"><div class="admin-manager-title"><h3 id="monitoring-classes-title">${config.type === 'student' ? 'Kelas aktif' : 'Kelas yang diampu'}</h3><span>${classes.length} kelas</span></div>${classList}</section>
                ${activity}
                <div class="admin-dialog-actions"><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Tutup</button></div>`;
            dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        } catch (error) {
            dialogContent.innerHTML = `<div class="admin-dialog-heading"><p>Monitoring ${label.toLowerCase()}</p><h2 id="dialog-title">Ringkasan belum tersedia</h2></div><div class="admin-state admin-state-error"><strong>Data akun belum dapat dimuat</strong><p>${escapeHtml(error.message)}</p><button type="button" class="admin-button admin-button-secondary" data-close-dialog>Tutup</button></div>`;
            dialogContent.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
        }
    }

    headingActions.addEventListener('click', (event) => {
        if (event.target.closest('[data-action="create"]')) openForm(pageConfig[section].type);
    });

    view.addEventListener('click', async (event) => {
        const transferButton = event.target.closest('[data-transfer-action]');
        if (transferButton) {
            openAdministratorTransferStepUp(transferButton);
            return;
        }
        const securityButton = event.target.closest('[data-admin-security-action]');
        if (securityButton) {
            try {
                await openAdminSecurityAction(securityButton.dataset.adminSecurityAction);
            } catch (error) {
                showFeedback(error.message, 'error');
            }
            return;
        }
        const revokeButton = event.target.closest('[data-revoke-type]');
        if (revokeButton) {
            await revokeAdminCredential(revokeButton);
            return;
        }
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const action = button.dataset.action;
        const item = state.rows.find((row) => String(row.id) === button.dataset.id);
        if (action === 'create') openForm(pageConfig[section].type);
        if (action === 'edit' && item) openForm(pageConfig[section].type, item);
        if (action === 'sessions' && item) await openUserSessions(item);
        if (action === 'toggle') await toggleRecord(button);
        if (action === 'manage' && item) {
            dialogContent.dataset.schoolId = item.school_id;
            await openClassManager(item.id, item.name, item.school_id);
            dialogContent.dataset.schoolId = item.school_id;
        }
        if (action === 'monitor' && item && pageConfig[section]?.readOnly) await openMonitoringDetail(item);
        if (action === 'switch-year' && item) await openAcademicYearSwitch(item);
    });

    view.addEventListener('submit', async (event) => {
        if (event.target.id !== 'admin-transfer-preview-form') return;
        event.preventDefault();
        await previewAdministratorTransfer(event.target);
    });

    dialogContent.addEventListener('submit', async (event) => {
        if (event.target.id === 'record-form') {
            event.preventDefault();
            await saveRecord(event.target);
        } else if (event.target.matches('.admin-assignment-form')) {
            event.preventDefault();
            await saveAssignment(event.target);
        } else if (event.target.id === 'academic-year-switch-form') {
            event.preventDefault();
            await submitAcademicYearSwitch(event.target);
        } else if (event.target.id === 'account-access-form') {
            event.preventDefault();
            await submitAccountAccessChange(event.target);
        } else if (event.target.matches('.admin-security-form')) {
            event.preventDefault();
            if (event.target.dataset.securityAction === 'mfa-confirm') await submitAuthenticatorReplacement(event.target);
            else await submitAdminSecurityForm(event.target);
        } else if (event.target.matches('.admin-session-revoke-form')) {
            event.preventDefault();
            await submitSessionRevocation(event.target);
        } else if (event.target.matches('[data-transfer-step-up]')) {
            event.preventDefault();
            await submitAdministratorTransferStepUp(event.target);
        }
    });

    dialogContent.addEventListener('click', async (event) => {
        const revokeButton = event.target.closest('[data-revoke-type]');
        if (revokeButton) {
            await revokeAdminCredential(revokeButton);
            return;
        }
        if (event.target.closest('[data-security-close]')) {
            dialog.close();
            return;
        }
        const button = event.target.closest('[data-remove-subject]');
        if (button) await handleRemoveSubject(button);
    });

    loadPage();

    return () => {
        adminStylingObserver.disconnect();
    };
});
