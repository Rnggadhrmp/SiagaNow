(() => {
    const THEME_KEY = 'siaganow-theme';
    // Only the public guide is available offline. Never cache a signed-in page.
    if (typeof navigator !== 'undefined' && 'serviceWorker' in navigator &&
        window.isSecureContext && !window.location.pathname.startsWith('/admin')) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/siaganow-guides.js').catch(() => {});
        }, { once: true });
    }
    const root = document.documentElement;
    const reducedMotionQuery = window.matchMedia
        ? window.matchMedia('(prefers-reduced-motion: reduce)')
        : null;
    const isReducedMotion = () => Boolean(reducedMotionQuery && reducedMotionQuery.matches);

    /* ----------------------------------------------------------------------
       1. Dual Theme System (Light & Dark Mode)
       ---------------------------------------------------------------------- */
    const getStoredTheme = () => {
        try {
            const stored = localStorage.getItem(THEME_KEY);
            return stored === 'dark' || stored === 'light' ? stored : null;
        } catch {
            return null;
        }
    };

    const resolveInitialTheme = () => {
        const attr = root.getAttribute('data-theme');
        if (attr === 'dark' || attr === 'light') return attr;
        const stored = getStoredTheme();
        if (stored) return stored;
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light';
    };

    const syncThemeButtons = (theme) => {
        const isDark = theme === 'dark';
        document.querySelectorAll('[data-sn-theme-toggle]').forEach((btn) => {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute(
                'aria-label',
                isDark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'
            );
            btn.setAttribute(
                'title',
                isDark ? 'Mode terang' : 'Mode gelap'
            );
        });
    };

    const applyTheme = (theme, persist = false) => {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        if (root.getAttribute('data-theme') !== normalized) {
            root.setAttribute('data-theme', normalized);
        }
        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, normalized);
            } catch {
                // Ignore storage quota/privacy failures.
            }
        }
        syncThemeButtons(normalized);
    };

    let themeTimer;
    let themeTransition;
    function switchTheme(theme) {
        const apply = () => applyTheme(theme, true);
        if (isReducedMotion()) return apply();
        if (document.startViewTransition) {
            themeTransition?.skipTransition();
            // Take the old snapshot before invalidating theme styles.
            const current = document.startViewTransition(() => {
                root.classList.add('sn-theme-changing');
                apply();
            });
            themeTransition = current;
            current.finished.finally(() => {
                if (current === themeTransition) root.classList.remove('sn-theme-changing');
            });
        } else {
            root.classList.add('sn-theme-fallback');
            apply();
            clearTimeout(themeTimer);
            themeTimer = setTimeout(() => root.classList.remove('sn-theme-fallback'), 280);
        }
    }

    const initThemeToggle = () => {
        if (window.__snThemeBound) {
            syncThemeButtons(resolveInitialTheme());
            return;
        }
        window.__snThemeBound = true;
        applyTheme(resolveInitialTheme(), false);

        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-sn-theme-toggle]');
            if (!btn) return;
            const current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            switchTheme(current === 'dark' ? 'light' : 'dark');
        });

        if (window.matchMedia) {
            const schemeMedia = window.matchMedia('(prefers-color-scheme: dark)');
            const onSchemeChange = (e) => {
                if (!getStoredTheme()) {
                    applyTheme(e.matches ? 'dark' : 'light', false);
                }
            };
            if (typeof schemeMedia.addEventListener === 'function') {
                schemeMedia.addEventListener('change', onSchemeChange);
            }
        }
    };

    /* ----------------------------------------------------------------------
       2. Sticky Navbar Scroll State (Zero CSS-var parallax / Zero reflow)
       ---------------------------------------------------------------------- */
    const initScrollEngine = () => {
        const header = document.querySelector('header.sn-site-header');
        if (!header) return;
        let lastScrolled = null;

        const update = () => {
            const scrolled = (window.scrollY || window.pageYOffset || 0) > 12;
            if (scrolled !== lastScrolled) {
                lastScrolled = scrolled;
                header.classList.toggle('is-scrolled', scrolled);
            }
        };

        update();
        window.addEventListener('scroll', update, { passive: true });
    };

    const tokens = getComputedStyle(root);
    // The production CSS minifier can serialize 600ms as .6s.
    // Motion tokens are constant across themes. Read once before the
    // entrance observers start writing classes and updating counters.
    const durations = new Map();
    const duration = name => {
        if (!durations.has(name)) {
            const time = tokens.getPropertyValue('--sn-' + name).trim();
            const ms = parseFloat(time) * (time.endsWith('ms') ? 1 : 1000);
            if (!Number.isFinite(ms)) return ms;
            durations.set(name, ms);
        }
        return durations.get(name);
    };
    const easing = tokens.getPropertyValue('--sn-ease').trim();
    duration('data');
    const play = (el, frames, speed = 'standard') => {
        if (!el?.animate || isReducedMotion() || document.hidden) return;
        return el.animate(frames, { duration: duration(speed), easing });
    };
    // One owner per Leaflet map. A new selection or a manual gesture
    // invalidates the previous moveend callback before stopping the camera.
    function camera(map, onGesture) {
        let finished;
        const cancel = () => {
            if (!finished) return;
            map.off('moveend', finished);
            finished = null;
            map.stop();
        };
        const gesture = event => {
            if (event.type === 'keydown' && !['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','+','-','='].includes(event.key)) return;
            cancel();
            onGesture?.();
        };
        const el = map.getContainer();
        const controller = new AbortController();
        const options = { passive: true, capture: true, signal: controller.signal };
        for (const event of ['pointerdown', 'wheel', 'keydown']) el.addEventListener(event, gesture, options);
        document.addEventListener('visibilitychange', () => { if (document.hidden) cancel(); }, options);
        map.once('unload', () => {
            controller.abort();
            if (finished) map.off('moveend', finished);
        });
        const focus = (point, zoom, ready) => {
            cancel();
            map.stop().closePopup();
            if (isReducedMotion() || document.hidden || !window.L.Browser.any3d ||
                (map.getCenter().equals(point) && map.getZoom() === zoom)) {
                map.setView(point, zoom, { animate: false });
                ready?.();
                return;
            }
            finished = () => {
                finished = null;
                ready?.();
            };
            map.once('moveend', finished);
            map.flyTo(point, zoom, { animate: true, duration: duration('camera') / 1000 });
        };
        return { focus, cancel };
    }
    window.snMotion = { play, reduced: isReducedMotion, duration, camera };

    // Move a small accent between links on the same row. Keep native page loads,
    // target attributes, focus and the server-selected active pill intact.
    function initNavigation() {
        const nav = document.querySelector('.sn-site-navigation');
        const current = nav?.querySelector(':scope > .is-active');
        if (!current || !document.referrer || isReducedMotion()) return;
        const previous = new URL(document.referrer);
        if (previous.origin !== location.origin) return;
        const from = [...nav.querySelectorAll('a')].find(a => a.pathname === previous.pathname);
        const anchor = from?.closest('.sn-site-other') || from;
        if (!anchor || anchor === current) return;
        const start = anchor.getBoundingClientRect();
        const end = current.getBoundingClientRect();
        if (Math.abs(start.top - end.top) > 6) return;
        const line = document.createElement('span');
        line.className = 'sn-nav-trail';
        line.setAttribute('aria-hidden', 'true');
        line.style.left = (end.left + end.width / 2 - 13) + 'px';
        line.style.top = (end.bottom + 2) + 'px';
        document.body.append(line);
        const dx = start.left + start.width / 2 - end.left - end.width / 2;
        const move = play(line, [
            { transform: 'translateX(' + dx + 'px)', opacity: .25 },
            { opacity: 1, offset: .75 },
            { transform: 'translateX(0)', opacity: 0 },
        ], 'navigation');
        if (move) move.finished.then(() => line.remove(), () => line.remove());
        else line.remove();
    }

    function initCoverage() {
        const button = document.querySelector('[data-coverage]');
        if (!button) return;
        const stage = button.closest('.dash-map-stage');
        let pinned = false;
        const show = visible => button.setAttribute('aria-expanded', String(visible));
        const close = () => {
            pinned = false;
            show(false);
        };
        button.addEventListener('pointerenter', e => {
            if (e.pointerType === 'mouse') show(true);
        });
        stage.addEventListener('pointerleave', () => {
            if (!pinned && !button.matches(':focus-visible')) show(false);
        });
        button.addEventListener('focus', () => {
            if (button.matches(':focus-visible')) show(true);
        });
        button.addEventListener('click', () => {
            pinned = !pinned;
            show(pinned);
        });
        button.addEventListener('blur', close);
        document.addEventListener('pointerdown', e => {
            if (!stage.contains(e.target)) close();
        }, { passive: true });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') close();
        });
    }

    // Opt in only decorative groups. No opacity gate or scroll listener.
    const initRevealAndMetrics = () => {
        const deferred = new Set();
        const syncVisibility = () => {
            root.classList.toggle('sn-paused', document.hidden);
            if (document.hidden) {
                finishCounts();
            } else {
                for (const el of deferred) once.observe(el);
                deferred.clear();
            }
        };
        document.addEventListener('visibilitychange', syncVisibility);
        syncVisibility();
        if (!('IntersectionObserver' in window)) return;
        const continuous = new IntersectionObserver(entries => {
            for (const { target, isIntersecting } of entries) {
                target.classList.toggle('sn-offscreen', !isIntersecting);
            }
        });
        document.querySelectorAll('.dash-weather, .dash-bottom-provinces, .sn-radar-beacon, .sn-sonar-dot, #shelter-status, #shelter-search button, #submit-report, #save-assessment, #address-submit, form[method="POST"] button[type=submit]')
            .forEach(el => continuous.observe(el));

        const once = new IntersectionObserver(entries => {
            for (const { target, isIntersecting } of entries) {
                if (!isIntersecting) continue;
                once.unobserve(target);
                if (isReducedMotion()) continue;
                if (document.hidden) {
                    deferred.add(target);
                    continue;
                }
                if (target.matches('[data-countup]')) {
                    // Start observing exits only after the first visible frame.
                    continuous.observe(target);
                    animateCountUp(target, continuous);
                } else if (target.matches('.dash-map-stage')) {
                    play(target.querySelector('img'), [
                        { opacity: .45, transform: 'translateY(4px) scale(.97)' },
                        { opacity: 1, transform: 'none' },
                    ], 'data');
                } else if (target.matches('[data-scenario-ring]')) {
                    play(target, [
                        { strokeDashoffset: target.getAttribute('stroke-dasharray') },
                        { strokeDashoffset: target.getAttribute('stroke-dashoffset') },
                    ], 'data');
                } else {
                    const delay = Math.min(75, Number(target.dataset.revealDelay) || 0);
                    target.style.setProperty('--reveal-delay', delay + 'ms');
                    target.classList.add('sn-enter');
                    target.addEventListener('animationend', e => {
                        if (e.animationName === 'sn-enter') target.classList.remove('sn-enter');
                    }, { once: true });
                }
            }
        });
        document.querySelectorAll([
            '.edu-card[data-reveal]', '.edu-hero-bento', '.news-filter-bar', '.stats-kpi-card',
            '.dash-weather', '.dash-news-card', '.dash-bottom-provinces', '.dash-unified-stats',
            '.report-side-card', '.auth-welcome-panel', '.sn-profile-card', '.news-article-media', '.sn-report-status-card', '[data-countup]', '[data-scenario-ring]', '.dash-map-stage',
        ].join(',')).forEach(el => once.observe(el));
    };

    const numbers = new Intl.NumberFormat('id-ID');
    // One frame callback for all visible counts. The original text stays
    // in the accessibility tree and reserves the final width throughout.
    const counts = new Map();
    let countFrame = 0;
    function finishCount(el, state) {
        state.observer.unobserve(el);
        state.display.remove();
        el.classList.remove('sn-counting', 'sn-offscreen');
        counts.delete(el);
    }
    function finishCounts() {
        if (countFrame) cancelAnimationFrame(countFrame);
        countFrame = 0;
        counts.forEach((state, el) => finishCount(el, state));
    }
    function updateCounts(now) {
        countFrame = 0;
        if (isReducedMotion() || document.hidden) return finishCounts();
        for (const [el, state] of counts) {
            const t = Math.max(0, (now - state.start) / state.ms);
            if (t >= 1 || !el.isConnected || el.closest('.sn-offscreen')) {
                finishCount(el, state);
                continue;
            }
            const value = Math.round(state.value * (1 - (1 - t) ** 3));
            if (value !== state.last) {
                state.display.textContent = numbers.format(value);
                state.last = value;
            }
        }
        if (counts.size) countFrame = requestAnimationFrame(updateCounts);
    }
    function animateCountUp(el, observer) {
        if (counts.has(el)) return;
        const value = Number(el.dataset.countupTarget);
        const ms = duration('data');
        if (!Number.isSafeInteger(value) || value <= 0 || !(ms > 0)) return observer.unobserve(el);
        const display = document.createElement('span');
        display.setAttribute('aria-hidden', 'true');
        display.textContent = '0';
        el.classList.add('sn-counting');
        el.append(display);
        counts.set(el, { value, ms, display, observer, start: performance.now(), last: 0 });
        if (!countFrame) countFrame = requestAnimationFrame(updateCounts);
    }

    /* ----------------------------------------------------------------------
       6. Kesiapsiagaan Dropdown Viewport-Edge Safety Clamp (Left-Aligned)
       ---------------------------------------------------------------------- */
    const initDropdownViewportSafety = () => {
        const panel = document.querySelector('.sn-site-header .sn-site-other [data-sn-other-panel]');
        if (!panel) return;
        let queued = false;
        const schedule = () => {
            if (queued) return;
            queued = true;
            requestAnimationFrame(() => {
                queued = false;
                if (panel.hidden) return;
                const previous = parseInt(panel.style.getPropertyValue('--sn-panel-shift-x'), 10) || 0;
                const next = window.innerWidth <= 1240 ? 0 :
                    Math.min(0, Math.floor(window.innerWidth - 16 - panel.getBoundingClientRect().right + previous));
                if (next !== previous) panel.style.setProperty('--sn-panel-shift-x', next + 'px');
            });
        };
        document.addEventListener('click', event => {
            if (event.target.closest('[data-sn-other-trigger]')) schedule();
        });
        window.addEventListener('resize', schedule, { passive: true });
    };

    function initFeedback() {
        // Standard POST navigations keep their method, CSRF, redirects and history.
        // Report, risk and search each own their asynchronous submission state.
        // Keep server-rendered content in place while the browser fetches
        // the next document. Don't intercept links or run a synthetic timer.
        const idle = () => root.classList.remove('sn-navigating');
        window.navigation?.addEventListener('navigate', event => {
            if (event.hashChange || event.downloadRequest != null || event.destination.sameDocument ||
                new URL(event.destination.url).origin !== location.origin) return;
            root.classList.add('sn-navigating');
            event.signal.addEventListener('abort', idle, { once: true });
        });
        window.navigation?.addEventListener('navigateerror', idle);
        window.addEventListener('pageshow', idle);
        const pending = new Set();
        document.addEventListener('submit', event => {
            const form = event.target;
            if (event.defaultPrevented || form.method !== 'post' || form.id === 'report-form') return;
            if (pending.has(form)) {
                event.preventDefault();
                return;
            }
            pending.add(form);
            form.setAttribute('aria-busy', 'true');
            queueMicrotask(() => { if (event.defaultPrevented) unlock(form); });
        });
        function unlock(form) {
            form.removeAttribute('aria-busy');
            pending.delete(form);
        }
        window.addEventListener('pageshow', () => pending.forEach(unlock));
        document.addEventListener('invalid', event => {
            event.target.classList.add('sn-invalid');
            event.target.addEventListener('input', () => event.target.classList.remove('sn-invalid'), { once: true });
        }, true);
        document.querySelectorAll('[data-password-toggle]').forEach(button => {
            button.addEventListener('click', () => play(button, [{scale: .9}, {scale: 1}], 'fast'));
        });

        // Only the destination rendered after the native POST can confirm a read.
        const read = document.querySelector('.sn-notice-page--detail .sn-notice-read-pill.is-read');
        if (read && performance.getEntriesByType('navigation')[0]?.redirectCount) {
            play(read, [{scale: .94, opacity: .75}, {scale: 1, opacity: 1}]);
        }
        const list = document.querySelector('.sn-notice-list');
        if (list) {
            const presented = new WeakSet(list.children);
            const updates = new MutationObserver(records => {
                for (const change of records) {
                    for (const item of change.addedNodes) {
                        if (!item.querySelector?.('.sn-notice-badge--normal') || presented.has(item)) continue;
                        presented.add(item);
                        play(item, [{opacity: .8, translate: '0 6px'}, {opacity: 1, translate: 'none'}]);
                    }
                    const sibling = change.nextSibling;
                    const next = sibling?.nodeType === Node.ELEMENT_NODE ? sibling : sibling?.nextElementSibling;
                    if (change.removedNodes.length && next?.querySelector?.('.sn-notice-badge--normal')) {
                        play(next, [{ translate: '0 8px' }, { translate: 'none' }]);
                    }
                }
            });
            updates.observe(list, {childList: true});
            window.addEventListener('pagehide', () => updates.disconnect());
            window.addEventListener('pageshow', () => updates.observe(list, {childList: true}));
        }
    }

    const boot = () => {
        initThemeToggle();
        initScrollEngine();
        initNavigation();
        initFeedback();
        // Stable per page. Only the decoration density changes.
        if (navigator.deviceMemory <= 4 || navigator.hardwareConcurrency <= 4) {
            root.classList.add('sn-compact-motion');
        }
        initCoverage();
        initRevealAndMetrics();
        initDropdownViewportSafety();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
