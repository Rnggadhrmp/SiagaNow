const assert = require('node:assert/strict');
const { test } = require('node:test');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { runInNewContext } = require('node:vm');

const source = readFileSync(join(__dirname, '../../resources/js/app.js'), 'utf8');

function setup() {
    const media = { matches: false };
    const document = new EventTarget();
    document.readyState = 'loading';
    const window = { matchMedia: () => media, L: { Browser: { any3d: true } } };
    const tokens = { '--sn-data': '.6s', '--sn-camera': '.44s', '--sn-fast': '150ms', '--sn-ease': 'ease' };
    const reads = {};
    const getComputedStyle = () => ({ getPropertyValue: name => {
        reads[name] = (reads[name] || 0) + 1;
        return tokens[name];
    } });
    runInNewContext(source, { document, window, getComputedStyle, AbortController });
    return { motion: window.snMotion, document, media, reads };
}

test('statistics and ring share one CSS duration read across entrances', () => {
    const { motion, reads } = setup();
    for (let i = 0; i < 5; i++) assert.equal(motion.duration('data'), 600);
    assert.equal(reads['--sn-data'], 1);
});

test('resident motion accepts seconds from production CSS and milliseconds from source CSS', () => {
    const { motion, document, media } = setup();
    assert.equal(motion.duration('data'), 600);
    assert.equal(motion.duration('camera'), 440);
    assert.equal(motion.duration('fast'), 150);
    const element = { animate: (_, options) => options.duration };
    assert.equal(motion.play(element, [], 'data'), 600);
    media.matches = true;
    assert.equal(motion.play(element, [], 'data'), undefined);
    media.matches = false;
    document.hidden = true;
    assert.equal(motion.play(element, [], 'data'), undefined);
});

test('camera drops obsolete completion callbacks and honors manual gestures and reduced motion', () => {
    const { motion, media } = setup();
    const el = new EventTarget();
    const callbacks = new Map();
    const map = {
        getContainer: () => el,
        getCenter: () => ({ equals: () => false }),
        once: (name, fn) => callbacks.set(name, fn),
        off: (name, fn) => { if (callbacks.get(name) === fn) callbacks.delete(name); },
        stop() { callbacks.get('moveend')?.(); return this; },
        closePopup() { return this; },
        flyTo(point, zoom, options) { assert.equal(options.duration, .44); },
        setView(point, zoom, options) { assert.equal(options.animate, false); },
    };
    const camera = motion.camera(map);
    camera.focus([0, 1], 12, () => assert.fail('superseded selection'));
    camera.focus([0, 2], 12, () => assert.fail('interrupted by user'));
    el.dispatchEvent(new Event('pointerdown'));
    assert.equal(callbacks.has('moveend'), false);
    media.matches = true;
    let complete = false;
    camera.focus([0, 3], 13, () => { complete = true; });
    assert.ok(complete);
    callbacks.get('unload')();
});

test('scenario selection supports preview, pin, Escape and reduced-motion touch', () => {
    const stage = new EventTarget();
    const button = new EventTarget();
    let expanded = false;
    button.closest = () => stage;
    stage.contains = el => el === button;
    button.matches = () => false;
    button.setAttribute = (name, value) => {
        if (name === 'aria-expanded') expanded = value === 'true';
    };
    const document = Object.assign(new EventTarget(), {
        readyState: 'complete',
        documentElement: {
            getAttribute: () => 'light',
            setAttribute() {},
            classList: { toggle() {} },
        },
        querySelector: selector => selector === '[data-coverage]' ? button : null,
        querySelectorAll: () => [],
    });
    const window = Object.assign(new EventTarget(), { __snThemeBound: true,
        matchMedia: () => ({ matches: true }) });
    runInNewContext(source, {
        document, window, navigator: { hardwareConcurrency: 8 },
        getComputedStyle: () => ({ getPropertyValue: () => '' }),
    });
    button.dispatchEvent(Object.assign(new Event('pointerenter'), {pointerType: 'mouse'}));
    assert.equal(expanded, true);
    stage.dispatchEvent(new Event('pointerleave'));
    assert.equal(expanded, false);
    button.dispatchEvent(new Event('click'));
    stage.dispatchEvent(new Event('pointerleave'));
    assert.equal(expanded, true);
    document.dispatchEvent(Object.assign(new Event('keydown'), {key: 'Escape'}));
    assert.equal(expanded, false);
    button.dispatchEvent(new Event('click'));
    assert.equal(expanded, true);
    button.dispatchEvent(new Event('click'));
    assert.equal(expanded, false);
});
