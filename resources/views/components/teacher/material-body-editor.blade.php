@props([
    'placeholder' => "Tulis isi materi di sini, atau klik tombol Template di atas untuk struktur lengkap Kurikulum Merdeka…",
])

<div class="ak-material-composer overflow-hidden rounded-2xl border border-ak-line bg-ak-surface shadow-xs" data-ak-material-composer>
    {{-- Top Editorial Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ak-line bg-ak-paper/75 px-3 py-2.5 sm:px-4">
        <div class="flex flex-wrap items-center gap-1.5" role="toolbar" aria-label="Alat format teks materi">
            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="section"
                title="Tambah judul bagian baru ([NAMA BAGIAN])"
                aria-label="Tambah judul bagian"
            >
                <span class="font-mono text-[11px] text-ak-teal-dark">[§]</span>
                <span>Bagian</span>
            </button>
            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="subheading"
                title="Tambah subjudul (## Subjudul)"
                aria-label="Tambah subjudul"
            >
                <span class="font-mono text-[11px] text-ak-brand">H2</span>
                <span>Subjudul</span>
            </button>
            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="bold"
                title="Tebalkan teks terpilih (**teks**)"
                aria-label="Tebalkan teks"
            >
                <strong class="font-extrabold">B</strong>
                <span class="hidden sm:inline">Tebal</span>
            </button>
            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="ordered"
                title="Buat daftar bernomor (1. 2. 3.)"
                aria-label="Buat daftar bernomor"
            >
                <span class="font-mono text-[11px] text-ak-brand">1.</span>
                <span>Nomor</span>
            </button>
            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="bullet"
                title="Buat daftar poin (- Poin)"
                aria-label="Buat daftar poin"
            >
                <span class="font-bold text-ak-teal-dark">&bull;</span>
                <span>Poin</span>
            </button>
            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-ak-line bg-ak-surface px-2.5 text-xs font-semibold text-ak-navy transition-colors hover:border-ak-brand/40 hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="callout"
                title="Tambah kotak catatan penting (> Catatan)"
                aria-label="Tambah catatan penting"
            >
                <span class="font-mono text-[11px] text-ak-teal-dark">&gt;</span>
                <span class="hidden sm:inline">Catatan</span>
            </button>

            <span class="mx-0.5 hidden h-5 w-px bg-ak-line sm:inline-block" aria-hidden="true"></span>

            <button
                type="button"
                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-ak-teal/40 bg-ak-teal-soft px-2.5 text-xs font-semibold text-ak-teal-dark transition-colors hover:bg-ak-teal hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-action="template"
                title="Sisipkan struktur lengkap Kurikulum Merdeka (Tujuan, Penjelasan, Contoh, Istilah, Rangkuman)"
            >
                <span>Template Kurikulum</span>
            </button>
        </div>

        {{-- View Mode Switcher --}}
        <div class="inline-flex items-center rounded-xl border border-ak-line bg-ak-surface p-0.5 text-xs font-semibold" role="group" aria-label="Mode tampilan editor">
            <button
                type="button"
                class="min-h-8 rounded-lg px-2.5 text-ak-muted transition-colors hover:text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-view="write"
                aria-pressed="false"
            >
                Tulis
            </button>
            <button
                type="button"
                class="hidden min-h-8 rounded-lg px-2.5 text-ak-muted transition-colors hover:text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand lg:inline-flex lg:items-center"
                data-composer-view="split"
                aria-pressed="true"
            >
                Bagi Dua
            </button>
            <button
                type="button"
                class="min-h-8 rounded-lg px-2.5 text-ak-muted transition-colors hover:text-ak-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand"
                data-composer-view="preview"
                aria-pressed="false"
            >
                Pratinjau Siswa
            </button>
        </div>
    </div>

    {{-- Split / Single Workspace --}}
    <div class="grid divide-y divide-ak-line lg:grid-cols-2 lg:divide-x lg:divide-y-0" data-composer-grid>
        {{-- Write Pane --}}
        <div class="flex min-w-0 flex-col bg-ak-surface" data-composer-write-pane>
            <div class="flex items-center justify-between border-b border-ak-line/70 px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.1em] text-ak-muted">
                <span>Editor Teks Terstruktur</span>
                <span class="font-normal normal-case tracking-normal text-ak-muted">Gunakan <code class="rounded bg-ak-paper px-1 font-mono text-[11px] text-ak-navy">[BAGIAN]</code>, <code class="rounded bg-ak-paper px-1 font-mono text-[11px] text-ak-navy">## Subjudul</code>, <code class="rounded bg-ak-paper px-1 font-mono text-[11px] text-ak-navy">1.</code></span>
            </div>
            <textarea
                class="min-h-[380px] w-full flex-1 resize-y border-0 bg-transparent px-4 py-4 font-sans text-sm leading-7 text-ak-navy placeholder:text-ak-muted/80 focus:outline-none focus:ring-0 disabled:cursor-not-allowed disabled:opacity-65"
                id="body"
                name="body"
                maxlength="200000"
                placeholder="{{ $placeholder }}"
                aria-required="true"
                aria-describedby="error-body"
            ></textarea>
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ak-line/70 bg-ak-paper/45 px-4 py-2 text-xs text-ak-muted">
                <span data-composer-stats>0 kata &middot; 0 bagian</span>
                <span>Otomatis disinkronkan ke pratinjau siswa</span>
            </div>
        </div>

        {{-- Live Student Editorial Preview Pane --}}
        <div class="flex min-w-0 flex-col bg-ak-paper/35" data-composer-preview-pane>
            <div class="flex items-center justify-between border-b border-ak-line/70 bg-ak-surface/80 px-4 py-2">
                <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.12em] text-ak-teal-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-ak-teal-dark" aria-hidden="true"></span>
                    Pratinjau Baca Siswa
                </span>
                <span class="rounded-full bg-ak-brand-soft px-2.5 py-0.5 text-[11px] font-semibold text-ak-brand">
                    Mode Standar
                </span>
            </div>
            <div class="max-h-[540px] flex-1 overflow-y-auto px-4 py-5 sm:px-6" data-composer-preview-content></div>
        </div>
    </div>
</div>

<script>
(() => {
    const escHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const formatInline = (text) => {
        let html = escHtml(text);
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-ak-navy">$1</strong>');
        html = html.replace(/`([^`]+)`/g, '<code class="rounded bg-ak-paper px-1.5 py-0.5 font-mono text-xs text-ak-navy">$1</code>');
        html = html.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" class="font-medium text-ak-brand underline underline-offset-2">$1</a>');
        return html;
    };

    const renderBlocks = (rawBody) => {
        const lines = String(rawBody || '').replace(/\r\n/g, '\n').split('\n');
        let html = '';
        let listType = null;
        let orderedCounter = 0;

        const closeList = () => {
            if (listType === 'ol') html += '</ol>';
            if (listType === 'ul') html += '</ul>';
            listType = null;
            orderedCounter = 0;
        };

        for (const rawLine of lines) {
            const line = rawLine.trim();
            if (!line) {
                closeList();
                continue;
            }

            const subHeadingMatch = line.match(/^#{2,4}\s+(.+)$/);
            if (subHeadingMatch) {
                closeList();
                html += `<h4 class="mt-5 mb-2 border-l-2 border-ak-teal pl-3 text-base font-bold tracking-tight text-ak-navy">${formatInline(subHeadingMatch[1])}</h4>`;
                continue;
            }

            const calloutMatch = line.match(/^>\s*(.+)$/);
            if (calloutMatch) {
                closeList();
                html += `<div class="my-3 rounded-xl border-l-2 border-ak-brand bg-ak-brand-soft/65 px-4 py-3 text-sm leading-relaxed text-ak-navy">${formatInline(calloutMatch[1])}</div>`;
                continue;
            }

            const orderedMatch = line.match(/^(\d+)[.)]\s+(.+)$/);
            if (orderedMatch) {
                if (listType !== 'ol') {
                    closeList();
                    listType = 'ol';
                    orderedCounter = 0;
                    html += '<ol class="my-3 space-y-2.5">';
                }
                orderedCounter++;
                const badgeNum = String(orderedMatch[1]).padStart(2, '0');
                html += `<li class="flex items-start gap-3 text-sm leading-relaxed text-ak-ink"><span class="mt-0.5 inline-flex h-6 min-w-6 shrink-0 items-center justify-center rounded-md bg-ak-brand-soft px-1.5 font-mono text-[11px] font-bold text-ak-brand">${badgeNum}</span><span class="min-w-0 flex-1">${formatInline(orderedMatch[2])}</span></li>`;
                continue;
            }

            const bulletMatch = line.match(/^[-*•]\s+(.+)$/);
            if (bulletMatch) {
                if (listType !== 'ul') {
                    closeList();
                    listType = 'ul';
                    html += '<ul class="my-3 space-y-2">';
                }
                html += `<li class="flex items-start gap-2.5 text-sm leading-relaxed text-ak-ink"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ak-teal-dark" aria-hidden="true"></span><span class="min-w-0 flex-1">${formatInline(bulletMatch[1])}</span></li>`;
                continue;
            }

            closeList();
            const kvMatch = line.match(/^([^:]{2,42}):\s+(.+)$/);
            if (kvMatch && !/^https?$/i.test(kvMatch[1])) {
                html += `<p class="my-2 text-sm leading-relaxed text-ak-ink"><span class="font-semibold text-ak-navy">${escHtml(kvMatch[1])}:</span> ${formatInline(kvMatch[2])}</p>`;
                continue;
            }

            html += `<p class="my-2.5 text-sm leading-7 text-ak-ink">${formatInline(line)}</p>`;
        }

        closeList();
        return html;
    };

    const renderMaterialPreview = (container, rawText, options = {}) => {
        if (!container) return;
        const text = String(rawText || '').replace(/\r\n/g, '\n').trim();
        const title = String(options.title || '').trim();
        const description = String(options.description || '').trim();

        if (!text) {
            container.innerHTML = `
                <div class="rounded-xl border border-dashed border-ak-line bg-ak-surface/80 p-6 text-center">
                    <p class="text-sm font-semibold text-ak-navy">Pratinjau baca siswa masih kosong</p>
                    <p class="mt-1.5 text-xs leading-relaxed text-ak-muted">Mulai mengetik di editor atau klik <strong>Template Kurikulum</strong> di toolbar atas untuk melihat hierarki judul, subjudul, dan daftar bernomor persis seperti tampilan siswa.</p>
                </div>`;
            return;
        }

        let headerHtml = '';
        if (title || description) {
            headerHtml = `
                <div class="mb-5 border-b border-ak-line pb-4">
                    ${title ? `<h3 class="text-xl font-bold tracking-tight text-ak-navy">${escHtml(title)}</h3>` : ''}
                    ${description ? `<p class="mt-1.5 text-sm leading-relaxed text-ak-muted">${escHtml(description)}</p>` : ''}
                </div>`;
        }

        const sectionRegex = /^\[([A-Z0-9 &\/\-]+)\]\s*$/gm;
        const matches = [...text.matchAll(sectionRegex)];

        if (!matches.length) {
            container.innerHTML = `
                <div class="rounded-2xl border border-ak-line bg-ak-surface p-5 shadow-xs">
                    ${headerHtml}
                    <div class="min-w-0">${renderBlocks(text)}</div>
                </div>`;
            return;
        }

        const sections = [];
        const preamble = text.slice(0, matches[0].index).trim();
        if (preamble) {
            sections.push({ heading: 'PENGANTAR MATERI', body: preamble });
        }

        matches.forEach((match, idx) => {
            const start = match.index + match[0].length;
            const end = idx + 1 < matches.length ? matches[idx + 1].index : text.length;
            sections.push({
                heading: match[1].trim(),
                body: text.slice(start, end).trim(),
            });
        });

        const cardsHtml = sections.map((sec, idx) => {
            const num = String(idx + 1).padStart(2, '0');
            return `
                <section class="rounded-2xl border border-ak-line bg-ak-surface p-5 shadow-xs">
                    <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-ak-teal-dark">${num} / ${escHtml(sec.heading)}</p>
                    <div class="mt-3 min-w-0">${renderBlocks(sec.body)}</div>
                </section>`;
        }).join('');

        container.innerHTML = `${headerHtml}<div class="space-y-4">${cardsHtml}</div>`;
    };

    window.akRenderMaterialPreview = renderMaterialPreview;

    const composer = document.querySelector('[data-ak-material-composer]');
    if (!composer) return;

    const textarea = composer.querySelector('#body');
    const titleInput = document.getElementById('title');
    const descInput = document.getElementById('description');
    const previewContent = composer.querySelector('[data-composer-preview-content]');
    const statsEl = composer.querySelector('[data-composer-stats]');
    const grid = composer.querySelector('[data-composer-grid]');
    const writePane = composer.querySelector('[data-composer-write-pane]');
    const previewPane = composer.querySelector('[data-composer-preview-pane]');
    const viewButtons = [...composer.querySelectorAll('[data-composer-view]')];

    let activeView = window.innerWidth >= 1024 ? 'split' : 'write';

    const applyView = (mode) => {
        activeView = mode;
        viewButtons.forEach((btn) => {
            const isActive = btn.dataset.composerView === mode;
            btn.setAttribute('aria-pressed', String(isActive));
            btn.classList.toggle('bg-ak-brand', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('text-ak-muted', !isActive);
        });

        if (mode === 'write') {
            grid.classList.remove('lg:grid-cols-2');
            writePane.classList.remove('hidden');
            previewPane.classList.add('hidden');
        } else if (mode === 'preview') {
            grid.classList.remove('lg:grid-cols-2');
            writePane.classList.add('hidden');
            previewPane.classList.remove('hidden');
            syncPreview();
        } else {
            grid.classList.add('lg:grid-cols-2');
            writePane.classList.remove('hidden');
            previewPane.classList.remove('hidden');
            syncPreview();
        }
    };

    const syncPreview = () => {
        if (!textarea) return;
        const val = textarea.value || '';
        const words = val.trim() ? val.trim().split(/\s+/).length : 0;
        const mins = Math.max(1, Math.ceil(words / 180));
        const sectionCount = (val.match(/^\[([A-Z0-9 &\/\-]+)\]\s*$/gm) || []).length;
        if (statsEl) {
            statsEl.textContent = words
                ? `${words} kata · ~${mins} menit baca · ${sectionCount} bagian`
                : '0 kata · 0 bagian';
        }
        renderMaterialPreview(previewContent, val, {
            title: titleInput?.value || '',
            description: descInput?.value || '',
        });
    };

    const insertFormatted = (action) => {
        if (!textarea || textarea.disabled) return;
        const start = textarea.selectionStart ?? textarea.value.length;
        const end = textarea.selectionEnd ?? textarea.value.length;
        const selected = textarea.value.slice(start, end);
        const before = textarea.value.slice(0, start);
        const after = textarea.value.slice(end);
        const needsLeadBreak = before.length > 0 && !before.endsWith('\n\n') ? (before.endsWith('\n') ? '\n' : '\n\n') : '';

        let snippet = '';
        if (action === 'section') {
            const label = (selected || 'JUDUL BAGIAN').toUpperCase();
            snippet = `${needsLeadBreak}[${label}]\nTulis penjelasan bagian ini…\n`;
        } else if (action === 'subheading') {
            snippet = `${needsLeadBreak}## ${selected || 'Subjudul Materi'}\n`;
        } else if (action === 'bold') {
            snippet = `**${selected || 'kata kunci penting'}**`;
        } else if (action === 'ordered') {
            const items = (selected || 'Langkah pertama\nLangkah kedua\nLangkah ketiga')
                .split('\n')
                .filter((l) => l.trim() !== '')
                .map((l, i) => `${i + 1}. ${l.replace(/^\d+[.)]\s*/, '')}`)
                .join('\n');
            snippet = `${needsLeadBreak}${items}\n`;
        } else if (action === 'bullet') {
            const items = (selected || 'Poin utama pertama\nPoin utama kedua')
                .split('\n')
                .filter((l) => l.trim() !== '')
                .map((l) => `- ${l.replace(/^[-*•]\s*/, '')}`)
                .join('\n');
            snippet = `${needsLeadBreak}${items}\n`;
        } else if (action === 'callout') {
            snippet = `${needsLeadBreak}> Catatan penting: ${selected || 'Ringkasan konsep kunci yang wajib diingat siswa.'}\n`;
        } else if (action === 'template') {
            if (textarea.value.trim() && !window.confirm('Sisipkan Template Kurikulum di akhir isi materi saat ini?')) {
                return;
            }
            const tpl = [
                '[TUJUAN PEMBELAJARAN]',
                '1. Siswa mampu memahami konsep utama materi ini secara runtut.',
                '2. Siswa mampu menerapkan konsep pada contoh kehidupan sehari-hari.',
                '',
                '[PENJELASAN MATERI]',
                '## Konsep Dasar',
                'Jelaskan inti materi dengan kalimat yang jelas dan mudah dipahami.',
                '',
                '> Catatan penting: Soroti rumus, aturan, atau istilah kunci di sini.',
                '',
                '[CONTOH & PENERAPAN]',
                '1. Tuliskan contoh soal atau studi kasus nyata.',
                '2. Jelaskan langkah penyelesaiannya secara bertahap.',
                '',
                '[ISTILAH PENTING]',
                'Istilah 1: Pengertian singkat dan jelas.',
                'Istilah 2: Pengertian singkat dan jelas.',
                '',
                '[RANGKUMAN]',
                '- Poin ringkasan pertama yang perlu diingat.',
                '- Poin ringkasan kedua sebagai penutup.',
            ].join('\n');
            textarea.value = textarea.value.trim() ? `${textarea.value.trim()}\n\n${tpl}` : tpl;
            textarea.focus();
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
            syncPreview();
            return;
        }

        textarea.value = `${before}${snippet}${after}`;
        const caret = before.length + snippet.length;
        textarea.focus();
        textarea.setSelectionRange(caret, caret);
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        syncPreview();
    };

    composer.querySelectorAll('[data-composer-action]').forEach((btn) => {
        btn.addEventListener('click', () => insertFormatted(btn.dataset.composerAction));
    });

    viewButtons.forEach((btn) => {
        btn.addEventListener('click', () => applyView(btn.dataset.composerView));
    });

    textarea?.addEventListener('input', syncPreview);
    titleInput?.addEventListener('input', syncPreview);
    descInput?.addEventListener('input', syncPreview);
    window.akSyncMaterialPreview = syncPreview;

    applyView(activeView);
    syncPreview();
})();
</script>
