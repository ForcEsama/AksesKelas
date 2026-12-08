/**
 * Shared client-side page lifecycle registry for AksesKelas navigation.
 * Ensures page modules and inline scripts initialize once per visit and clean up
 * global listeners, observers, or media before DOM swaps.
 */
const registry = (window.__akLifecycle ??= {
    pages: new Map(),
    cleanups: new Set(),
    isSwapping: false,
});

export function onCleanup(callback) {
    if (typeof callback === 'function') {
        registry.cleanups.add(callback);
    }
}

export function runCleanups() {
    const callbacks = Array.from(registry.cleanups);
    registry.cleanups.clear();

    for (const callback of callbacks) {
        try {
            callback();
        } catch (error) {
            console.error('[ak-navigate] Cleanup callback failed:', error);
        }
    }
}

export function registerPage(key, init) {
    if (!key || typeof init !== 'function') {
        return;
    }

    registry.pages.set(key, init);

    if (!registry.isSwapping) {
        runSinglePage(init);
    }
}

export function setSwapping(active) {
    registry.isSwapping = Boolean(active);
}

export function runPages() {
    for (const init of registry.pages.values()) {
        runSinglePage(init);
    }
}

function runSinglePage(init) {
    try {
        const cleanup = init();
        if (typeof cleanup === 'function') {
            onCleanup(cleanup);
        }
    } catch (error) {
        console.error('[ak-navigate] Page initializer failed:', error);
    }
}

window.akOnCleanup = onCleanup;
