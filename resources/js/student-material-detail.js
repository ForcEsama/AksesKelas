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

    const formatInlineText = (rawLine) => linkifyUrls(formatMathHtml(escapeHtml(rawLine)));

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
            ? `<div class="overflow-hidden border border-ak-line bg-black"><iframe class="aspect-video w-full" src="https://www.youtube-nocookie.com/embed/${encodeURIComponent(video.youtubeId)}?rel=0" title="Video pembelajaran: ${escapeHtml(video.title)}" width="1280" height="720" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>`
            : '';

        return `<div class="min-w-0 space-y-5">` +
            embed +
            `<div class="border border-ak-line bg-ak-paper p-5 sm:p-6">` +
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

    function editorialRow(num, label, heading, innerHtml, extraAttrs = '') {
        return `<section class="grid gap-5 border-b border-ak-line py-9 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start lg:gap-12" ${extraAttrs}><div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">${num} / ${label}</p><h2 class="mt-2 text-xl font-semibold tracking-tight text-ak-navy">${heading}</h2></div><div class="min-w-0">${innerHtml}</div></section>`;
    }

    function renderStructuredSections(sections, video, startSection) {
        const order = [
            ['INFORMASI MATERI', 'Identitas', 'Informasi materi'],
            ['TUJUAN PEMBELAJARAN', 'Capaian', 'Tujuan pembelajaran'],
            ['PENJELASAN MATERI', 'Mode standar', 'Pembahasan mendalam & contoh'],
            ['KONSEP KUNCI & GLOSARIUM', 'Istilah', 'Konsep kunci & glosarium'],
            ['RANGKUMAN & PERTANYAAN ULASAN', 'Refleksi', 'Rangkuman & pertanyaan ulasan'],
            ['REFERENSI KURIKULUM', 'Sumber resmi', 'Referensi buku & CP Fase D'],
        ];
        let idx = startSection;
        let html = '';

        order.forEach(([key, kicker, heading]) => {
            if (!sections[key]) return;
            const num = String(idx++).padStart(2, '0');
            html += editorialRow(
                num,
                kicker,
                heading,
                `<div class="materials-detail-text max-w-[65ch] space-y-5 text-base leading-8 text-ak-ink sm:text-[1.0625rem]">${renderEditorialBlocks(sections[key])}</div>`
            );

            if (key === 'PENJELASAN MATERI' && video) {
                const videoNum = String(idx++).padStart(2, '0');
                html += editorialRow(videoNum, 'Video belajar', 'Video pembelajaran terkait', renderVideoCard(video));
            }
        });

        return { html, nextSection: idx };
    }

    function renderModePanel(material, sections, video, activeMode, ttsSupported) {
        const attachments = Array.isArray(material.attachments) ? material.attachments : [];
        const hasSimplified = Boolean(sections && sections['MODE SEDERHANA']);
        const hasVisualNotes = Boolean(sections && sections['SARAN VISUAL & MEDIA']);

        if (activeMode === 'simplified') {
            if (!hasSimplified) {
                return `<section class="border-b border-ak-line py-9"><p class="text-sm leading-6 text-ak-muted">Versi ringkas (Mode Sederhana) belum tersedia untuk materi ini.</p></section>`;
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
                `<p class="text-sm leading-6 text-ak-ink">Pembacaan memakai suara Bahasa Indonesia yang tersedia secara lokal di perangkat. Teks tidak dikirim oleh AksesKelas ke server. Jika suara lokal tidak tersedia, pembacaan dinonaktifkan.</p>` +
                `<p class="mt-3 text-xs font-semibold uppercase tracking-[0.08em] text-ak-teal-dark" data-tts-status aria-live="polite">Status: Siap diputar</p>` +
                `<div class="mt-5 grid max-w-xs gap-4">` +
                `<label class="grid gap-1.5 text-xs font-semibold uppercase tracking-[0.06em] text-ak-navy" for="tts-speed">Kecepatan<select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 text-sm font-normal normal-case tracking-normal text-ak-ink" id="tts-speed" data-tts-speed>${speedOptions}</select></label>` +
                `</div>` +
                `<div class="mt-5 flex flex-wrap items-center gap-2.5">` +
                `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-ak-brand px-4 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:opacity-60" type="button" data-tts-play>Putar bacaan</button>` +
                `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft disabled:opacity-50" type="button" data-tts-pause disabled>Jeda</button>` +
                `<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft disabled:opacity-50" type="button" data-tts-restart disabled>Ulangi dari awal</button>` +
                `</div>` +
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
        const body = sections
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
        const hasSimplified = Boolean(sections && sections['MODE SEDERHANA']);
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
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const stopActiveAudio = () => {
            stopSpeech();
        };

        const selectionListener = () => {
            const selection = window.getSelection();
            const selectedNode = selection?.anchorNode?.parentElement;
            selectedText = selectedNode?.closest('.materials-detail-text, .materials-detail-description')
                ? selection.toString().trim()
                : '';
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
            const buttonRow = panel.querySelector('.mt-5.flex.flex-wrap');
            if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
                status.textContent = 'Status: Pembaca suara lokal tidak tersedia pada browser ini.';
                playBtn.disabled = true;
                return;
            }

            const readableSections = Object.entries(sections || {}).filter(([key, value]) => key !== 'VIDEO PEMBELAJARAN' && value.trim());
            const sectionSelect = document.createElement('select');
            sectionSelect.className = 'min-h-11 w-full rounded-lg border border-ak-line bg-white px-3 text-sm text-ak-ink';
            sectionSelect.setAttribute('aria-label', 'Pilih bagian bacaan');
            sectionSelect.innerHTML = '<option value="all">Seluruh materi</option>' + readableSections.map(([key]) => `<option value="${escapeHtml(key)}">${escapeHtml(key.replaceAll('&', 'dan').toLowerCase())}</option>`).join('');
            const sectionLabel = document.createElement('label');
            sectionLabel.className = 'grid min-w-0 flex-1 gap-1.5 text-sm font-semibold text-ak-navy';
            sectionLabel.append('Bagian bacaan', sectionSelect);
            const sectionControls = document.createElement('div');
            sectionControls.className = 'mt-4 flex flex-wrap items-end gap-3';
            if (readableSections.length) sectionControls.append(sectionLabel);
            const speedLabel = speedSelect?.closest('label');
            if (speedLabel) { speedLabel.classList.add('min-w-40'); sectionControls.append(speedLabel); }
            buttonRow?.parentElement?.insertBefore(sectionControls, buttonRow);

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
            const read = (text) => {
                if (!text.trim()) { status.textContent = 'Status: Tidak ada teks yang dapat dibacakan.'; return; }
                window.speechSynthesis.cancel();
                const voice = window.speechSynthesis.getVoices().find((item) => item.localService && /^id([-_]|$)/i.test(item.lang));
                if (!voice) { status.textContent = 'Status: Suara Bahasa Indonesia lokal tidak tersedia. Pembacaan tidak dikirim ke layanan eksternal.'; return; }
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID';
                utterance.rate = Number(speedSelect.value) || 1;
                utterance.voice = voice;
                utterance.onstart = () => { status.textContent = 'Status: Membaca dengan suara perangkat.'; pauseBtn.disabled = false; repeatBtn.disabled = false; pauseBtn.textContent = 'Jeda'; };
                utterance.onend = () => { status.textContent = 'Status: Pembacaan selesai.'; pauseBtn.textContent = 'Jeda'; pauseBtn.disabled = true; };
                utterance.onerror = () => { status.textContent = 'Status: Pembacaan gagal pada mesin suara perangkat.'; };
                window.speechSynthesis.speak(utterance);
                status.textContent = 'Status: Menyiapkan suara perangkat.';
            };

            playBtn.addEventListener('click', () => read(currentText()));
            pauseBtn.addEventListener('click', () => {
                if (window.speechSynthesis.paused) { window.speechSynthesis.resume(); status.textContent = 'Status: Melanjutkan bacaan.'; pauseBtn.textContent = 'Jeda'; }
                else if (window.speechSynthesis.speaking) { window.speechSynthesis.pause(); status.textContent = 'Status: Dijeda.'; pauseBtn.textContent = 'Lanjutkan'; }
            });
            repeatBtn.addEventListener('click', () => read(currentText()));
            speedSelect.addEventListener('change', () => { if (window.speechSynthesis.speaking) read(currentText()); });
            sectionSelect.addEventListener('change', () => { window.speechSynthesis.cancel(); status.textContent = `Status: Bagian dipilih: ${sectionSelect.selectedOptions[0]?.textContent}.`; });
            if (readableSections.length) {
                buttonRow?.append(
                    makeButton('Bagian sebelumnya', () => { const i = readableSections.findIndex(([key]) => key === sectionSelect.value); sectionSelect.value = readableSections[Math.max(0, i - 1)]?.[0] || 'all'; sectionSelect.dispatchEvent(new Event('change')); }),
                    makeButton('Bagian berikutnya', () => { const i = readableSections.findIndex(([key]) => key === sectionSelect.value); sectionSelect.value = readableSections[Math.min(readableSections.length - 1, i + 1)]?.[0] || readableSections[0][0]; sectionSelect.dispatchEvent(new Event('change')); }),
                );
            }
            buttonRow?.append(makeButton('Bacakan teks terpilih', () => selectedText ? read(selectedText) : (status.textContent = 'Status: Pilih teks materi terlebih dahulu, lalu coba lagi.')));
            buttonRow?.append(makeButton('Hentikan bacaan', () => { window.speechSynthesis.cancel(); pauseBtn.disabled = true; repeatBtn.disabled = true; status.textContent = 'Status: Pembacaan dihentikan.'; }));
        };
        const renderBody = () => {
            stopActiveAudio();
            const modeRoot = detailState.querySelector('[data-mode-body]');
            if (modeRoot) {
                modeRoot.innerHTML = renderModePanel(material, sections, video, activeMode, audioSupported);
                bindTtsControls();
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
            `<div class="mx-auto w-full max-w-6xl px-4 sm:px-7 lg:px-10" data-mode-body></div>` +
            `</article>`;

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
