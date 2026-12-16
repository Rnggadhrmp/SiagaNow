(() => {
    const THEME_KEY = 'siaganow-theme';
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
        root.setAttribute('data-theme', normalized);
        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, normalized);
            } catch {
                // Ignore storage quota/privacy failures.
            }
        }
        syncThemeButtons(normalized);
    };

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
            applyTheme(current === 'dark' ? 'light' : 'dark', true);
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

    /* ----------------------------------------------------------------------
       3. Lightweight Hover (Pure CSS — zero JS mousemove/layout thrashing)
       ---------------------------------------------------------------------- */
    const initSpotlight = () => {
        // Intentionally handled via pure CSS :hover border/elevation transitions
        // to eliminate forced synchronous layout on low-spec devices.
    };

    /* ----------------------------------------------------------------------
       4. Smooth Metric Count-Up (500ms ease-out cubic, tabular-nums)
       ---------------------------------------------------------------------- */
    const formatCountValue = (value, format) => {
        const rounded = Math.round(value);
        if (format === 'id') {
            return rounded.toLocaleString('id-ID');
        }
        if (format === 'comma') {
            return rounded.toLocaleString('en-US');
        }
        return String(rounded);
    };

    const animateCountUp = (el) => {
        if (el.dataset.countupDone === 'true') return;
        el.dataset.countupDone = 'true';

        const target = Number(el.dataset.countupTarget);
        const format = el.dataset.countupFormat || 'plain';
        if (!Number.isFinite(target)) return;

        if (isReducedMotion() || target === 0) {
            el.textContent = formatCountValue(target, format);
            return;
        }

        const duration = 500;
        const start = performance.now();
        const step = (now) => {
            const elapsed = now - start;
            const progress = Math.min(1, elapsed / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = formatCountValue(target * eased, format);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                el.textContent = formatCountValue(target, format);
            }
        };
        window.requestAnimationFrame(step);
    };

    /* ----------------------------------------------------------------------
       5. Scroll-Reveal Stagger + Triggered Count-Up via IntersectionObserver
       ---------------------------------------------------------------------- */
    const initRevealAndMetrics = () => {
        const revealNodes = Array.from(document.querySelectorAll('[data-reveal]'));
        const countNodes = Array.from(document.querySelectorAll('[data-countup]'));

        if (isReducedMotion() || typeof IntersectionObserver === 'undefined') {
            revealNodes.forEach((el) => el.classList.add('is-revealed'));
            countNodes.forEach((el) => animateCountUp(el));
            return;
        }

        root.classList.add('sn-reveal-ready');

        const revealElement = (el, delayMs) => {
            if (el.classList.contains('is-revealed')) return;
            el.style.setProperty('--reveal-delay', `${delayMs}ms`);
            el.classList.add('is-revealed');
            el.querySelectorAll('[data-countup]').forEach((metric) => animateCountUp(metric));
        };

        const revealObserver = new IntersectionObserver(
            (entries, observer) => {
                let batchIndex = 0;
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    const customDelay = Number(el.dataset.revealDelay);
                    const delayMs = Number.isFinite(customDelay)
                        ? customDelay
                        : Math.min(batchIndex * 45, 270);
                    batchIndex += 1;
                    revealElement(el, delayMs);
                    observer.unobserve(el);
                });
            },
            { threshold: 0.04, rootMargin: '0px 0px -16px 0px' }
        );

        revealNodes.forEach((el) => revealObserver.observe(el));

        // Ensure fast/programmatic scroll jumps or mobile containers never leave cards hidden.
        const revealAboveFold = () => {
            const remaining = revealNodes.filter((el) => !el.classList.contains('is-revealed'));
            if (remaining.length === 0) {
                window.removeEventListener('scroll', revealAboveFold);
                document.removeEventListener('scroll', revealAboveFold, true);
                return;
            }
            remaining.forEach((el) => {
                if (el.getBoundingClientRect().top <= window.innerHeight + 60) {
                    revealElement(el, 0);
                    revealObserver.unobserve(el);
                }
            });
        };
        window.addEventListener('scroll', revealAboveFold, { passive: true });
        document.addEventListener('scroll', revealAboveFold, { passive: true, capture: true });
        window.setTimeout(() => {
            revealNodes.forEach((el) => {
                if (!el.classList.contains('is-revealed')) {
                    revealElement(el, 0);
                    revealObserver.unobserve(el);
                }
            });
        }, 1200);

        // Ensure standalone count-up nodes outside [data-reveal] also trigger cleanly.
        const countObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    animateCountUp(entry.target);
                    observer.unobserve(entry.target);
                });
            },
            { threshold: 0.1 }
        );

        countNodes.forEach((el) => {
            if (!el.closest('[data-reveal]')) {
                countObserver.observe(el);
            }
        });
    };

    /* ----------------------------------------------------------------------
       6. Kesiapsiagaan Dropdown Viewport-Edge Safety Clamp (Left-Aligned)
       ---------------------------------------------------------------------- */
    const initDropdownViewportSafety = () => {
        const clampPanel = () => {
            const panel = document.querySelector('.sn-site-header .sn-site-other [data-sn-other-panel]');
            if (!panel || panel.hidden) return;
            panel.style.removeProperty('--sn-panel-shift-x');
            if (window.innerWidth <= 1240) return;
            const rect = panel.getBoundingClientRect();
            const margin = 16;
            if (rect.right > window.innerWidth - margin) {
                const shift = Math.ceil(rect.right - (window.innerWidth - margin));
                panel.style.setProperty('--sn-panel-shift-x', `-${shift}px`);
            }
        };

        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-sn-other-trigger]')) return;
            window.requestAnimationFrame(clampPanel);
        });
        window.addEventListener('resize', clampPanel, { passive: true });
    };

    const boot = () => {
        initThemeToggle();
        initScrollEngine();
        initSpotlight();
        initRevealAndMetrics();
        initDropdownViewportSafety();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
