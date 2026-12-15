import { runCleanups, runPages, setSwapping } from './ak-lifecycle';

const EXCLUDED_PATH_PATTERNS = [
    /\/attachments\//i,
    /\/lampiran\//i,
    /\/audio\b/i,
    /^\/api\//i,
    /^\/storage\//i,
    /\.(pdf|zip|rar|7z|png|jpe?g|gif|webp|svg|ico|mp3|wav|ogg|mp4|webm|docx?|xlsx?|pptx?)$/i,
];

const NON_EXECUTABLE_SCRIPT_TYPES = new Set([
    'application/json',
    'application/ld+json',
    'importmap',
    'speculationrules',
    'text/template',
    'text/html',
]);

/**
 * Zero-dependency client-side navigator for AksesKelas Blade pages.
 * Intercepts internal same-origin GET links, preserves Laravel auth/middleware
 * redirects, syncs head/body state, and manages script lifecycles cleanly.
 */
function initAkNavigate() {
    if (window.__akNavigateInitialized) {
        return;
    }
    window.__akNavigateInitialized = true;

    const loadedModuleScripts = new Set(
        Array.from(document.querySelectorAll('script[type="module"][src]'))
            .map((script) => normalizeUrl(script.src))
            .filter(Boolean),
    );

    const loadedStylesheets = new Set(
        Array.from(document.querySelectorAll('link[rel="stylesheet"][href]'))
            .map((link) => normalizeUrl(link.href))
            .filter(Boolean),
    );

    let activeController = null;
    let progressBar = null;
    let progressShowTimer = null;
    let progressTrickleTimer = null;
    let skeletonTimer = null;
    let lastDocumentPath = `${window.location.pathname}${window.location.search}`;
    const PAGE_CACHE_TTL_MS = 30000;
    const PAGE_CACHE_MAX = 16;
    const pageCache = new Map();
    const inflightPrefetches = new Map();
    let prefetchHoverTimer = null;

    function getCachedPage(url) {
        const entry = pageCache.get(url);
        if (!entry) return null;
        if (Date.now() - entry.ts > PAGE_CACHE_TTL_MS) {
            pageCache.delete(url);
            return null;
        }
        return entry;
    }

    function setCachedPage(url, html, finalUrl) {
        if (pageCache.size >= PAGE_CACHE_MAX) {
            pageCache.delete(pageCache.keys().next().value);
        }
        pageCache.set(url, { html, finalUrl, ts: Date.now() });
    }

    function prefetchUrl(url) {
        if (!url || getCachedPage(url) || inflightPrefetches.has(url)) return;
        const promise = fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html, application/xhtml+xml',
                'X-AK-Navigate': '1',
                'X-AK-Prefetch': '1',
            },
        })
            .then(async (res) => {
                const ct = res.headers.get('content-type') || '';
                const resolved = res.url || url;
                if (
                    !res.ok ||
                    !ct.includes('text/html') ||
                    new URL(resolved, window.location.href).origin !== window.location.origin
                ) {
                    return null;
                }
                const html = await res.text();
                setCachedPage(url, html, resolved);
                if (resolved !== url) setCachedPage(resolved, html, resolved);
                return { html, finalUrl: resolved };
            })
            .catch(() => null)
            .finally(() => inflightPrefetches.delete(url));
        inflightPrefetches.set(url, promise);
    }

    document.addEventListener('pointerover', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || !shouldInterceptLink(link)) return;
        const targetUrl = new URL(link.href, window.location.href);
        if (isSamePageHashLink(targetUrl, window.location)) return;
        window.clearTimeout(prefetchHoverTimer);
        prefetchHoverTimer = window.setTimeout(() => prefetchUrl(targetUrl.href), 55);
    }, { passive: true });

    document.addEventListener('touchstart', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || !shouldInterceptLink(link)) return;
        const targetUrl = new URL(link.href, window.location.href);
        if (isSamePageHashLink(targetUrl, window.location)) return;
        prefetchUrl(targetUrl.href);
    }, { passive: true });

    document.addEventListener('submit', () => pageCache.clear(), true);
    window.addEventListener('ak:invalidate-cache', () => pageCache.clear());

    stampHistoryState(window.scrollY);

    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || !shouldInterceptLink(link)) {
            return;
        }

        const targetUrl = new URL(link.href, window.location.href);

        if (isSamePageHashLink(targetUrl, window.location)) {
            return;
        }

        event.preventDefault();
        link.dataset.akPending = '1';
        navigate(targetUrl.href, { historyMode: 'push' });
    });

    window.addEventListener('popstate', (event) => {
        const nextDocumentPath = `${window.location.pathname}${window.location.search}`;
        if (nextDocumentPath === lastDocumentPath) {
            return;
        }
        lastDocumentPath = nextDocumentPath;
        const savedScrollY = typeof event.state?.scrollY === 'number' ? event.state.scrollY : 0;
        navigate(window.location.href, { historyMode: 'pop', restoreScrollY: savedScrollY });
    });

    function shouldInterceptLink(link) {
        if (
            link.hasAttribute('download') ||
            link.hasAttribute('data-ak-no-navigate') ||
            link.closest('[data-ak-no-navigate]')
        ) {
            return false;
        }

        const target = (link.getAttribute('target') || '').trim().toLowerCase();
        if (target && target !== '_self') {
            return false;
        }

        const rel = (link.getAttribute('rel') || '').toLowerCase().split(/\s+/);
        if (rel.includes('external')) {
            return false;
        }

        const rawHref = (link.getAttribute('href') || '').trim();
        if (!rawHref || rawHref.startsWith('#')) {
            return false;
        }

        let url;
        try {
            url = new URL(link.href, window.location.href);
        } catch {
            return false;
        }

        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            return false;
        }

        if (url.origin !== window.location.origin) {
            return false;
        }

        if (EXCLUDED_PATH_PATTERNS.some((pattern) => pattern.test(url.pathname))) {
            return false;
        }

        return true;
    }

    function isSamePageHashLink(targetUrl, currentLocation) {
        return (
            targetUrl.pathname === currentLocation.pathname &&
            targetUrl.search === currentLocation.search &&
            targetUrl.hash !== ''
        );
    }

    async function navigate(targetUrl, { historyMode = 'push', restoreScrollY = 0 } = {}) {
        if (activeController) {
            activeController.abort();
        }

        const controller = new AbortController();
        activeController = controller;

        if (historyMode === 'push') {
            stampHistoryState(window.scrollY);
        }

        let response;
        let html;
        let finalUrl = targetUrl;

        const cached = getCachedPage(targetUrl);
        if (cached) {
            html = cached.html;
            finalUrl = cached.finalUrl;
            flashQuickProgressBar();
        } else {
            startProgressBar();
            scheduleEditorialSkeleton();
            try {
                response = await fetch(targetUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'text/html, application/xhtml+xml',
                        'X-AK-Navigate': '1',
                    },
                    signal: controller.signal,
                });

                const contentType = response.headers.get('content-type') || '';
                finalUrl = response.url || targetUrl;

                if (
                    !response.ok ||
                    !contentType.includes('text/html') ||
                    new URL(finalUrl, window.location.href).origin !== window.location.origin
                ) {
                    finishProgressBar();
                    window.location.assign(targetUrl);
                    return;
                }

                html = await response.text();
                setCachedPage(targetUrl, html, finalUrl);
                if (finalUrl !== targetUrl) setCachedPage(finalUrl, html, finalUrl);
            } catch (error) {
                if (error?.name === 'AbortError') {
                    return;
                }
                finishProgressBar();
                window.location.assign(targetUrl);
                return;
            }
        }

        if (activeController !== controller) {
            return;
        }

        const parsedDoc = new DOMParser().parseFromString(html, 'text/html');

        if (!parsedDoc?.body) {
            finishProgressBar();
            window.location.assign(finalUrl);
            return;
        }

        window.dispatchEvent(
            new CustomEvent('ak:before-navigate', {
                detail: { from: window.location.href, to: finalUrl },
            }),
        );

        runCleanups();

        document.querySelectorAll('dialog[open]').forEach((dialog) => {
            try {
                dialog.close();
            } catch {
                // Ignore dialogs already detached or mid-transition
            }
        });

        await syncHead(parsedDoc);

        if (activeController !== controller) {
            return;
        }

        syncBodyAttributes(parsedDoc.body);

        const nextNodes = Array.from(parsedDoc.body.childNodes).map((node) =>
            document.adoptNode(node),
        );
        document.body.replaceChildren(...nextNodes);
        const nextMain = document.querySelector('main');
        if (nextMain) {
            nextMain.classList.add('ak-page-enter');
        }

        if (historyMode === 'push') {
            try {
                const pushed = new URL(finalUrl, window.location.href);
                lastDocumentPath = `${pushed.pathname}${pushed.search}`;
            } catch {
                // Keep previous path on malformed URL
            }
            const normalizedCurrent = window.location.href;
            if (finalUrl !== normalizedCurrent) {
                window.history.pushState({ akNav: true, scrollY: 0 }, '', finalUrl);
            }
        }

        setSwapping(true);
        try {
            await loadMissingModuleScripts(parsedDoc);
        } finally {
            setSwapping(false);
        }

        if (activeController !== controller) {
            return;
        }

        executeInlineBodyScripts();
        runPages();

        restoreScroll(finalUrl, historyMode, restoreScrollY);
        finishProgressBar();

        window.dispatchEvent(
            new CustomEvent('ak:navigated', {
                detail: { url: finalUrl, historyMode },
            }),
        );
    }

    async function syncHead(nextDoc) {
        if (nextDoc.title) {
            document.title = nextDoc.title;
        }

        const nextCsrf = nextDoc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (nextCsrf !== null && nextCsrf !== undefined) {
            let currentCsrf = document.querySelector('meta[name="csrf-token"]');
            if (!currentCsrf) {
                currentCsrf = document.createElement('meta');
                currentCsrf.setAttribute('name', 'csrf-token');
                document.head.appendChild(currentCsrf);
            }
            currentCsrf.setAttribute('content', nextCsrf);
        }

        const stylesheetPromises = [];
        nextDoc.querySelectorAll('link[rel="stylesheet"][href]').forEach((link) => {
            const href = normalizeUrl(link.href);
            if (!href || loadedStylesheets.has(href)) {
                return;
            }
            loadedStylesheets.add(href);

            const cloned = document.createElement('link');
            Array.from(link.attributes).forEach((attr) => cloned.setAttribute(attr.name, attr.value));
            stylesheetPromises.push(
                new Promise((resolve) => {
                    cloned.addEventListener('load', resolve, { once: true });
                    cloned.addEventListener('error', resolve, { once: true });
                }),
            );
            document.head.appendChild(cloned);
        });

        if (stylesheetPromises.length > 0) {
            await Promise.all(stylesheetPromises);
        }
    }

    async function loadMissingModuleScripts(nextDoc) {
        const scriptPromises = [];

        nextDoc.querySelectorAll('script[type="module"][src]').forEach((script) => {
            const src = normalizeUrl(script.src);
            if (!src || loadedModuleScripts.has(src)) {
                return;
            }
            loadedModuleScripts.add(src);

            const nextScript = document.createElement('script');
            nextScript.type = 'module';
            nextScript.src = src;

            scriptPromises.push(
                new Promise((resolve) => {
                    nextScript.addEventListener('load', resolve, { once: true });
                    nextScript.addEventListener('error', resolve, { once: true });
                }),
            );
            document.head.appendChild(nextScript);
        });

        if (scriptPromises.length > 0) {
            await Promise.all(scriptPromises);
        }
    }

    function syncBodyAttributes(nextBody) {
        const nextAttrs = new Map();
        for (const attr of Array.from(nextBody.attributes)) {
            nextAttrs.set(attr.name, attr.value);
        }

        for (const attr of Array.from(document.body.attributes)) {
            if (!nextAttrs.has(attr.name)) {
                document.body.removeAttribute(attr.name);
            }
        }

        for (const [name, value] of nextAttrs.entries()) {
            document.body.setAttribute(name, value);
        }
    }

    function executeInlineBodyScripts() {
        const scripts = Array.from(document.body.querySelectorAll('script'));

        for (const oldScript of scripts) {
            if (oldScript.src) {
                continue;
            }

            const scriptType = (oldScript.getAttribute('type') || '').trim().toLowerCase();
            if (scriptType && NON_EXECUTABLE_SCRIPT_TYPES.has(scriptType)) {
                continue;
            }

            const freshScript = document.createElement('script');
            for (const attr of Array.from(oldScript.attributes)) {
                freshScript.setAttribute(attr.name, attr.value);
            }
            freshScript.textContent = oldScript.textContent;
            oldScript.replaceWith(freshScript);
        }
    }

    function restoreScroll(finalUrl, historyMode, restoreScrollY) {
        const parsed = new URL(finalUrl, window.location.href);

        if (historyMode === 'pop') {
            window.scrollTo({ top: restoreScrollY, left: 0, behavior: 'auto' });
            return;
        }

        if (parsed.hash) {
            const targetId = decodeURIComponent(parsed.hash.slice(1));
            const targetElement = document.getElementById(targetId);
            if (targetElement) {
                targetElement.scrollIntoView({ behavior: 'auto' });
                return;
            }
        }

        window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
    }

    function stampHistoryState(scrollY) {
        try {
            const currentState = window.history.state && typeof window.history.state === 'object'
                ? window.history.state
                : {};
            window.history.replaceState(
                { ...currentState, akNav: true, scrollY },
                '',
                window.location.href,
            );
        } catch {
            // Ignore restricted history contexts
        }
    }

    function ensureProgressBar() {
        if (progressBar && progressBar.isConnected) {
            return progressBar;
        }

        const bar = document.createElement('div');
        bar.id = 'ak-nav-progress';
        bar.setAttribute('aria-hidden', 'true');
        bar.className =
            'pointer-events-none fixed inset-x-0 top-0 z-[9999] h-[3px] origin-left scale-x-0 bg-ak-brand opacity-0 transition-[transform,opacity] duration-200 ease-out motion-reduce:transition-none';
        document.documentElement.appendChild(bar);
        progressBar = bar;
        return bar;
    }

    function scheduleEditorialSkeleton() {
        const currentMain = document.querySelector('main');
        if (!currentMain) return;
        currentMain.dataset.akLeaving = '1';
        currentMain.setAttribute('aria-busy', 'true');

        skeletonTimer = window.setTimeout(() => {
            const activeMain = document.querySelector('main');
            if (!activeMain) return;
            activeMain.removeAttribute('data-ak-leaving');
            activeMain.innerHTML =
                '<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-7 lg:px-10" role="status" aria-live="polite" aria-label="Memuat halaman">' +
                '<div class="space-y-4 border-b border-ak-line pb-8">' +
                '<div class="ak-skeleton-block h-3.5 w-32"></div>' +
                '<div class="ak-skeleton-block h-9 w-2/3 max-w-md"></div>' +
                '<div class="ak-skeleton-block h-4 w-full max-w-xl"></div>' +
                '</div>' +
                '<div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">' +
                '<div class="ak-skeleton-block h-40"></div>' +
                '<div class="ak-skeleton-block h-40"></div>' +
                '<div class="ak-skeleton-block h-40 hidden lg:block"></div>' +
                '</div>' +
                '<div class="mt-6 space-y-3">' +
                '<div class="ak-skeleton-block h-20 w-full"></div>' +
                '<div class="ak-skeleton-block h-20 w-full"></div>' +
                '</div></div>';
        }, 160);
    }

    function flashQuickProgressBar() {
        clearProgressTimers();
        const bar = ensureProgressBar();
        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(0.45)';
        window.requestAnimationFrame(() => {
            bar.style.transform = 'scaleX(1)';
            window.setTimeout(() => {
                if (bar) {
                    bar.style.opacity = '0';
                    bar.style.transform = 'scaleX(0)';
                }
            }, 180);
        });
    }

    function startProgressBar() {
        clearProgressTimers();
        const bar = ensureProgressBar();

        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(0.24)';

        let progress = 0.24;
        progressTrickleTimer = window.setInterval(() => {
            progress = Math.min(0.88, progress + (0.9 - progress) * 0.18);
            bar.style.transform = `scaleX(${progress.toFixed(3)})`;
        }, 160);
    }

    function finishProgressBar() {
        clearProgressTimers();
        if (!progressBar) {
            return;
        }

        if (progressBar.style.opacity === '1') {
            progressBar.style.transform = 'scaleX(1)';
            window.setTimeout(() => {
                if (progressBar) {
                    progressBar.style.opacity = '0';
                    progressBar.style.transform = 'scaleX(0)';
                }
            }, 160);
        }
    }

    function clearProgressTimers() {
        if (progressShowTimer !== null) {
            window.clearTimeout(progressShowTimer);
            progressShowTimer = null;
        }
        if (progressTrickleTimer !== null) {
            window.clearInterval(progressTrickleTimer);
            progressTrickleTimer = null;
        }
        if (skeletonTimer !== null) {
            window.clearTimeout(skeletonTimer);
            skeletonTimer = null;
        }
    }

    function normalizeUrl(raw) {
        if (!raw) {
            return null;
        }
        try {
            return new URL(raw, window.location.href).href;
        } catch {
            return raw;
        }
    }
}

initAkNavigate();
