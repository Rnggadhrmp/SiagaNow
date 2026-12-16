(() => {
    const canvas = document.getElementById('siaganow-admin-dither-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d', { alpha: true });
    if (!ctx) return;

    const root = document.documentElement;
    const isLoginCanvas = canvas.dataset.surface === 'dark-canvas';
    const reducedMotionQuery = window.matchMedia
        ? window.matchMedia('(prefers-reduced-motion: reduce)')
        : null;
    const prefersReducedMotion = () => Boolean(reducedMotionQuery && reducedMotionQuery.matches);

    const CELL_SIZE = 16;
    const PIXEL_SIZE = 11;
    const OFFSET = Math.floor((CELL_SIZE - PIXEL_SIZE) / 2);
    const FRAME_INTERVAL = 1000 / 18; // ~18 FPS throttle for low-spec laptops
    const POINTER_RADIUS = 132;
    const POINTER_RADIUS_SQ = POINTER_RADIUS * POINTER_RADIUS;

    // 4x4 Bayer ordered-dither threshold matrix normalized 0..1
    const BAYER4 = [
        0 / 16, 8 / 16, 2 / 16, 10 / 16,
        12 / 16, 4 / 16, 14 / 16, 6 / 16,
        3 / 16, 11 / 16, 1 / 16, 9 / 16,
        15 / 16, 7 / 16, 13 / 16, 5 / 16,
    ];

    let cols = 0;
    let rows = 0;
    let dpr = 1;
    let cells = null; // Float32Array: [base, target, current, boost, mask, tone]
    const STRIDE = 6;

    const pointer = { x: -9999, y: -9999, active: false };
    let rafId = 0;
    let lastTick = 0;
    let running = false;

    const isDarkSurface = () => isLoginCanvas || root.getAttribute('data-theme') === 'dark';

    const getPalette = () => {
        if (isDarkSurface()) {
            return {
                minAlpha: 0.12,
                maxAlpha: 0.20,
                pointerBoost: 0.18,
                primaryRgb: '52, 211, 153',   // Emerald 400
                secondaryRgb: '45, 212, 191', // Teal 400
            };
        }
        return {
            minAlpha: 0.08,
            maxAlpha: 0.14,
            pointerBoost: 0.14,
            primaryRgb: '5, 150, 105',    // Emerald 600
            secondaryRgb: '13, 148, 136', // Teal 600
        };
    };

    const seedHash = (c, r) => {
        let h = (c * 374761393 + r * 668265263) ^ 0x5bf03635;
        h = Math.imul(h ^ (h >>> 13), 1274126177);
        return ((h ^ (h >>> 16)) >>> 0) / 4294967295;
    };

    const rebuildGrid = () => {
        const w = window.innerWidth;
        const h = window.innerHeight;
        dpr = Math.min(window.devicePixelRatio || 1, 1.5);
        canvas.width = Math.max(1, Math.floor(w * dpr));
        canvas.height = Math.max(1, Math.floor(h * dpr));
        canvas.style.width = `${w}px`;
        canvas.style.height = `${h}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        cols = Math.ceil(w / CELL_SIZE);
        rows = Math.ceil(h / CELL_SIZE);
        const total = cols * rows;
        cells = new Float32Array(total * STRIDE);

        const cx = cols * 0.5;
        const cy = rows * 0.5;
        const maxDist = Math.hypot(cx, cy) || 1;

        for (let r = 0; r < rows; r += 1) {
            for (let c = 0; c < cols; c += 1) {
                const idx = (r * cols + c) * STRIDE;
                const bayer = BAYER4[((r & 3) << 2) | (c & 3)];
                const rnd = seedHash(c, r);

                // Gentle vignette density: slightly crisper near margins/open canvas, softer behind center tables
                const dist = Math.hypot(c - cx, r - cy) / maxDist;
                const density = 0.24 + dist * 0.44;
                const active = (rnd * 0.65 + bayer * 0.35) < density ? 1 : 0;

                // Discrete 3-step intensity level (0.25, 0.6, 1.0)
                const step = rnd < 0.45 ? 0.25 : rnd < 0.82 ? 0.6 : 1.0;
                const level = active ? step : 0;

                cells[idx] = level;               // base
                cells[idx + 1] = level;           // target
                cells[idx + 2] = level;           // current
                cells[idx + 3] = 0;               // pointer boost
                cells[idx + 4] = active;          // mask (1 = ambient active)
                cells[idx + 5] = rnd > 0.62 ? 1 : 0; // tone (0=emerald, 1=teal)
            }
        }
    };

    const stepSimulation = () => {
        if (!cells) return;
        const total = cols * rows;

        // Calm ambient digital switching (~1.5% of cells per tick)
        const switchCount = Math.max(4, Math.floor(total * 0.015));
        for (let i = 0; i < switchCount; i += 1) {
            const cellIdx = Math.floor(Math.random() * total);
            const idx = cellIdx * STRIDE;
            if (cells[idx + 4] === 0) continue;
            const roll = Math.random();
            cells[idx + 1] = roll < 0.28 ? 0 : roll < 0.62 ? 0.35 : roll < 0.88 ? 0.7 : 1.0;
        }

        const pActive = pointer.active;
        const px = pointer.x;
        const py = pointer.y;

        for (let r = 0; r < rows; r += 1) {
            const cy = r * CELL_SIZE + CELL_SIZE * 0.5;
            const dy = cy - py;
            const dySq = dy * dy;

            for (let c = 0; c < cols; c += 1) {
                const idx = (r * cols + c) * STRIDE;

                // Smoothly approach target level
                cells[idx + 2] += (cells[idx + 1] - cells[idx + 2]) * 0.16;

                // Decay pointer boost gently
                let boost = cells[idx + 3] * 0.86;
                if (boost < 0.005) boost = 0;

                if (pActive && dySq < POINTER_RADIUS_SQ) {
                    const cx = c * CELL_SIZE + CELL_SIZE * 0.5;
                    const dx = cx - px;
                    const distSq = dx * dx + dySq;
                    if (distSq < POINTER_RADIUS_SQ) {
                        const falloff = 1 - Math.sqrt(distSq) / POINTER_RADIUS;
                        const bayer = BAYER4[((r & 3) << 2) | (c & 3)];
                        const dithered = falloff * falloff * (0.65 + (1 - bayer) * 0.35);
                        if (dithered > boost) boost = dithered;
                    }
                }
                cells[idx + 3] = boost;
            }
        }
    };

    const drawFrame = () => {
        if (!cells) return;
        const palette = getPalette();
        const alphaRange = palette.maxAlpha - palette.minAlpha;

        ctx.clearRect(0, 0, canvas.width / dpr, canvas.height / dpr);

        for (let r = 0; r < rows; r += 1) {
            const y = r * CELL_SIZE + OFFSET;
            for (let c = 0; c < cols; c += 1) {
                const idx = (r * cols + c) * STRIDE;
                const current = cells[idx + 2];
                const boost = cells[idx + 3];
                if (current < 0.03 && boost < 0.03) continue;

                const ambientAlpha = current > 0.03
                    ? palette.minAlpha + current * alphaRange
                    : 0;
                const alpha = Math.min(0.42, ambientAlpha + boost * palette.pointerBoost);
                if (alpha < 0.01) continue;

                const rgb = cells[idx + 5] === 1 ? palette.secondaryRgb : palette.primaryRgb;
                ctx.fillStyle = `rgba(${rgb}, ${alpha.toFixed(3)})`;
                ctx.fillRect(c * CELL_SIZE + OFFSET, y, PIXEL_SIZE, PIXEL_SIZE);
            }
        }
    };

    const loop = (now) => {
        if (!running) return;
        rafId = window.requestAnimationFrame(loop);
        if (document.hidden) return;
        if (now - lastTick < FRAME_INTERVAL) return;
        lastTick = now;
        stepSimulation();
        drawFrame();
    };

    const start = () => {
        if (prefersReducedMotion()) {
            stop();
            drawFrame();
            return;
        }
        if (running) return;
        running = true;
        lastTick = 0;
        rafId = window.requestAnimationFrame(loop);
    };

    const stop = () => {
        running = false;
        if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = 0;
        }
    };

    window.addEventListener('pointermove', (event) => {
        pointer.x = event.clientX;
        pointer.y = event.clientY;
        pointer.active = true;
    }, { passive: true });

    window.addEventListener('pointerleave', () => {
        pointer.active = false;
    }, { passive: true });

    window.addEventListener('blur', () => {
        pointer.active = false;
    }, { passive: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });

    let resizeTimer = 0;
    window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            rebuildGrid();
            drawFrame();
        }, 120);
    }, { passive: true });

    if (reducedMotionQuery && typeof reducedMotionQuery.addEventListener === 'function') {
        reducedMotionQuery.addEventListener('change', () => {
            if (prefersReducedMotion()) {
                stop();
                drawFrame();
            } else if (!document.hidden) {
                start();
            }
        });
    }

    const themeObserver = new MutationObserver(() => {
        drawFrame();
    });
    themeObserver.observe(root, { attributes: true, attributeFilter: ['data-theme'] });

    rebuildGrid();
    drawFrame();
    if (!document.hidden) {
        start();
    }
})();
