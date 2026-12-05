const detailRoot = document.querySelector('[data-material-detail]');

if (detailRoot) {
    const detailState = document.getElementById('material-detail');
    const detailEndpoint = detailRoot.dataset.detailEndpoint;
    const classEndpoint = detailRoot.dataset.classEndpoint;
    const listUrl = detailRoot.dataset.listUrl;
    const loginUrl = detailRoot.dataset.loginUrl;
    const typeLabels = {
        pdf: 'PDF',
        image: 'Gambar',
        video: 'Video',
        link: 'Tautan',
        text: 'Bacaan',
    };

    class RequestError extends Error {
        constructor(status) {
            super(`Request failed with status ${status}`);
            this.status = status;
        }
    }

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);

    const renderPlainTextParagraphs = (value) => String(value ?? '')
        .split(/(?:\r?\n[ \t]*){2,}/)
        .filter((paragraph) => paragraph.trim() !== '')
        .map((paragraph) => {
            const lines = paragraph.split(/\r?\n/).map(escapeHtml).join('<br>');

            return `<p class="materials-detail-text__paragraph">${lines}</p>`;
        })
        .join('');

    const icon = (name) => `<svg class="lucide-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#lucide-${name}"></use></svg>`;

    const tailwindClasses = {
        'lucide-icon': 'size-5 shrink-0',
        'materials-detail-attachment': 'min-w-0 rounded-xl border border-ak-line bg-white p-4',
        'materials-detail-attachments': 'grid gap-4 sm:grid-cols-2',
        'materials-detail-card': 'overflow-hidden rounded-2xl border border-ak-line bg-white',
        'materials-detail-description': 'mt-2 whitespace-pre-line text-sm leading-7 text-ak-ink',
        'materials-detail-external-link': 'mt-3 inline-flex min-h-11 items-center gap-2 break-all rounded-lg px-3 text-sm font-medium text-ak-brand underline decoration-ak-brand/40 underline-offset-4 hover:bg-ak-brand-soft',
        'materials-detail-file-link': 'mt-3 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark',
        'materials-detail-file-meta': 'mt-2 text-xs text-ak-muted',
        'materials-detail-header': 'border-b border-ak-line bg-ak-paper p-5 sm:p-7',
        'materials-detail-image-link': 'block overflow-hidden rounded-lg bg-ak-paper',
        'materials-detail-image': 'aspect-video w-full object-contain',
        'materials-detail-meta': 'mt-4 flex flex-wrap gap-x-3 gap-y-1 text-xs leading-5 text-ak-muted',
        'materials-detail-pdf': 'mt-3 aspect-video w-full rounded-lg border border-ak-line bg-ak-paper',
        'materials-detail-section': 'border-b border-ak-line p-5 last:border-0 sm:p-7',
        'materials-detail-text': 'mt-3 whitespace-pre-line text-sm leading-7 text-ak-ink',
        'materials-detail-video': 'mt-3 aspect-video w-full rounded-lg bg-black',
        'materials-error': 'rounded-xl border border-red-200 bg-white p-6 sm:p-8',
        'materials-kicker': 'text-sm font-medium text-ak-teal-dark',
        'materials-message': 'rounded-xl border border-ak-line bg-white p-6 text-sm text-ak-muted',
        'my-class-spinner': 'mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand motion-reduce:animate-none',
    };

    function applyTailwindClasses() {
        Object.entries(tailwindClasses).forEach(([hook, classes]) => {
            detailState.querySelectorAll('.' + hook).forEach((element) => element.classList.add(...classes.split(' ')));
        });
        detailState.querySelectorAll('.materials-detail-header h2').forEach((element) => element.classList.add('mt-2', 'text-xl', 'font-semibold', 'tracking-tight', 'text-ak-navy', 'sm:text-2xl'));
        detailState.querySelectorAll('.materials-detail-section h2, .materials-detail-attachment h3').forEach((element) => element.classList.add('text-base', 'font-semibold', 'text-ak-navy'));
        detailState.querySelectorAll('.materials-detail-section p:not([class]), .materials-detail-attachment figcaption').forEach((element) => element.classList.add('mt-2', 'text-sm', 'leading-6', 'text-ak-muted'));
        detailState.querySelectorAll('.materials-error a').forEach((element) => element.classList.add('mt-3', 'inline-flex', 'min-h-11', 'items-center', 'rounded-lg', 'px-3', 'text-sm', 'font-semibold', 'text-ak-brand'));
    }

    new MutationObserver(applyTailwindClasses).observe(detailState, { childList: true, subtree: true });

    async function getData(url) {
        let response;

        try {
            response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
        } catch (error) {
            throw error;
        }

        if (!response.ok) {
            throw new RequestError(response.status);
        }

        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new RequestError(0);
        }

        if (!payload || !Object.hasOwn(payload, 'data')) {
            throw new RequestError(0);
        }

        return payload.data;
    }

    function formatDate(value) {
        const date = value ? new Date(value) : null;
        return date && !Number.isNaN(date.getTime())
            ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(date)
            : null;
    }

    function attachmentUrl(id) {
        const url = new URL(detailEndpoint);
        url.pathname = `${url.pathname.replace(/\/$/, '')}/attachments/${encodeURIComponent(id)}`;

        return url.toString();
    }

    function safeExternalUrl(value) {
        try {
            const url = new URL(value);
            return ['http:', 'https:'].includes(url.protocol) ? url.toString() : null;
        } catch {
            return null;
        }
    }

    function renderAttachment(attachment, contentType, title) {
        const url = attachmentUrl(attachment.id);
        const name = escapeHtml(attachment.original_name || 'Lampiran materi');
        const mimeType = escapeHtml(attachment.mime_type || 'application/octet-stream');
        const size = Number(attachment.file_size);
        const sizeLabel = Number.isFinite(size) && size > 0
            ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(size / 1024) + ' KB'
            : '';
        const fileMeta = sizeLabel ? `<p class="materials-detail-file-meta">${sizeLabel}</p>` : '';

        if (contentType === 'pdf' || attachment.mime_type === 'application/pdf') {
            return `<section class="materials-detail-attachment"><h3>${name}</h3><object class="materials-detail-pdf" data="${escapeHtml(url)}" type="application/pdf" aria-label="Pratinjau ${name}"><p>Pratinjau PDF tidak tersedia di browser ini. <a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka PDF</a></p></object>${fileMeta}<a class="materials-detail-file-link" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka PDF</a></section>`;
        }

        if (contentType === 'image' || attachment.mime_type?.startsWith('image/')) {
            return `<figure class="materials-detail-attachment"><a class="materials-detail-image-link" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer" aria-label="Buka gambar ${name}"><img class="materials-detail-image" src="${escapeHtml(url)}" alt="${escapeHtml(title)} · ${name}" loading="lazy" decoding="async"></a><figcaption>${name}${fileMeta}</figcaption></figure>`;
        }

        if (contentType === 'video' || attachment.mime_type?.startsWith('video/')) {
            return `<section class="materials-detail-attachment"><h3>${name}</h3><video class="materials-detail-video" controls preload="metadata" playsinline aria-label="Video materi: ${name}"><source src="${escapeHtml(url)}" type="${mimeType}"><a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka video</a></video>${fileMeta}</section>`;
        }

        return `<section class="materials-detail-attachment"><h3>${name}</h3>${fileMeta}<a class="materials-detail-file-link" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka lampiran</a></section>`;
    }

    function renderContent(material) {
        const body = typeof material.body === 'string' ? material.body : '';
        const externalUrl = safeExternalUrl(material.external_url);
        const attachments = Array.isArray(material.attachments) ? material.attachments : [];
        let content = '';

        if (material.content_type === 'text') {
            content = body.trim()
                ? `<section class="materials-detail-section"><h2>Isi materi</h2><div class="materials-detail-text">${renderPlainTextParagraphs(body)}</div></section>`
                : '<section class="materials-detail-section"><h2>Isi materi</h2><p>Konten materi belum tersedia.</p></section>';
        } else if (material.content_type === 'link') {
            content = externalUrl
                ? `<section class="materials-detail-section"><h2>Tautan materi</h2><a class="materials-detail-external-link" href="${escapeHtml(externalUrl)}" target="_blank" rel="noopener noreferrer">${escapeHtml(externalUrl)}${icon('external-link')}</a></section>`
                : '<section class="materials-detail-section"><h2>Tautan materi</h2><p>Tautan materi tidak tersedia atau tidak valid.</p></section>';
        }

        if (attachments.length) {
            content += `<section class="materials-detail-section"><h2>Lampiran${attachments.length > 1 ? ` (${attachments.length})` : ''}</h2><div class="materials-detail-attachments">${attachments.map((attachment) => renderAttachment(attachment, material.content_type, material.title)).join('')}</div></section>`;
        } else if (['pdf', 'image', 'video'].includes(material.content_type)) {
            content += '<section class="materials-detail-section"><h2>Lampiran</h2><p>Lampiran materi belum tersedia.</p></section>';
        }

        return content;
    }

    function classLabel(classroom) {
        if (!classroom) return null;

        return [
            classroom.name ? `Kelas ${classroom.name}` : null,
            classroom.school?.name || null,
            classroom.academic_year ? `Tahun ajaran ${classroom.academic_year}` : null,
        ].filter(Boolean).join(' · ');
    }

    function renderDetail(material, classroom) {
        const subject = material.subject?.name || null;
        const currentClass = classLabel(classroom);
        const publishedDate = formatDate(material.published_at);
        const meta = [subject, currentClass, publishedDate ? `Diterbitkan ${publishedDate}` : null]
            .filter(Boolean)
            .map((item) => `<span>${escapeHtml(item)}</span>`)
            .join('');
        const description = typeof material.description === 'string' && material.description.trim()
            ? `<section class="materials-detail-section"><h2>Deskripsi</h2><p class="materials-detail-description">${escapeHtml(material.description)}</p></section>`
            : '';
        const typeLabel = typeLabels[material.content_type] || 'Materi';

        detailState.innerHTML = `<article class="materials-detail-card"><header class="materials-detail-header"><p class="materials-kicker">${escapeHtml(typeLabel)}</p><h2>${escapeHtml(material.title || 'Materi Pembelajaran')}</h2>${meta ? `<div class="materials-detail-meta">${meta}</div>` : ''}</header>${description}${renderContent(material)}</article>`;
    }

    function errorContent(error) {
        if (error instanceof RequestError) {
            if (error.status === 401) {
                return ['Sesi Anda telah berakhir. Silakan masuk kembali.', `<a href="${escapeHtml(loginUrl)}">Masuk kembali</a>`];
            }
            if (error.status === 403) return ['Anda tidak memiliki akses ke materi ini.', ''];
            if (error.status === 404) return ['Materi tidak ditemukan atau tidak tersedia.', ''];
            if (error.status === 409) return ['Informasi kelas belum konsisten. Silakan coba lagi atau hubungi administrator sekolah.', ''];
            if (error.status >= 500) return ['Server sedang mengalami kendala. Coba lagi beberapa saat.', ''];
            return ['Respons server tidak dapat diproses. Coba lagi.', ''];
        }

        return ['Koneksi terputus. Periksa jaringan Anda, lalu coba lagi.', ''];
    }

    function renderError(error) {
        const [message, action] = errorContent(error);
        detailState.innerHTML = `<section class="materials-error" role="alert">${icon('circle-alert')}<h2>Detail materi belum dapat dimuat</h2><p>${escapeHtml(message)}</p><button type="button" data-retry>Coba lagi</button>${action}</section>`;
        detailState.setAttribute('aria-busy', 'false');
    }

    async function loadDetail() {
        detailState.setAttribute('aria-busy', 'true');
        detailState.innerHTML = `<div class="materials-message"><span class="my-class-spinner" aria-hidden="true"></span><p>Memuat detail materi…</p></div>`;

        try {
            const material = await getData(detailEndpoint);
            let classroom = null;

            try {
                const classData = await getData(classEndpoint);
                classroom = classData?.class || null;
            } catch (error) {
                if (error instanceof RequestError && [401, 403, 409].includes(error.status)) throw error;
            }

            renderDetail(material, classroom);
            detailState.setAttribute('aria-busy', 'false');
        } catch (error) {
            renderError(error);
        }
    }

    detailState.addEventListener('click', (event) => {
        if (event.target.closest('[data-retry]')) loadDetail();
    });

    loadDetail();
}
