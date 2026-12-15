const initAkNavbars = () => {
    const cleanups = [];
    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;

    document.querySelectorAll('[data-ak-navbar]').forEach((header) => {
        if (header.dataset.akNavbarBound === '1') {
            return;
        }
        header.dataset.akNavbarBound = '1';

        const progressEl = header.querySelector('[data-ak-nav-progress]');
        const track = header.querySelector('[data-ak-nav-track]');
        const indicator = track?.querySelector('[data-ak-nav-indicator]');
        const links = track ? Array.from(track.querySelectorAll('a[href]')) : [];
        const useScrollSpy = header.dataset.akNavScrollspy === 'true';

        let rafId = null;
        let isHoveringTrack = false;

        const getActiveLink = () =>
            links.find((link) => link.getAttribute('aria-current') === 'page' || link.dataset.akNavActive === 'true') || null;

        const moveIndicator = (targetLink, instant = false) => {
            if (!track || !indicator) {
                return;
            }
            if (!targetLink || track.offsetParent === null) {
                indicator.style.opacity = '0';
                return;
            }

            const trackRect = track.getBoundingClientRect();
            const linkRect = targetLink.getBoundingClientRect();
            const left = linkRect.left - trackRect.left;
            const width = linkRect.width;

            if (width <= 0) {
                indicator.style.opacity = '0';
                return;
            }

            if (instant || reducedMotion) {
                indicator.style.transition = 'none';
            } else {
                indicator.style.transition = '';
            }

            indicator.style.width = `${width.toFixed(1)}px`;
            indicator.style.transform = `translate3d(${left.toFixed(1)}px, -50%, 0)`;
            indicator.style.opacity = '1';

            if (instant && !reducedMotion) {
                void indicator.offsetWidth;
                indicator.style.transition = '';
            }
        };

        const updateScrollState = () => {
            rafId = null;
            const y = window.scrollY || document.documentElement.scrollTop || 0;
            const scrolled = y > 24;
            header.dataset.scrolled = scrolled ? 'true' : 'false';

            if (progressEl) {
                const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
                const ratio = maxScroll > 0 ? Math.min(1, Math.max(0, y / maxScroll)) : 0;
                progressEl.style.transform = `scaleX(${ratio.toFixed(4)})`;
                progressEl.style.opacity = ratio > 0.005 ? '1' : '0';
            }
        };

        const scheduleScrollUpdate = () => {
            if (rafId === null) {
                rafId = window.requestAnimationFrame(updateScrollState);
            }
        };

        const handleResize = () => {
            updateScrollState();
            if (!isHoveringTrack) {
                moveIndicator(getActiveLink(), true);
            }
        };

        const linkListeners = [];
        if (track && indicator && links.length > 0) {
            links.forEach((link) => {
                const onEnter = () => {
                    isHoveringTrack = true;
                    moveIndicator(link, false);
                };
                link.addEventListener('pointerenter', onEnter);
                link.addEventListener('focus', onEnter);
                linkListeners.push([link, 'pointerenter', onEnter]);
                linkListeners.push([link, 'focus', onEnter]);
            });

            const onTrackLeave = () => {
                isHoveringTrack = false;
                moveIndicator(getActiveLink(), false);
            };
            const onTrackFocusOut = (event) => {
                if (!track.contains(event.relatedTarget)) {
                    isHoveringTrack = false;
                    moveIndicator(getActiveLink(), false);
                }
            };
            track.addEventListener('pointerleave', onTrackLeave);
            track.addEventListener('focusout', onTrackFocusOut);
            linkListeners.push([track, 'pointerleave', onTrackLeave]);
            linkListeners.push([track, 'focusout', onTrackFocusOut]);
        }

        let sectionObserver = null;
        if (useScrollSpy && links.length > 0 && 'IntersectionObserver' in window) {
            const pairs = links
                .map((link) => {
                    const hash = link.getAttribute('href') || '';
                    if (!hash.startsWith('#') || hash.length < 2) return null;
                    const section = document.querySelector(hash);
                    return section ? { link, section } : null;
                })
                .filter(Boolean);

            const setActivePair = (activeLink) => {
                links.forEach((link) => {
                    const isActive = link === activeLink;
                    link.dataset.akNavActive = isActive ? 'true' : 'false';
                });
                if (!isHoveringTrack) {
                    moveIndicator(activeLink, false);
                }
            };

            if (pairs.length > 0) {
                setActivePair(pairs[0].link);

                const visibleSections = new Map();
                sectionObserver = new IntersectionObserver(
                    (entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                visibleSections.set(entry.target, entry.intersectionRatio);
                            } else {
                                visibleSections.delete(entry.target);
                            }
                        });

                        if (visibleSections.size > 0) {
                            let best = null;
                            let bestRatio = -1;
                            pairs.forEach((pair) => {
                                const ratio = visibleSections.get(pair.section);
                                if (ratio !== undefined && ratio > bestRatio) {
                                    bestRatio = ratio;
                                    best = pair;
                                }
                            });
                            if (best) {
                                setActivePair(best.link);
                            }
                        }
                    },
                    { rootMargin: '-28% 0px -52% 0px', threshold: [0, 0.2, 0.5, 0.8] },
                );

                pairs.forEach((pair) => sectionObserver.observe(pair.section));
            }
        }

        window.addEventListener('scroll', scheduleScrollUpdate, { passive: true });
        window.addEventListener('resize', handleResize, { passive: true });

        updateScrollState();
        window.requestAnimationFrame(() => moveIndicator(getActiveLink(), true));

        cleanups.push(() => {
            delete header.dataset.akNavbarBound;
            if (rafId !== null) window.cancelAnimationFrame(rafId);
            window.removeEventListener('scroll', scheduleScrollUpdate);
            window.removeEventListener('resize', handleResize);
            linkListeners.forEach(([el, eventName, handler]) => el.removeEventListener(eventName, handler));
            sectionObserver?.disconnect();
        });
    });

    return () => {
        cleanups.forEach((fn) => fn());
    };
};

let activeCleanup = null;

const mountNavbars = () => {
    activeCleanup?.();
    activeCleanup = initAkNavbars();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountNavbars, { once: true });
} else {
    mountNavbars();
}

window.addEventListener('ak:navigated', mountNavbars);
