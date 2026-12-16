const { readFileSync } = require('node:fs');
const { runInNewContext } = require('node:vm');
const assert = require('node:assert/strict');
const test = require('node:test');

function element() {
    return {
        children: [], style: {}, checked: true, disabled: true,
        appendChild(child) { this.children.push(child); },
        addEventListener(event, handler) { this[event] = handler; },
        removeEventListener(event) { delete this[event]; },
        replaceChildren() { this.children = []; },
    };
}

function fixture() {
    const window = {};
    runInNewContext(readFileSync('public/js/hazard-overlay.js', 'utf8'), {
        window, document: { createElement: element }, URL, Error, TypeError,
    });
    const shelter = {};
    const active = new Set([shelter]);
    const map = {
        removeLayer(layer) { active.delete(layer); },
        once(event, listener) { this[event] = listener; },
    };
    const leaflet = {
        layerGroup() {
            return {
                paths: [],
                addLayer(path) { this.paths.push(path); },
                addTo() { active.add(this); },
            };
        },
        geoJSON(feature) {
            if (feature.geometry.coordinates === null) throw new Error('Invalid path');
            return { feature, bindPopup(handler) { this.popup = handler; } };
        },
    };
    const controls = { toggle: element(), legend: element(), status: element() };
    return { mount: window.SiagaNowHazardOverlay.mount, leaflet, map, controls, active, shelter };
}

const ring = [[100, -1], [101, -1], [101, 0], [100, -1]];
const hole = [[100.2, -0.9], [100.4, -0.9], [100.4, -0.8], [100.2, -0.9]];
const polygon = { geometry: { type: 'Polygon', coordinates: [ring, hole] }, properties: {
    name: '</script><img src=x onerror=alert(1)> 日本語', severity: 'high', hazardType: 'Banjir',
    source: 'Data Simulasi — Padang', sourceUrl: 'javascript:alert(1)', verifiedAt: '2026-12-10T00:00:00Z',
} };
const multi = { geometry: { type: 'MultiPolygon', coordinates: [[ring], [ring]] }, properties: {
    ...polygon.properties, sourceUrl: 'https://example.test/rujukan',
} };

test('forwards exact GeoJSON; skips invalid paths; toggles only the hazard group; mounts once', () => {
    const { mount, leaflet, map, controls, active, shelter } = fixture();
    const invalid = { ...polygon, geometry: { type: 'Polygon', coordinates: null } };
    const features = [polygon, invalid, multi];
    const group = mount(leaflet, map, features, controls);
    assert.equal(group.paths[0].feature, polygon);
    assert.equal(group.paths[1].feature, multi);
    assert.match(controls.status.textContent, /tidak lengkap/);
    assert.equal(controls.legend.children.length, 5);
    assert.equal(controls.toggle.disabled, false);
    assert.equal(mount(leaflet, map, features, controls), group);
    assert.equal(active.size, 2);
    controls.toggle.checked = false;
    controls.toggle.change();
    assert.deepEqual([...active], [shelter]);
    assert.equal(controls.legend.hidden, true);
    controls.toggle.checked = true;
    controls.toggle.change();
    assert.equal(active.size, 2);
    map.unload();
    assert.equal(controls.toggle.change, undefined);
});

test('keeps Unicode, provenance and markup in text nodes; accepts only safe absolute source links', () => {
    const { mount, leaflet, map, controls } = fixture();
    const malformed = { ...multi, properties: { ...multi.properties, sourceUrl: 'https://[' } };
    const group = mount(leaflet, map, [polygon, multi, malformed], controls);
    const unsafe = group.paths[0].popup();
    assert.equal(unsafe.children[0].textContent, polygon.properties.name);
    assert.equal(unsafe.children[3].textContent, 'Sumber tercatat: Data Simulasi — Padang');
    assert.equal(unsafe.children.some((child) => child.href), false);
    const safe = group.paths[1].popup().children.at(-1);
    assert.equal(safe.href, 'https://example.test/rujukan');
    assert.equal(safe.rel, 'noopener noreferrer');
    assert.equal(group.paths[2].popup().children.some((child) => child.href), false);
});


