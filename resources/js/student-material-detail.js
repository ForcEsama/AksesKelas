import { onCleanup, registerPage } from './ak-lifecycle';

registerPage('student-material-detail', () => {
const detailRoot = document.querySelector('[data-material-detail]');

if (!detailRoot) return;
    const detailState = document.getElementById('material-detail');
    const detailEndpoint = detailRoot.dataset.detailEndpoint;
    const classEndpoint = detailRoot.dataset.classEndpoint;
    const evaluationsUrl = detailRoot.dataset.evaluationsUrl || '/evaluasi';
    const loginUrl = detailRoot.dataset.loginUrl;
    const materialId = detailRoot.dataset.materialId || '';
    const defaultAudioSpeed = Number(detailRoot.dataset.audioSpeed) || 1.0;
    const preferredFormat = detailRoot.dataset.preferredFormat || 'automatic';
    const bookmarkStorageKey = 'akseskelas_student_bookmarks_v1';
    const audioBlobCache = new Map();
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

    const formatMathHtml = (escapedText) => String(escapedText ?? '')
        .replace(/\bpi\b/g, 'π')
        .replace(/!=/g, '≠')
        .replace(/&gt;=/g, '≥')
        .replace(/&lt;=/g, '≤')
        .replace(/-&gt;/g, '→')
        .replace(/\bderajat\s*C\b/g, '°C')
        .replace(/([A-Za-z0-9)\]])\^([0-9]+)/g, '$1<sup>$2</sup>')
        .replace(/([0-9)\]]|cm|m|F|W|π)\s+x\s+([0-9(\[]|s|r|t|π|luas|volume)/g, '$1 × $2')
        .replace(/(\S)\s+\/\s+(\S)/g, '$1 ÷ $2');

    const normalizeMathForSpeech = (text) => String(text ?? '')
        .replace(/≠/g, ' tidak sama dengan ')
        .replace(/≥/g, ' lebih besar atau sama dengan ')
        .replace(/≤/g, ' lebih kecil atau sama dengan ')
        .replace(/×/g, ' kali ')
        .replace(/÷/g, ' bagi ')
        .replace(/°C/g, ' derajat Celsius ')
        .replace(/π/g, ' pi ')
        .replace(/²/g, ' kuadrat ')
        .replace(/³/g, ' kubik ')
        .replace(/→/g, ' menghasilkan ');

    const linkifyUrls = (html) => html.replace(
        /(https?:\/\/[^\s<]+[^<.,:;"')\]\s])/g,
        (url) => `<a class="font-medium text-ak-brand underline decoration-ak-brand/40 underline-offset-4 hover:text-ak-brand-dark" href="${url}" target="_blank" rel="noopener noreferrer">${url}</a>`
    );

    const formatBoldHtml = (html) => String(html ?? '').replace(
        /\*\*([^*\n]+)\*\*/g,
        '<strong class="font-semibold text-ak-navy">$1</strong>'
    );

    const formatInlineText = (rawLine) => formatBoldHtml(linkifyUrls(formatMathHtml(escapeHtml(rawLine))));

    const formatLabeledLine = (rawLine) => {
        const match = rawLine.match(/^([^:\n]{2,56}):\s+(.+)$/);
        if (!match || /^https?$/i.test(match[1].trim())) {
            return formatInlineText(rawLine);
        }
        return `<strong class="font-semibold text-ak-navy">${formatInlineText(match[1].trim())}:</strong> ${formatInlineText(match[2])}`;
    };

    const isSubheadingLine = (line) => /^(?:\d+\.\s+[A-Z]|Langkah\s+\d+\s*:)/.test(line) && line.length <= 90;

    const isExampleLine = (line) => /^(?:Contoh|Kasus|Studi Kasus|Rangkuman|Catatan Kurikulum)\b[^:\n]{0,40}:/i.test(line);

    const renderEditorialBlocks = (value) => {
        const blocks = String(value ?? '')
            .split(/(?:\r?\n[ \t]*){2,}/)
            .map((block) => block.trim())
            .filter(Boolean);

        return blocks.map((block) => {
            const lines = block.split(/\r?\n/).map((line) => line.trim()).filter(Boolean);
            const parts = [];
            let i = 0;

            while (i < lines.length) {
                const line = lines[i];

                const mdHeadingMatch = line.match(/^#{2,4}\s+(.+)$/);
                if (mdHeadingMatch) {
                    parts.push(`<h3 class="mt-7 mb-2.5 text-lg font-semibold tracking-tight text-ak-navy first:mt-0 sm:text-xl">${formatInlineText(mdHeadingMatch[1].trim())}</h3>`);
                    i += 1;
                    continue;
                }

                if (line.startsWith('- ')) {
                    const items = [];
                    while (i < lines.length && lines[i].startsWith('- ')) {
                        items.push(lines[i].slice(2).trim());
                        i += 1;
                    }
                    parts.push(
                        `<ul class="my-4 space-y-2.5 border-l-2 border-ak-line pl-5">${items.map((item) => `<li class="text-base leading-7 text-ak-ink">${formatLabeledLine(item)}</li>`).join('')}</ul>`
                    );
                    continue;
                }

                const isNumberedList = /^\d+\.\s+/.test(line)
                    && i + 1 < lines.length
                    && /^\d+\.\s+/.test(lines[i + 1]);

                if (isNumberedList) {
                    const items = [];
                    while (i < lines.length && /^\d+\.\s+/.test(lines[i])) {
                        const match = lines[i].match(/^(\d+)\.\s+(.+)$/);
                        items.push({ num: match[1], text: match[2] });
                        i += 1;
                    }
                    parts.push(
                        `<ol class="my-4 space-y-3">${items.map((item) => `<li class="grid grid-cols-[2.25rem_minmax(0,1fr)] items-baseline gap-2 text-base leading-7 text-ak-ink"><span class="text-sm font-semibold tabular-nums text-ak-brand">${String(item.num).padStart(2, '0')}.</span><span class="min-w-0">${formatLabeledLine(item.text)}</span></li>`).join('')}</ol>`
                    );
                    continue;
                }

                if (isSubheadingLine(line) && lines.length > 1) {
                    const numMatch = line.match(/^(\d+)\.\s+(.+)$/);
                    const stepMatch = line.match(/^(Langkah\s+\d+)\s*:\s*(.+)$/);
                    if (numMatch) {
                        parts.push(`<h3 class="mt-7 mb-2.5 flex items-baseline gap-2.5 text-lg font-semibold tracking-tight text-ak-navy first:mt-0 sm:text-xl"><span class="text-sm font-semibold tabular-nums text-ak-brand">${String(numMatch[1]).padStart(2, '0')}</span><span>${formatInlineText(numMatch[2])}</span></h3>`);
                    } else if (stepMatch) {
                        parts.push(`<h3 class="mt-7 mb-2.5 flex flex-wrap items-baseline gap-2.5 text-lg font-semibold tracking-tight text-ak-navy first:mt-0 sm:text-xl"><span class="rounded-md bg-ak-brand-soft px-2 py-0.5 text-xs font-semibold uppercase tracking-[0.06em] text-ak-brand">${escapeHtml(stepMatch[1])}</span><span>${formatInlineText(stepMatch[2])}</span></h3>`);
                    } else {
                        parts.push(`<h3 class="mt-7 mb-2.5 text-lg font-semibold tracking-tight text-ak-navy first:mt-0 sm:text-xl">${formatInlineText(line)}</h3>`);
                    }
                    i += 1;
                    continue;
                }

                if (isExampleLine(line)) {
                    const exampleLines = [line];
                    i += 1;
                    while (i < lines.length && !lines[i].startsWith('- ') && !isSubheadingLine(lines[i]) && !isExampleLine(lines[i])) {
                        exampleLines.push(lines[i]);
                        i += 1;
                    }
                    parts.push(
                        `<div class="my-4 space-y-2 border-l-2 border-ak-brand bg-ak-paper/75 px-4 py-3.5 text-base leading-7 text-ak-ink sm:px-5">${exampleLines.map((exLine) => `<p class="materials-detail-text__paragraph">${formatLabeledLine(exLine)}</p>`).join('')}</div>`
                    );
                    continue;
                }

                parts.push(`<p class="materials-detail-text__paragraph text-base leading-8 text-ak-ink">${formatLabeledLine(line)}</p>`);
                i += 1;
            }

            return `<div class="space-y-3">${parts.join('')}</div>`;
        }).join('');
    };

    const icon = (name, classes = 'size-5 shrink-0') => `<svg class="${classes}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#lucide-${name}"></use></svg>`;

    const readBookmarks = () => {
        try {
            const raw = window.localStorage.getItem(bookmarkStorageKey);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed.map(String) : [];
        } catch {
            return [];
        }
    };

    const toggleBookmark = (id) => {
        const key = String(id);
        const list = readBookmarks();
        const exists = list.includes(key);
        const updated = exists ? list.filter((item) => item !== key) : [...list, key];
        try {
            window.localStorage.setItem(bookmarkStorageKey, JSON.stringify(updated));
        } catch {
            return exists;
        }
        return !exists;
    };

    function parseStructuredBody(body) {
        const text = String(body ?? '').trim();
        if (!text) return null;

        const pattern = /^\[([A-Z0-9 &\/\-]+)\]\s*$/gm;
        const matches = [...text.matchAll(pattern)];
        if (matches.length === 0) return null;

        const sections = {};
        matches.forEach((match, index) => {
            const key = match[1].trim();
            const start = match.index + match[0].length;
            const end = index + 1 < matches.length ? matches[index + 1].index : text.length;
            sections[key] = text.slice(start, end).trim();
        });

        return sections;
    }

    function parseVideoSection(raw) {
        if (!raw) return null;
        const fields = {};
        raw.split(/\r?\n/).forEach((line) => {
            const idx = line.indexOf(':');
            if (idx === -1) return;
            const key = line.slice(0, idx).trim().toLowerCase();
            const value = line.slice(idx + 1).trim();
            if (key && value) fields[key] = value;
        });

        const url = safeExternalUrl(fields.url || '');
        if (!url || !fields.judul) return null;

        return {
            title: fields.judul,
            provider: fields.penyedia || 'Sumber edukasi terverifikasi',
            url,
            youtubeId: extractYouTubeId(url),
            language: fields.bahasa || 'Bahasa Indonesia',
            captions: fields.caption || 'Gunakan fitur CC/Subtitle di pemutar YouTube bila tersedia.',
            relevance: fields.relevansi || '',
            summary: fields.ringkasan || '',
        };
    }

    function extractYouTubeId(rawUrl) {
        try {
            const parsed = new URL(rawUrl);
            const host = parsed.hostname.replace(/^www\./, '');
            let id = null;
            if (host === 'youtube.com' || host === 'm.youtube.com') {
                id = parsed.searchParams.get('v');
            } else if (host === 'youtu.be') {
                id = parsed.pathname.slice(1).split('/')[0];
            }
            return id && /^[A-Za-z0-9_-]{11}$/.test(id) ? id : null;
        } catch {
            return null;
        }
    }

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
        const fileMeta = sizeLabel ? `<p class="mt-2 text-xs text-ak-muted">${sizeLabel}</p>` : '';

        if (contentType === 'pdf' || attachment.mime_type === 'application/pdf') {
            return `<section class="min-w-0 border border-ak-line bg-ak-surface p-5"><h3 class="text-base font-semibold text-ak-navy">${name}</h3><object class="mt-4 aspect-video w-full border border-ak-line bg-ak-paper" data="${escapeHtml(url)}" type="application/pdf" aria-label="Pratinjau ${name}"><p class="p-4 text-sm text-ak-muted">Pratinjau PDF tidak tersedia di browser ini. <a class="font-semibold text-ak-brand underline" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka PDF</a></p></object>${fileMeta}<a class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka PDF</a></section>`;
        }

        if (contentType === 'image' || attachment.mime_type?.startsWith('image/')) {
            return `<figure class="min-w-0 border border-ak-line bg-ak-surface p-5"><a class="block overflow-hidden bg-ak-paper" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer" aria-label="Buka gambar ${name}"><img class="aspect-video w-full object-contain" src="${escapeHtml(url)}" alt="${escapeHtml(title)} · ${name}" loading="lazy" decoding="async"></a><figcaption class="mt-3 text-sm font-medium text-ak-navy">${name}${fileMeta}</figcaption></figure>`;
        }

        if (contentType === 'video' || attachment.mime_type?.startsWith('video/')) {
            return `<section class="min-w-0 border border-ak-line bg-ak-surface p-5"><h3 class="text-base font-semibold text-ak-navy">${name}</h3><video class="mt-4 aspect-video w-full bg-black" controls preload="metadata" playsinline aria-label="Video materi: ${name}"><source src="${escapeHtml(url)}" type="${mimeType}"><a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka video</a></video>${fileMeta}</section>`;
        }

        return `<section class="min-w-0 border border-ak-line bg-ak-surface p-5"><h3 class="text-base font-semibold text-ak-navy">${name}</h3>${fileMeta}<a class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Buka lampiran</a></section>`;
    }

    function renderVideoCard(video) {
        if (!video) {
            return `<div class="border border-ak-line bg-ak-paper p-5 text-sm leading-6 text-ak-muted">Video pembelajaran terverifikasi belum tersedia untuk materi ini. Gunakan Mode Teks Lengkap, Mode Sederhana, atau Audio (TTS) untuk mempelajari materi.</div>`;
        }

        const embed = video.youtubeId
            ? `<div class="overflow-hidden rounded-xl border border-ak-line bg-black shadow-sm"><iframe class="aspect-video w-full" src="https://www.youtube-nocookie.com/embed/${encodeURIComponent(video.youtubeId)}?rel=0" title="Video pembelajaran: ${escapeHtml(video.title)}" width="1280" height="720" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>`
            : '';

        return `<div class="min-w-0 space-y-5">` +
            embed +
            `<div class="rounded-xl border border-ak-line bg-ak-paper/80 p-5 sm:p-6">` +
            `<p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Sumber video terverifikasi · ${escapeHtml(video.provider)}</p>` +
            `<h3 class="mt-2 text-lg font-semibold leading-snug text-ak-navy sm:text-xl">${escapeHtml(video.title)}</h3>` +
            (video.relevance ? `<p class="mt-2 max-w-[65ch] text-sm leading-6 text-ak-ink">${escapeHtml(video.relevance)}</p>` : '') +
            `<dl class="mt-4 grid gap-3 border-t border-ak-line pt-4 text-xs sm:grid-cols-2">` +
            `<div><dt class="text-ak-muted">Bahasa</dt><dd class="mt-0.5 font-semibold text-ak-navy">${escapeHtml(video.language)}</dd></div>` +
            `<div><dt class="text-ak-muted">Teks / Caption</dt><dd class="mt-0.5 font-semibold text-ak-navy">${escapeHtml(video.captions)}</dd></div>` +
            `</dl>` +
            (video.summary ? `<div class="mt-4 border-t border-ak-line pt-4"><p class="text-xs font-semibold uppercase tracking-[0.08em] text-ak-muted">Ringkasan isi video</p><p class="mt-1.5 max-w-[65ch] text-sm leading-6 text-ak-ink">${escapeHtml(video.summary)}</p></div>` : '') +
            `<div class="mt-5"><a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(video.url)}" target="_blank" rel="noopener noreferrer">Buka video di sumber asli ${icon('external-link', 'size-4 shrink-0')}</a></div>` +
            `</div></div>`;
    }

    function editorialRow(num, label, heading, innerHtml, extraAttrs = '', id = '') {
        const idAttr = id ? ` id="${escapeHtml(id)}"` : '';
        return `<section${idAttr} class="scroll-mt-28 grid gap-5 border-b border-ak-line py-9 last:border-b-0 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" ${extraAttrs}><div class="min-w-0 lg:sticky lg:top-24"><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">${num} / ${label}</p><h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy">${heading}</h2></div><div class="min-w-0">${innerHtml}</div></section>`;
    }

    function renderMetadataGrid(raw) {
        const rows = [];
        let note = '';
        String(raw ?? '').split(/\r?\n/).map((line) => line.trim()).filter(Boolean).forEach((line) => {
            const idx = line.indexOf(':');
            if (idx === -1) return;
            const key = line.slice(0, idx).trim();
            const val = line.slice(idx + 1).trim();
            if (!key || !val) return;
            if (/^catatan kurikulum$/i.test(key)) {
                note = val;
            } else {
                rows.push({ key, val });
            }
        });
        if (!rows.length) {
            return `<div class="materials-detail-text max-w-[68ch] space-y-4 text-base leading-8 text-ak-ink">${renderEditorialBlocks(raw)}</div>`;
        }
        return `<div class="space-y-4">` +
            `<dl class="grid gap-4 sm:grid-cols-2">${rows.map((item) => `<div class="rounded-xl border border-ak-line bg-ak-paper/70 px-4 py-3.5"><dt class="text-[11px] font-semibold uppercase tracking-[0.08em] text-ak-muted">${escapeHtml(item.key)}</dt><dd class="mt-1.5 text-sm font-medium leading-6 text-ak-navy">${formatInlineText(item.val)}</dd></div>`).join('')}</dl>` +
            (note ? `<p class="border-l-2 border-ak-teal-dark bg-ak-paper/60 px-4 py-3 text-xs leading-6 text-ak-muted"><strong class="font-semibold text-ak-navy">Catatan Kurikulum:</strong> ${formatInlineText(note)}</p>` : '') +
            `</div>`;
    }

    function renderGlossaryGrid(raw) {
        const items = String(raw ?? '')
            .split(/\r?\n/)
            .map((line) => line.trim())
            .filter((line) => line.startsWith('- '))
            .map((line) => {
                const body = line.slice(2).trim();
                const idx = body.indexOf(':');
                if (idx === -1) return null;
                return { term: body.slice(0, idx).trim(), def: body.slice(idx + 1).trim() };
            })
            .filter(Boolean);

        if (!items.length) {
            return `<div class="materials-detail-text max-w-[68ch] space-y-4 text-base leading-8 text-ak-ink">${renderEditorialBlocks(raw)}</div>`;
        }

        return `<dl class="materials-detail-text grid gap-4 sm:grid-cols-2">${items.map((item) => `<div class="rounded-xl border border-ak-line border-l-2 border-l-ak-brand bg-ak-paper/75 p-4 sm:p-5"><dt class="text-sm font-semibold text-ak-navy">${formatInlineText(item.term)}</dt><dd class="mt-1.5 text-sm leading-6 text-ak-ink">${formatInlineText(item.def)}</dd></div>`).join('')}</dl>`;
    }

    function renderStructuredSections(sections, video, startSection) {
        const order = [
            ['INFORMASI MATERI', 'Identitas', 'Informasi materi', 'sec-identitas'],
            ['TUJUAN PEMBELAJARAN', 'Capaian', 'Tujuan pembelajaran', 'sec-tujuan'],
            ['PENJELASAN MATERI', 'Mode standar', 'Pembahasan mendalam & contoh', 'sec-pembahasan'],
            ['KONSEP KUNCI & GLOSARIUM', 'Istilah', 'Konsep kunci & glosarium', 'sec-glosarium'],
            ['RANGKUMAN & PERTANYAAN ULASAN', 'Refleksi', 'Rangkuman & pertanyaan ulasan', 'sec-rangkuman'],
            ['REFERENSI KURIKULUM', 'Sumber resmi', 'Referensi buku & CP Fase D', 'sec-referensi'],
        ];
        let idx = startSection;
        let html = '';
        const navItems = [];

        order.forEach(([key, kicker, heading, anchorId]) => {
            if (!sections[key]) return;
            const num = String(idx++).padStart(2, '0');
            navItems.push({ num, label: kicker, id: anchorId });

            let contentHtml;
            if (key === 'INFORMASI MATERI') {
                contentHtml = renderMetadataGrid(sections[key]);
            } else if (key === 'KONSEP KUNCI & GLOSARIUM') {
                contentHtml = renderGlossaryGrid(sections[key]);
            } else {
                contentHtml = `<div class="materials-detail-text max-w-[68ch] space-y-5 text-base leading-8 text-ak-ink sm:text-[1.0625rem]">${renderEditorialBlocks(sections[key])}</div>`;
            }

            html += editorialRow(num, kicker, heading, contentHtml, '', anchorId);

            if (key === 'PENJELASAN MATERI' && video) {
                const videoNum = String(idx++).padStart(2, '0');
                navItems.push({ num: videoNum, label: 'Video belajar', id: 'sec-video' });
                html += editorialRow(videoNum, 'Video belajar', 'Video pembelajaran terkait', renderVideoCard(video), '', 'sec-video');
            }
        });

        const jumpBar = navItems.length > 1
            ? `<nav aria-label="Daftar bagian materi" class="flex items-center gap-2 overflow-x-auto border-b border-ak-line py-4"><span class="shrink-0 text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">Bagian:</span>${navItems.map((item) => `<button type="button" data-jump-section="${item.id}" class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-ak-line bg-ak-paper/80 px-3 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"><span class="tabular-nums text-ak-teal-dark">${item.num}</span><span>${escapeHtml(item.label)}</span></button>`).join('')}</nav>`
            : '';

        return { html: jumpBar + html, nextSection: idx };
    }

    function renderModePanel(material, sections, video, activeMode, ttsSupported) {
        const attachments = Array.isArray(material.attachments) ? material.attachments : [];
        const approvedSimplification = typeof material.simplified_body === 'string' ? material.simplified_body.trim() : '';
        const hasSimplified = Boolean(approvedSimplification || (sections && sections['MODE SEDERHANA']));
        const hasVisualNotes = Boolean(sections && sections['SARAN VISUAL & MEDIA']);

        if (activeMode === 'simplified') {
            if (!hasSimplified) {
                return `<section class="border-b border-ak-line py-9"><p class="text-sm leading-6 text-ak-muted">Versi ringkas (Mode Sederhana) belum tersedia untuk materi ini.</p></section>`;
            }
            if (approvedSimplification) {
                return editorialRow('01', 'Versi disetujui Guru', 'Mode Sederhana', `<div class="materials-detail-text max-w-[65ch] space-y-5 text-base leading-8 text-ak-ink">${renderEditorialBlocks(approvedSimplification)}</div>`);
            }
            let idx = 1;
            let html = editorialRow(
                String(idx++).padStart(2, '0'),
                'Mode sederhana',
                'Penjelasan ringkas & bertahap',
                `<div class="mb-6 border-l-2 border-ak-brand bg-ak-paper px-4 py-3 text-sm leading-6 text-ak-ink">Mode Sederhana memakai kalimat pendek dan satu ide per langkah. Konsep inti dan tujuan belajarnya tetap setara dengan Mode Standar.</div><div class="materials-detail-text max-w-[65ch] space-y-5 text-base leading-8 text-ak-ink sm:text-[1.0625rem]">${renderEditorialBlocks(sections['MODE SEDERHANA'])}</div>`
            );
            if (sections['TUJUAN PEMBELAJARAN']) {
                html += editorialRow(String(idx++).padStart(2, '0'), 'Capaian', 'Tujuan pembelajaran', `<div class="materials-detail-text max-w-[65ch] space-y-4 text-base leading-8 text-ak-ink">${renderEditorialBlocks(sections['TUJUAN PEMBELAJARAN'])}</div>`);
            }
            if (sections['KONSEP KUNCI & GLOSARIUM']) {
                html += editorialRow(String(idx++).padStart(2, '0'), 'Istilah', 'Konsep kunci & glosarium', `<div class="materials-detail-text max-w-[65ch] space-y-4 text-base leading-8 text-ak-ink">${renderEditorialBlocks(sections['KONSEP KUNCI & GLOSARIUM'])}</div>`);
            }
            if (video) {
                html += editorialRow(String(idx++).padStart(2, '0'), 'Video belajar', 'Video pendukung', renderVideoCard(video));
            }
            return html;
        }

        if (activeMode === 'visual') {
            let html = '';
            let idx = 1;
            html += editorialRow(String(idx++).padStart(2, '0'), 'Video belajar', 'Video pembelajaran', renderVideoCard(video));
            if (hasVisualNotes) {
                html += editorialRow(String(idx++).padStart(2, '0'), 'Panduan visual', 'Deskripsi visual & diagram', `<div class="materials-detail-text max-w-[65ch] space-y-4 text-base leading-8 text-ak-ink">${renderEditorialBlocks(sections['SARAN VISUAL & MEDIA'])}</div>`);
            }
            if (attachments.length) {
                html += editorialRow(String(idx++).padStart(2, '0'), 'Lampiran visual', `Media materi (${attachments.length})`, `<div class="grid gap-5 sm:grid-cols-2">${attachments.map((attachment) => renderAttachment(attachment, material.content_type, material.title)).join('')}</div>`);
            }
            return html;
        }

        if (activeMode === 'audio') {
            const speedOptions = [0.75, 1.0, 1.25, 1.5, 1.75, 2.0].map((speed) => `<option value="${speed}" ${Math.abs(speed - defaultAudioSpeed) < 0.01 ? 'selected' : ''}>${speed.toFixed(2)}×</option>`).join('');
            return editorialRow(
                '01',
                'Smart Reading',
                'Pembaca suara Bahasa Indonesia',
                `<div class="border border-ak-line bg-ak-paper p-5 sm:p-6" data-tts-panel>` +
                `<p class="text-sm leading-6 text-ak-ink">Audio server hanya digunakan untuk materi yang secara khusus diizinkan. Jika layanan tidak tersedia atau materi tidak diizinkan, aplikasi mencoba suara lokal pada perangkat.</p>` +
                `<p class="mt-3 text-xs font-semibold uppercase tracking-[0.08em] text-ak-teal-dark" data-tts-status aria-live="polite">Status: Siap diputar</p>` +
                `<div class="mt-5 grid gap-4 sm:grid-cols-[minmax(0,1fr)_11rem] sm:items-end">` +
                `<fieldset class="min-w-0"><legend class="text-xs font-semibold uppercase tracking-[0.06em] text-ak-navy">Pilih suara</legend><div class="mt-2 flex flex-wrap gap-2"><label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-3 text-sm text-ak-ink has-checked:border-ak-brand has-checked:bg-ak-brand-soft"><input type="radio" name="tts-voice-choice" value="female" checked><span>Gadis</span></label><label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-3 text-sm text-ak-ink has-checked:border-ak-brand has-checked:bg-ak-brand-soft"><input type="radio" name="tts-voice-choice" value="male"><span>Ardi</span></label></div></fieldset>` +
                `<label class="grid gap-1.5 text-xs font-semibold uppercase tracking-[0.06em] text-ak-navy" for="tts-speed">Kecepatan<select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 text-sm font-normal normal-case tracking-normal text-ak-ink" id="tts-speed" data-tts-speed>${speedOptions}</select></label>` +
                `</div>` +
                `<label class="mt-4 grid max-w-xl gap-1.5 text-sm font-semibold text-ak-navy" data-tts-section-label>Bagian bacaan<select class="min-h-11 w-full rounded-lg border border-ak-line bg-white px-3 text-sm font-normal text-ak-ink" data-tts-section><option value="all">Seluruh materi</option>${Object.entries(sections || {}).filter(([key, value]) => key !== 'VIDEO PEMBELAJARAN' && value.trim()).map(([key]) => `<option value="${escapeHtml(key)}">${escapeHtml(key.replaceAll('&', 'dan').toLowerCase())}</option>`).join('')}</select></label>` +
                `<div class="mt-5 flex flex-wrap items-center gap-2.5" data-tts-controls>` +
                `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:opacity-60" type="button" data-tts-play>Putar bacaan</button>` +
                `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft disabled:opacity-50" type="button" data-tts-pause disabled>Jeda</button>` +
                `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft disabled:opacity-50" type="button" data-tts-restart disabled>Ulangi dari awal</button>` +
                `</div>` +
                `<audio class="mt-5 hidden w-full" controls preload="none" data-tts-audio aria-label="Pemutar audio materi Bahasa Indonesia"></audio>` +
                `</div>`
            );
        }

        const hasDescription = typeof material.description === 'string' && material.description.trim();
        let html = hasDescription
            ? editorialRow('01', 'Ringkasan', 'Deskripsi', `<p class="materials-detail-description max-w-[65ch] whitespace-pre-line text-base leading-8 text-ak-ink">${escapeHtml(material.description)}</p>`)
            : '';
        let sectionIndex = hasDescription ? 2 : 1;

        if (material.content_type === 'text') {
            if (sections) {
                const parsed = renderStructuredSections(sections, video, sectionIndex);
                html += parsed.html;
                sectionIndex = parsed.nextSection;
            } else {
                const body = typeof material.body === 'string' ? material.body : '';
                const num = String(sectionIndex++).padStart(2, '0');
                const inner = body.trim()
                    ? `<div class="materials-detail-text max-w-[65ch] space-y-5 text-base leading-8 text-ak-ink sm:text-[1.0625rem]">${renderEditorialBlocks(body)}</div>`
                    : '<p class="text-sm leading-6 text-ak-muted">Konten materi belum tersedia.</p>';
                html += editorialRow(num, 'Bacaan', 'Isi materi', inner);
            }
        } else if (material.content_type === 'link') {
            const externalUrl = safeExternalUrl(material.external_url);
            const num = String(sectionIndex++).padStart(2, '0');
            const inner = externalUrl
                ? `<a class="inline-flex min-h-11 items-center gap-2 break-all rounded-lg border border-ak-line bg-ak-surface px-4 py-2 text-sm font-semibold text-ak-brand transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="${escapeHtml(externalUrl)}" target="_blank" rel="noopener noreferrer">${escapeHtml(externalUrl)}${icon('external-link', 'size-4 shrink-0')}</a>`
                : '<p class="text-sm leading-6 text-ak-muted">Tautan materi tidak tersedia atau tidak valid.</p>';
            html += editorialRow(num, 'Sumber eksternal', 'Tautan materi', inner);
        }

        if (attachments.length) {
            const num = String(sectionIndex++).padStart(2, '0');
            const inner = `<div class="grid gap-5 sm:grid-cols-2">${attachments.map((attachment) => renderAttachment(attachment, material.content_type, material.title)).join('')}</div>`;
            html += editorialRow(num, 'Berkas pendukung', `Lampiran${attachments.length > 1 ? ` (${attachments.length})` : ''}`, inner);
        } else if (['pdf', 'image', 'video'].includes(material.content_type)) {
            const num = String(sectionIndex++).padStart(2, '0');
            html += editorialRow(num, 'Berkas pendukung', 'Lampiran', '<p class="text-sm leading-6 text-ak-muted">Lampiran materi belum tersedia.</p>');
        }

        return html;
    }

    function buildSpeechText(material, sections) {
        const body = typeof material.simplified_body === 'string' && material.simplified_body.trim()
            ? material.simplified_body
            : sections
            ? Object.entries(sections)
                .filter(([key]) => key !== 'VIDEO PEMBELAJARAN')
                .map(([key, value]) => `${key.replaceAll('&', 'dan')}. ${value}`)
                .join('. ')
            : material.body;
        return normalizeMathForSpeech(
            [material.title, material.description, body].filter(Boolean).join('. ')
        );
    }

    function classLabel(classroom) {
        if (!classroom) return null;

        return [
            classroom.name ? `Kelas ${classroom.name}` : null,
            classroom.school?.name || null,
            classroom.academic_year ? `Tahun ajaran ${classroom.academic_year}` : null,
        ].filter(Boolean).join(' · ');
    }

    function stopSpeech() {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    }

    function renderDetail(material, classroom) {
        const subject = material.subject?.name || 'Mata pelajaran belum tersedia';
        const currentClass = classLabel(classroom) || 'Kelas aktif';
        const publishedDate = formatDate(material.published_at) || 'Belum tersedia';
        const typeLabel = typeLabels[material.content_type] || 'Materi';
        const sections = material.content_type === 'text' ? parseStructuredBody(material.body) : null;
        const video = sections ? parseVideoSection(sections['VIDEO PEMBELAJARAN']) : null;
        const hasSimplified = Boolean((typeof material.simplified_body === 'string' && material.simplified_body.trim()) || (sections && sections['MODE SEDERHANA']));
        const hasVisual = Boolean(video || (sections && sections['SARAN VISUAL & MEDIA']) || (Array.isArray(material.attachments) && material.attachments.length));
        const readableBodyAvailable = sections
            ? Object.entries(sections).some(([key, value]) => key !== 'VIDEO PEMBELAJARAN' && value.trim())
            : typeof material.body === 'string' && material.body.trim().length > 0;
        const audioSupported = Boolean(
            readableBodyAvailable ||
            (typeof material.description === 'string' && material.description.trim()),
        );
        let activeMode = preferredFormat === 'simplified' && hasSimplified
            ? 'simplified'
            : preferredFormat === 'visual' && hasVisual
                ? 'visual'
                : preferredFormat === 'audio' && audioSupported
                    ? 'audio'
                    : 'text';
        let bookmarked = typeof material.is_bookmarked === 'boolean'
            ? material.is_bookmarked
            : readBookmarks().includes(String(material.id || materialId));
        let completed = Boolean(material.is_completed);
        let selectedText = '';
        let explanationRequestVersion = 0;
        let aiProviderConfigured = null;
        let aiAvailabilityLoading = true;
        let aiAvailabilityRequestVersion = 0;
        const aiAvailabilityController = new AbortController();
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        let activeAudioElement = null;
        let audioRequestVersion = 0;
        const stopActiveAudio = () => {
            audioRequestVersion++;
            stopSpeech();
            if (activeAudioElement) {
                activeAudioElement.pause();
                const objectUrl = activeAudioElement.src;
                activeAudioElement.removeAttribute('src');
                activeAudioElement.load();
                if (objectUrl.startsWith('blob:')) {
                    URL.revokeObjectURL(objectUrl);
                    audioBlobCache.delete(objectUrl);
                }
                activeAudioElement = null;
            }
        };

        const selectionListener = () => {
            const selection = window.getSelection();
            const selectedNode = selection?.anchorNode?.parentElement;
            selectedText = selectedNode?.closest('.materials-detail-text, .materials-detail-description')
                ? selection.toString().trim()
                : '';
            explanationRequestVersion++;
            const consent = detailState.querySelector('[data-explanation-consent]');
            if (consent) consent.checked = false;
            detailState.querySelector('[data-explanation-result]')?.classList.add('hidden');
            const selectedPreview = detailState.querySelector('[data-explanation-selection]');
            const explanationStatus = detailState.querySelector('[data-explanation-status]');
            if (selectedPreview) selectedPreview.textContent = selectedText || 'Belum ada teks yang dipilih.';
            detailState.querySelectorAll('[data-explain-mode]').forEach((button) => {
                button.disabled = aiAvailabilityLoading || aiProviderConfigured === false || !selectedText || selectedText.length > 500;
            });
            if (explanationStatus) explanationStatus.textContent = selectedText.length > 500
                ? 'Pilih kutipan maksimal 500 karakter.'
                : selectedText ? 'Teks pilihan belum dikirim ke layanan AI.' : '';
        };
        document.addEventListener('selectionchange', selectionListener);

        const modeButton = (modeKey, label, available) => {
            const selected = activeMode === modeKey;
            const classes = selected
                ? 'border-ak-brand bg-ak-brand text-white'
                : 'border-ak-line bg-ak-surface text-ak-navy hover:bg-ak-brand-soft hover:text-ak-brand';
            return `<button class="inline-flex min-h-11 items-center rounded-lg border px-4 text-sm font-semibold transition-colors disabled:opacity-45 ${classes}" type="button" data-format-mode="${modeKey}" aria-pressed="${selected ? 'true' : 'false'}" ${available ? '' : 'disabled title="Format belum tersedia untuk materi ini"'}>${label}</button>`;
        };

        const bindTtsControls = () => {
            const panel = detailState.querySelector('[data-tts-panel]');
            if (!panel) return;
            const status = panel.querySelector('[data-tts-status]');
            const playBtn = panel.querySelector('[data-tts-play]');
            const pauseBtn = panel.querySelector('[data-tts-pause]');
            const repeatBtn = panel.querySelector('[data-tts-restart]');
            const speedSelect = panel.querySelector('[data-tts-speed]');
            const buttonRow = panel.querySelector('[data-tts-controls]');
            const audioEl = panel.querySelector('[data-tts-audio]');

            const readableSections = Object.entries(sections || {}).filter(([key, value]) => key !== 'VIDEO PEMBELAJARAN' && value.trim());
            const sectionSelect = panel.querySelector('[data-tts-section]');
            sectionSelect.closest('[data-tts-section-label]').hidden = readableSections.length === 0;

            const makeButton = (label, action) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand';
                button.textContent = label;
                button.addEventListener('click', action);
                return button;
            };
            const currentText = () => sectionSelect.value === 'all'
                ? buildSpeechText(material, sections)
                : (sections?.[sectionSelect.value] || '');
            const stop = () => {
                audioRequestVersion++;
                if ('speechSynthesis' in window) window.speechSynthesis.cancel();
                const objectUrl = audioEl.src;
                audioEl.pause();
                audioEl.removeAttribute('src');
                audioEl.load();
                audioEl.classList.add('hidden');
                if (objectUrl.startsWith('blob:')) {
                    URL.revokeObjectURL(objectUrl);
                    audioBlobCache.delete(objectUrl);
                }
                activeAudioElement = null;
            };
            const loadVoices = () => new Promise((resolve) => {
                const existing = window.speechSynthesis.getVoices();
                if (existing.length) {
                    resolve(existing);
                    return;
                }
                let settled = false;
                const finish = () => {
                    if (settled) return;
                    settled = true;
                    window.speechSynthesis.removeEventListener?.('voiceschanged', finish);
                    resolve(window.speechSynthesis.getVoices());
                };
                window.speechSynthesis.addEventListener?.('voiceschanged', finish);
                window.setTimeout(finish, 450);
            });

            const pickBestVoice = (voices, genderChoice) => {
                const indonesian = voices.filter((item) => /^id([-_]|$)/i.test(item.lang || ''));
                if (indonesian.length) {
                    const femalePattern = /(gadis|female|wanita|perempuan|damayanti|google bahasa indonesia)/i;
                    const malePattern = /(ardi|male|pria|laki)/i;
                    const preferred = indonesian.find((item) => (
                        genderChoice === 'male'
                            ? malePattern.test(item.name || '')
                            : femalePattern.test(item.name || '')
                    ));
                    return preferred || indonesian.find((item) => item.localService) || indonesian[0];
                }
                const malay = voices.find((item) => /^ms([-_]|$)/i.test(item.lang || ''));
                return malay || null;
            };

            const sanitizeSpokenText = (raw) => String(raw || '')
                .replace(/\[[^\]]+\]/g, ' ')
                .replace(/[#*_`>]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            const splitSpeechChunks = (text, maxLength = 200) => {
                const sentences = text.split(/(?<=[.!?\n])\s+/).filter(Boolean);
                const chunks = [];
                let buffer = '';
                for (const sentence of sentences) {
                    if ((buffer ? `${buffer} ${sentence}` : sentence).length <= maxLength) {
                        buffer = buffer ? `${buffer} ${sentence}` : sentence;
                    } else {
                        if (buffer) chunks.push(buffer);
                        if (sentence.length <= maxLength) {
                            buffer = sentence;
                        } else {
                            const words = sentence.split(/\s+/);
                            let part = '';
                            for (const word of words) {
                                if ((part ? `${part} ${word}` : word).length <= maxLength) {
                                    part = part ? `${part} ${word}` : word;
                                } else {
                                    if (part) chunks.push(part);
                                    part = word;
                                }
                            }
                            buffer = part;
                        }
                    }
                }
                if (buffer) chunks.push(buffer);
                return chunks;
            };

            const playLocal = async (text, version, genderChoice = 'female') => {
                if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
                    status.textContent = 'Status: Browser ini belum mendukung pembaca suara otomatis.';
                    return;
                }

                const cleanText = sanitizeSpokenText(text);
                if (!cleanText) {
                    status.textContent = 'Status: Tidak ada teks yang dapat dibacakan.';
                    return;
                }

                const voices = await loadVoices();
                if (version !== audioRequestVersion) return;

                const voice = pickBestVoice(voices, genderChoice);
                const chunks = splitSpeechChunks(cleanText, 200);
                const voiceLabel = voice ? voice.name : 'suara bawaan perangkat';
                let chunkIndex = 0;

                const speakNext = () => {
                    if (version !== audioRequestVersion) return;
                    if (chunkIndex >= chunks.length) {
                        status.textContent = 'Status: Pembacaan selesai.';
                        pauseBtn.textContent = 'Jeda';
                        pauseBtn.disabled = true;
                        return;
                    }

                    const utterance = new SpeechSynthesisUtterance(chunks[chunkIndex]);
                    utterance.lang = voice?.lang || 'id-ID';
                    utterance.rate = Number(speedSelect.value) || 1;
                    if (voice) {
                        utterance.voice = voice;
                    }

                    utterance.onstart = () => {
                        if (version !== audioRequestVersion) return;
                        status.textContent = `Status: Membacakan dengan ${voiceLabel} (${chunkIndex + 1}/${chunks.length}).`;
                        pauseBtn.disabled = false;
                        repeatBtn.disabled = false;
                        pauseBtn.textContent = 'Jeda';
                    };
                    utterance.onend = () => {
                        if (version !== audioRequestVersion) return;
                        chunkIndex++;
                        speakNext();
                    };
                    utterance.onerror = (event) => {
                        if (version !== audioRequestVersion) return;
                        if (event?.error === 'canceled' || event?.error === 'interrupted') return;
                        status.textContent = 'Status: Pembacaan suara perangkat gagal. Pastikan suara sistem aktif lalu coba lagi.';
                        pauseBtn.textContent = 'Jeda';
                        pauseBtn.disabled = true;
                    };

                    window.speechSynthesis.speak(utterance);
                };

                window.speechSynthesis.cancel();
                speakNext();
            };
            const audioMemoryCache = new Map();
            const audioPendingCache = new Map();

            const fetchFullAudioBlob = (voice) => {
                const cacheKey = `${material.id}:${voice}`;
                if (audioMemoryCache.has(cacheKey)) {
                    return Promise.resolve(audioMemoryCache.get(cacheKey));
                }
                if (audioPendingCache.has(cacheKey)) {
                    return audioPendingCache.get(cacheKey);
                }

                const endpoint = `${detailEndpoint.replace(/\/$/, '')}/audio`;
                const pending = fetch(`${endpoint}?voice=${encodeURIComponent(voice)}`, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { Accept: 'audio/mpeg, application/json' },
                }).then(async (response) => {
                    if ([401, 403, 404, 409, 422].includes(response.status)) {
                        const err = new Error('Audio access restricted');
                        err.httpStatus = response.status;
                        throw err;
                    }
                    const contentType = response.headers.get('content-type') || '';
                    if (!response.ok || !/(audio\/mpeg|audio\/mp3)/i.test(contentType)) {
                        throw new Error('Audio provider unavailable');
                    }
                    const blob = new Blob([await response.arrayBuffer()], { type: 'audio/mpeg' });
                    audioMemoryCache.set(cacheKey, blob);
                    return blob;
                }).finally(() => {
                    audioPendingCache.delete(cacheKey);
                });

                audioPendingCache.set(cacheKey, pending);
                return pending;
            };

            const read = async (text, selected = false) => {
                if (!text.trim()) { status.textContent = 'Status: Tidak ada teks yang dapat dibacakan.'; return; }
                stop();
                const version = audioRequestVersion;
                panel.querySelector('[data-tts-login]')?.remove();
                const voice = panel.querySelector('input[name="tts-voice-choice"]:checked')?.value || 'female';
                playBtn.disabled = true;
                const partial = selected || sectionSelect.value !== 'all';
                const isWarm = !partial && audioMemoryCache.has(`${material.id}:${voice}`);
                status.textContent = isWarm ? 'Status: Memuat audio siap putar…' : 'Status: Menyiapkan audio…';
                try {
                    let audioBlob;
                    if (!partial) {
                        audioBlob = await fetchFullAudioBlob(voice);
                    } else {
                        const endpoint = `${detailEndpoint.replace(/\/$/, '')}/audio`;
                        const response = await fetch(endpoint, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { Accept: 'audio/mpeg, application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({ voice, text }),
                        });
                        if (version !== audioRequestVersion) return;
                        if ([401, 403, 404, 409, 422].includes(response.status)) {
                            const err = new Error('Audio access restricted');
                            err.httpStatus = response.status;
                            throw err;
                        }
                        const contentType = response.headers.get('content-type') || '';
                        if (!response.ok || !/(audio\/mpeg|audio\/mp3)/i.test(contentType)) {
                            throw new Error('Audio provider unavailable');
                        }
                        audioBlob = new Blob([await response.arrayBuffer()], { type: 'audio/mpeg' });
                    }
                    if (version !== audioRequestVersion) return;
                    const objectUrl = URL.createObjectURL(audioBlob);
                    audioBlobCache.set(objectUrl, objectUrl);
                    audioEl.src = objectUrl;
                    audioEl.preservesPitch = true;
                    audioEl.playbackRate = Number(speedSelect.value) || 1;
                    audioEl.load();
                    audioEl.classList.remove('hidden');
                    activeAudioElement = audioEl;
                    pauseBtn.disabled = false;
                    repeatBtn.disabled = false;
                    pauseBtn.textContent = 'Jeda';
                    try {
                        await audioEl.play();
                        status.textContent = `Status: Memutar suara ${voice === 'male' ? 'Ardi' : 'Gadis'} (Bahasa Indonesia).`;
                    } catch (_) {
                        pauseBtn.textContent = 'Putar';
                        status.textContent = 'Status: Audio Bahasa Indonesia siap. Tekan tombol Putar pada pemutar audio di bawah.';
                    }
                } catch (err) {
                    if (version !== audioRequestVersion) return;
                    if (err?.httpStatus && [401, 403, 404, 409, 422].includes(err.httpStatus)) {
                        status.textContent = err.httpStatus === 401
                            ? 'Status: Sesi berakhir. Masuk kembali untuk melanjutkan.'
                            : 'Status: Materi tidak dapat dibacakan dengan layanan audio.';
                        if (err.httpStatus === 401) {
                            const loginLink = document.createElement('a');
                            loginLink.href = loginUrl;
                            loginLink.className = 'mt-2 inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand';
                            loginLink.dataset.ttsLogin = '';
                            loginLink.textContent = 'Masuk kembali';
                            status.insertAdjacentElement('afterend', loginLink);
                        }
                        return;
                    }
                    await playLocal(text, version, voice);
                } finally {
                    playBtn.disabled = false;
                }
            };

            // Pre-warm default voice quietly when student opens the Audio (TTS) tab
            const initialVoice = panel.querySelector('input[name="tts-voice-choice"]:checked')?.value || 'female';
            fetchFullAudioBlob(initialVoice).catch(() => {});

            playBtn.addEventListener('click', () => read(currentText()));
            pauseBtn.addEventListener('click', () => {
                if (activeAudioElement) {
                    if (audioEl.paused) { audioEl.play(); pauseBtn.textContent = 'Jeda'; status.textContent = 'Status: Melanjutkan audio server.'; }
                    else { audioEl.pause(); pauseBtn.textContent = 'Lanjutkan'; status.textContent = 'Status: Dijeda.'; }
                } else if ('speechSynthesis' in window) {
                    if (window.speechSynthesis.paused) { window.speechSynthesis.resume(); status.textContent = 'Status: Melanjutkan bacaan.'; pauseBtn.textContent = 'Jeda'; }
                    else if (window.speechSynthesis.speaking) { window.speechSynthesis.pause(); status.textContent = 'Status: Dijeda.'; pauseBtn.textContent = 'Lanjutkan'; }
                }
            });
            repeatBtn.addEventListener('click', () => { if (activeAudioElement) { audioEl.currentTime = 0; audioEl.play(); } else read(currentText()); });
            speedSelect.addEventListener('change', () => { audioEl.playbackRate = Number(speedSelect.value) || 1; if ('speechSynthesis' in window && window.speechSynthesis.speaking) read(currentText()); });
            sectionSelect.addEventListener('change', () => { stop(); status.textContent = `Status: Bagian dipilih: ${sectionSelect.selectedOptions[0]?.textContent}.`; });
            if (readableSections.length) {
                buttonRow?.append(
                    makeButton('Bagian sebelumnya', () => { const i = readableSections.findIndex(([key]) => key === sectionSelect.value); sectionSelect.value = readableSections[Math.max(0, i - 1)]?.[0] || 'all'; sectionSelect.dispatchEvent(new Event('change')); }),
                    makeButton('Bagian berikutnya', () => { const i = readableSections.findIndex(([key]) => key === sectionSelect.value); sectionSelect.value = readableSections[Math.min(readableSections.length - 1, i + 1)]?.[0] || readableSections[0][0]; sectionSelect.dispatchEvent(new Event('change')); }),
                );
            }
            buttonRow?.append(makeButton('Bacakan teks terpilih', () => selectedText ? read(selectedText, true) : (status.textContent = 'Status: Pilih teks materi terlebih dahulu, lalu coba lagi.')));
            buttonRow?.append(makeButton('Hentikan bacaan', () => { stop(); pauseBtn.disabled = true; repeatBtn.disabled = true; status.textContent = 'Status: Pembacaan dihentikan.'; }));
            audioEl.addEventListener('play', () => { pauseBtn.disabled = false; repeatBtn.disabled = false; pauseBtn.textContent = 'Jeda'; });
            audioEl.addEventListener('pause', () => { if (!audioEl.ended) { pauseBtn.textContent = 'Lanjutkan'; } });
            audioEl.addEventListener('ended', () => { status.textContent = 'Status: Pembacaan selesai.'; pauseBtn.textContent = 'Jeda'; pauseBtn.disabled = true; });
            panel.querySelectorAll('input[name="tts-voice-choice"]').forEach((radio) => radio.addEventListener('change', () => {
                stop();
                status.textContent = 'Status: Suara berubah. Tekan Putar bacaan untuk memulai kembali.';
                if (sectionSelect.value === 'all') fetchFullAudioBlob(radio.value).catch(() => {});
            }));
        };
        const renderBody = () => {
            stopActiveAudio();
            const modeRoot = detailState.querySelector('[data-mode-body]');
            if (modeRoot) {
                modeRoot.innerHTML = renderModePanel(material, sections, video, activeMode, audioSupported);
                bindTtsControls();
                modeRoot.querySelectorAll('[data-jump-section]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = document.getElementById(btn.dataset.jumpSection || '');
                        if (!target) return;
                        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
                        target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
                    });
                });
            }
            detailState.querySelectorAll('[data-format-mode]').forEach((button) => {
                const isSelected = button.dataset.formatMode === activeMode;
                button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                button.classList.toggle('border-ak-brand', isSelected);
                button.classList.toggle('bg-ak-brand', isSelected);
                button.classList.toggle('text-white', isSelected);
                button.classList.toggle('border-ak-line', !isSelected);
                button.classList.toggle('bg-ak-surface', !isSelected);
                button.classList.toggle('text-ak-navy', !isSelected);
            });
        };

        detailState.innerHTML = `<article class="min-w-0">` +
            `<header class="ak-bg-header border-b border-ak-line"><div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-7 sm:py-12 lg:px-10 lg:py-14">` +
            `<div class="flex flex-wrap items-center justify-between gap-3">` +
            `<p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark"><span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span><span>${escapeHtml(typeLabel)}</span></p>` +
            `<div class="flex flex-wrap items-center gap-2">` +
            `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border px-4 text-sm font-semibold transition-colors ${completed ? 'border-green-300 bg-green-50 text-green-900' : 'border-ak-line bg-ak-surface text-ak-navy hover:bg-ak-brand-soft hover:text-ak-brand'}" type="button" data-progress-toggle aria-pressed="${completed ? 'true' : 'false'}">${completed ? 'Selesai dibaca' : 'Tandai selesai'}</button>` +
            `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft hover:text-ak-brand" type="button" data-bookmark-toggle aria-pressed="${bookmarked ? 'true' : 'false'}">${bookmarked ? 'Tersimpan' : 'Simpan penanda'}</button>` +
            `</div></div>` +
            `<h1 class="mt-4 max-w-4xl text-3xl font-semibold leading-[1.06] tracking-[-0.025em] text-ak-navy sm:text-5xl">${escapeHtml(material.title || 'Materi Pembelajaran')}</h1>` +
            `<dl class="mt-8 grid gap-5 border-t border-ak-line pt-6 sm:grid-cols-3">` +
            `<div><dt class="text-xs font-medium text-ak-muted">Mata pelajaran</dt><dd class="mt-1 text-sm font-semibold text-ak-navy">${escapeHtml(subject)}</dd></div>` +
            `<div><dt class="text-xs font-medium text-ak-muted">Kelas</dt><dd class="mt-1 text-sm font-semibold text-ak-navy">${escapeHtml(currentClass)}</dd></div>` +
            `<div><dt class="text-xs font-medium text-ak-muted">Diterbitkan</dt><dd class="mt-1 text-sm font-semibold text-ak-navy">${escapeHtml(publishedDate)}</dd></div>` +
            `</dl>` +
            `<div class="mt-6 flex flex-wrap items-center gap-2.5 border-t border-ak-line pt-6" role="group" aria-label="Mode tampilan materi">` +
            modeButton('text', 'Mode Standar', true) +
            modeButton('simplified', 'Mode Sederhana', hasSimplified) +
            modeButton('audio', 'Audio (TTS)', audioSupported) +
            modeButton('visual', 'Visual & Video', hasVisual) +
            `<a class="ml-auto inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${escapeHtml(evaluationsUrl)}">Lihat tugas &amp; evaluasi ${icon('arrow-right', 'size-4 shrink-0')}</a>` +
            `</div></div></header>` +
            `<div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-7 lg:px-10"><div class="rounded-2xl border border-ak-line bg-ak-surface/95 px-5 shadow-sm sm:px-8 lg:px-10" data-mode-body></div></div>` +
            `<section class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-7 lg:px-10" aria-labelledby="ai-explanation-title" data-ai-explanation>` +
            `<div class="max-w-3xl border-t border-ak-line pt-6"><p class="text-xs font-semibold uppercase tracking-[0.1em] text-ak-teal-dark">Bantuan memahami materi</p><h2 class="mt-2 text-xl font-semibold text-ak-navy" id="ai-explanation-title">Jelaskan pilihan teks</h2><p class="mt-2 text-sm leading-6 text-ak-muted">Pilih kata atau kutipan dari isi materi, lalu pilih jenis penjelasan. Teks hanya dikirim setelah Anda memberi persetujuan di bawah.</p>` +
            `<p class="mt-3 text-sm text-ak-muted" role="status" aria-live="polite" data-ai-provider-status>Memeriksa ketersediaan bantuan AI…</p>` +
            `<p class="mt-4 rounded-lg bg-ak-paper px-4 py-3 text-sm leading-6 text-ak-ink" data-explanation-selection>Belum ada teks yang dipilih.</p>` +
            `<label class="mt-4 flex min-h-11 items-start gap-3 text-sm leading-6 text-ak-ink"><input class="mt-1 size-4 shrink-0" type="checkbox" data-explanation-consent><span>Saya menyetujui pengiriman teks pilihan dan konteks seperlunya dari revisi materi ini ke penyedia AI eksternal.</span></label>` +
            `<div class="mt-3 flex flex-wrap gap-2"><button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:cursor-not-allowed disabled:opacity-50" type="button" data-explain-mode="term" disabled>Jelaskan istilah</button><button class="inline-flex min-h-11 items-center rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:cursor-not-allowed disabled:opacity-50" type="button" data-explain-mode="passage" disabled>Jelaskan kutipan</button></div>` +
            `<p class="mt-3 text-sm text-ak-muted" role="status" aria-live="polite" data-explanation-status></p><div class="mt-3 hidden border-l-2 border-ak-brand bg-ak-paper px-4 py-3" data-explanation-result><p class="text-sm font-semibold text-ak-navy" data-explanation-label></p><p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-ak-ink" data-explanation-text></p><p class="mt-2 text-xs leading-5 text-ak-muted" data-explanation-notice></p></div></div></section>` +
            `</article>`;

        detailState.querySelectorAll('[data-explain-mode]').forEach((button) => {
            button.addEventListener('click', async () => {
                const selection = selectedText.trim();
                const consent = detailState.querySelector('[data-explanation-consent]');
                const status = detailState.querySelector('[data-explanation-status]');
                const result = detailState.querySelector('[data-explanation-result]');
                if (!selection || selection.length > 500) {
                    status.textContent = 'Pilih teks materi maksimal 500 karakter terlebih dahulu.';
                    return;
                }
                if (!consent?.checked) {
                    status.textContent = 'Setujui pemrosesan eksternal sebelum meminta penjelasan.';
                    return;
                }
                button.disabled = true;
                const requestVersion = ++explanationRequestVersion;
                status.textContent = 'Meminta penjelasan…';
                result.classList.add('hidden');
                try {
                    const response = await fetch(`${detailEndpoint.replace(/\/$/, '')}/explain`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ selected_text: selection, mode: button.dataset.explainMode, external_processing_approved: true }),
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (requestVersion !== explanationRequestVersion) return;
                    if (!response.ok) {
                        const message = response.status === 401 ? 'Sesi berakhir. Masuk kembali untuk melanjutkan.'
                            : response.status === 403 ? 'Pemrosesan eksternal belum diizinkan untuk revisi materi ini.'
                                : response.status === 429 ? 'Batas permintaan tercapai. Coba lagi nanti.'
                                    : response.status === 503 ? 'Layanan penjelasan belum tersedia. Materi tetap dapat dibaca.'
                                        : response.status >= 500 ? 'Layanan penjelasan mengalami kendala.'
                                            : 'Teks pilihan tidak dapat diproses. Pilih kembali dari materi.';
                        throw new Error(message);
                    }
                    const data = payload.data ?? {};
                    detailState.querySelector('[data-explanation-label]').textContent = data.label || 'Penjelasan berbantuan AI';
                    detailState.querySelector('[data-explanation-text]').textContent = data.explanation || '';
                    detailState.querySelector('[data-explanation-notice]').textContent = data.notice || 'Penjelasan AI dapat keliru. Gunakan materi asli sebagai rujukan.';
                    result.classList.remove('hidden');
                    status.textContent = 'Penjelasan tersedia.';
                } catch (error) {
                    if (requestVersion !== explanationRequestVersion) return;
                    status.textContent = error instanceof TypeError ? 'Koneksi gagal. Periksa jaringan dan coba lagi.' : error.message;
                } finally {
                    if (requestVersion === explanationRequestVersion) button.disabled = !selectedText || selectedText.length > 500;
                }
            });
        });

        const loadAiAvailability = async () => {
            const status = detailState.querySelector('[data-ai-provider-status]');
            const requestVersion = ++aiAvailabilityRequestVersion;
            try {
                const response = await fetch(new URL('/api/student/ai-learning/availability', window.location.origin), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: aiAvailabilityController.signal,
                });
                if (!response.ok) throw new Error(response.status === 401 ? 'Sesi berakhir. Masuk kembali untuk melanjutkan.' : 'Status bantuan AI belum dapat diperiksa.');
                const payload = await response.json();
                if (requestVersion !== aiAvailabilityRequestVersion) return;
                aiProviderConfigured = payload?.data?.provider_configured === true;
                if (status) status.textContent = aiProviderConfigured
                    ? 'Konfigurasi provider tersedia; koneksi diperiksa saat permintaan dan izin revisi tetap berlaku.'
                    : 'Provider AI belum dikonfigurasi. Materi tetap dapat dibaca dan TTS lokal tetap tersedia.';
            } catch (_) {
                if (requestVersion !== aiAvailabilityRequestVersion) return;
                aiProviderConfigured = null;
                if (status) status.textContent = 'Status provider tidak dapat diperiksa. Server tetap memvalidasi sebelum memproses teks.';
            } finally {
                if (requestVersion === aiAvailabilityRequestVersion) {
                    aiAvailabilityLoading = false;
                    detailState.querySelectorAll('[data-explain-mode]').forEach((button) => {
                        button.disabled = aiProviderConfigured === false || !selectedText || selectedText.length > 500;
                    });
                }
            }
        };
        loadAiAvailability();

        detailState.querySelectorAll('[data-format-mode]').forEach((button) => {
            button.addEventListener('click', () => {
                if (button.disabled) return;
                activeMode = button.dataset.formatMode;
                renderBody();
            });
        });

        const bookmarkButton = detailState.querySelector('[data-bookmark-toggle]');
        bookmarkButton?.addEventListener('click', async () => {
            bookmarkButton.disabled = true;
            try {
                const res = await fetch(`${detailEndpoint.replace(/\/$/, '')}/bookmark`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                });
                if (res.ok) {
                    const body = await res.json();
                    bookmarked = Boolean(body.data?.bookmarked);
                } else {
                    bookmarked = toggleBookmark(material.id || materialId);
                }
            } catch {
                bookmarked = toggleBookmark(material.id || materialId);
            } finally {
                bookmarkButton.disabled = false;
                bookmarkButton.setAttribute('aria-pressed', bookmarked ? 'true' : 'false');
                bookmarkButton.textContent = bookmarked ? 'Tersimpan' : 'Simpan penanda';
            }
        });

        const progressButton = detailState.querySelector('[data-progress-toggle]');
        progressButton?.addEventListener('click', async () => {
            progressButton.disabled = true;
            try {
                const res = await fetch(`${detailEndpoint.replace(/\/$/, '')}/progress`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ is_completed: !completed }),
                });
                if (res.ok) {
                    const body = await res.json();
                    completed = Boolean(body.data?.is_completed);
                }
            } finally {
                progressButton.disabled = false;
                progressButton.setAttribute('aria-pressed', completed ? 'true' : 'false');
                progressButton.textContent = completed ? 'Selesai dibaca' : 'Tandai selesai';
                progressButton.className = `inline-flex min-h-11 items-center gap-2 rounded-lg border px-4 text-sm font-semibold transition-colors ${completed ? 'border-green-300 bg-green-50 text-green-900' : 'border-ak-line bg-ak-surface text-ak-navy hover:bg-ak-brand-soft hover:text-ak-brand'}`;
            }
        });

        renderBody();
        const cleanupAudio = () => {
            explanationRequestVersion++;
            aiAvailabilityRequestVersion++;
            aiAvailabilityController.abort();
            stopActiveAudio();
            document.removeEventListener('selectionchange', selectionListener);
        };
        window.addEventListener('beforeunload', cleanupAudio, { once: true });
        onCleanup(() => {
            window.removeEventListener('beforeunload', cleanupAudio);
            cleanupAudio();
        });
    }

    function errorContent(error) {
        if (error instanceof RequestError) {
            if (error.status === 401) {
                return ['Sesi Anda telah berakhir. Silakan masuk kembali.', `<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-ak-brand hover:bg-ak-brand-soft" href="${escapeHtml(loginUrl)}">Masuk kembali</a>`];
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
        detailState.innerHTML = `<div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10"><section class="border-y border-red-200 py-10" role="alert"><span class="grid size-11 place-items-center rounded-lg bg-red-50 text-red-800">${icon('circle-alert')}</span><h2 class="mt-4 text-2xl font-semibold text-ak-navy">Detail materi belum dapat dimuat</h2><p class="mt-2 text-sm leading-6 text-ak-muted">${escapeHtml(message)}</p><div class="mt-5 flex flex-wrap items-center gap-3"><button class="inline-flex min-h-11 items-center rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="button" data-retry>Coba lagi</button>${action}</div></section></div>`;
        detailState.setAttribute('aria-busy', 'false');
    }

    async function loadDetail() {
        detailState.setAttribute('aria-busy', 'true');
        detailState.innerHTML = `<div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-7 lg:px-10"><div class="border-y border-ak-line py-10 text-sm text-ak-muted"><span class="mr-2 inline-block size-4 animate-spin rounded-full border-2 border-ak-line border-t-ak-brand motion-reduce:animate-none" aria-hidden="true"></span>Memuat detail materi…</div></div>`;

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
});
