const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(path.join(__dirname, '../../resources/views/risk-check.blade.php'), 'utf8');
const block = (start, end) => {
    const begin = view.indexOf(start);
    const finish = view.indexOf(end, begin);
    assert.ok(begin >= 0 && finish > begin, 'Production script markers must exist');
    return view.slice(begin, finish);
};
const geocoder = block('// Pencarian alamat menggunakan Nominatim', '// Simpan lokasi dan status pemeriksaan');
const manual = block('// Memilih lokasi rumah dengan mengeklik peta.', '// Menggunakan lokasi perangkat');

const named = (lat = 1.25, lon = 100.75, label = 'Wilayah sintetis') => ({ lat, lon, display_name: label });
const previous = { lat: -10, lon: 110, assessment: 'pilihan sebelumnya' };

async function submit(payload, { failure, query = 'Wilayah sintetis' } = {}) {
    let handler;
    let manualHandler;
    const calls = [];
    const addressStatus = { textContent: '' };
    Object.defineProperty(addressStatus, 'innerHTML', { set() { assert.fail('Provider labels must remain text'); } });
    const button = { disabled: false };
    let location = previous;
    let fetchCount = 0;
    let disabledDuringFetch = false;
    let prevented = false;
    const fields = {
        'address-form': { addEventListener(name, callback) { assert.equal(name, 'submit'); handler = callback; } },
        address: { value: query },
        'address-submit': button,
    };

    vm.runInNewContext(geocoder + manual, {
        document: { getElementById: id => fields[id] },
        map: { on(name, callback) { assert.equal(name, 'click'); manualHandler = callback; } },
        selectionVersion: 0,
        addressStatus,
        fetch: async (url, options) => {
            fetchCount++;
            disabledDuringFetch = button.disabled;
            assert.equal(url, 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q='
                + encodeURIComponent(query.trim() + ', Sumatera Barat, Indonesia'));
            assert.equal(options.headers.Accept, 'application/json');
            if (failure === 'network') throw new Error('Synthetic network failure');
            return { ok: failure !== 'http', json: async () => {
                if (failure === 'json') throw new SyntaxError('Synthetic malformed JSON');
                return payload;
            } };
        },
        setHomeLocation(lat, lon, label) {
            calls.push({ lat, lon, label });
            location = { lat, lon, assessment: 'downstream scheduled' };
        },
    });

    await handler({ preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(button.disabled, false);
    assert.equal(fetchCount, query.trim() ? 1 : 0);
    assert.equal(disabledDuringFetch, !!query.trim());
    return { calls, status: addressStatus.textContent, location: () => location, manualHandler };
}

for (const [label, lat, lon, expectedLat, expectedLon] of [
    ['numeric', 1.25, 100.75, 1.25, 100.75],
    ['decimal strings', ' +.25 ', '-100.75', .25, -100.75],
    ['numeric zero', 0, 0, 0, 0],
    ['decimal zero', '0', '0.0', 0, 0],
    ['exact negative limits', '-90', -180, -90, -180],
    ['exact positive limits', 90, '+180.0', 90, 180],
]) {
    test('accepts ' + label, async () => {
        const result = await submit([named(lat, lon)]);
        assert.deepEqual(result.calls.map(({ lat, lon }) => [lat, lon]), [[expectedLat, expectedLon]]);
        assert.match(result.status, /Lokasi ditemukan/);
    });
}

function assertUnchanged(result, description) {
    assert.equal(result.location(), previous, 'previous location and assessment must survive');
    assert.deepEqual(result.calls, [], 'downstream location update must not run');
    assert.match(result.status, description);
    assert.match(result.status, /peta/);
}

test('rejects the AUD-10 pair of null and blank without treating it as zero', async () => {
    assertUnchanged(await submit([named(null, '')]), /data pencarian alamat tidak valid/i);
});
for (const [label, value] of [
    ['null', null], ['missing', undefined], ['empty', ''], ['blank', '   '],
    ['true', true], ['false', false], ['array', [0]], ['object', { value: 0 }],
    ['NaN', NaN], ['Infinity', Infinity], ['negative Infinity', -Infinity],
    ['malformed', '00x'], ['hex', '0x0'], ['exponent', '1e1'], ['commas', '1,25'],
]) {
    test('rejects ' + label + ' in either field', async () => {
        const invalidLat = { ...named(), lat: value };
        const invalidLon = { ...named(), lon: value };
        if (value === undefined) {
            delete invalidLat.lat;
            delete invalidLon.lon;
        }
        assertUnchanged(await submit([invalidLat]), /data pencarian alamat tidak valid/i);
        assertUnchanged(await submit([invalidLon]), /data pencarian alamat tidak valid/i);
    });
}
for (const [lat, lon] of [[90.01, 0], [-90.01, 0], [0, '180.01'], [0, '-180.01']]) {
    test('rejects coordinates outside the bounds ' + lat + ',' + lon, async () => {
        assertUnchanged(await submit([named(lat, lon)]), /data pencarian alamat tidak valid/i);
    });
}
test('distinguishes a valid empty array from non-array envelopes', async () => {
    assertUnchanged(await submit([]), /alamat tidak ditemukan/i);
    for (const response of [{ items: [] }, { length: 0 }, { 0: named(), length: 1 }, '[]', null]) {
        assertUnchanged(await submit(response), /data pencarian alamat tidak valid/i);
    }
});
test('rejects invalid objects and names', async () => {
    for (const row of [null, [], false, 'result', {}, { lat: 1, lon: 100 },
        named(1, 100, null), named(1, 100, []), named(1, 100, 5), named(1, 100, '  ')]) {
        assertUnchanged(await submit([row]), /data pencarian alamat tidak valid/i);
    }
});
test('renders a valid label as literal text and trims surrounding whitespace', async () => {
    const result = await submit([named(1, 100, '  <b>Wilayah sintetis</b>  ')]);
    assert.match(result.status, /<b>Wilayah sintetis<\/b>$/);
    assert.match(result.calls[0].label, /<b>Wilayah sintetis<\/b>/);
});
test('distinguishes unavailable provider and invalid JSON', async () => {
    for (const failure of ['http', 'network']) {
        assertUnchanged(await submit(null, { failure }), /pencarian alamat gagal/i);
    }
    assertUnchanged(await submit(null, { failure: 'json' }), /data pencarian alamat tidak valid/i);
});
test('preserves manual map selection after an invalid address result', async () => {
    const result = await submit({ items: [] });
    assertUnchanged(result, /data pencarian alamat tidak valid/i);
    result.manualHandler({ latlng: { lat: 0, lng: 180 } });
    assert.deepEqual(result.calls.map(({ lat, lon }) => [lat, lon]), [[0, 180]]);
});
test('a late address response cannot replace a newer area selection', async () => {
    let submitAddress, finish;
    const form = { addEventListener(_, fn) { submitAddress = fn; } };
    const fields = { 'address-form': form, address: { value: 'Jalan' }, 'address-submit': {} };
    const context = {
        selectionVersion: 0,
        addressStatus: { textContent: '' },
        document: { getElementById: id => fields[id] },
        fetch: () => new Promise(resolve => { finish = resolve; }),
        setHomeLocation() { assert.fail('Stale coordinates were applied'); },
    };
    vm.runInNewContext(geocoder, context);
    const pending = submitAddress({ preventDefault() {} });
    context.selectionVersion++;
    context.addressStatus.textContent = 'Kuranji';
    finish({ ok: true, json: async () => [named()] });
    await pending;
    assert.equal(context.addressStatus.textContent, 'Kuranji');
});

test('blank query does not fetch or disable submit', async () => {
    const result = await submit(null, { query: '  ' });
    assert.deepEqual(result.calls, []);
    assert.equal(result.location(), previous);
});
