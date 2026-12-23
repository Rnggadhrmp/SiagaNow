const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const code = fs.readFileSync(process.env.WEBCAM_FIXTURE_SOURCE || 'public/js/flood-webcam.js', 'utf8');

function harness(cameraError, secure = true, hooks = {}) {
    const nodes = new Map(), windowEvents = {}, trackEvents = {}, requests = [], drawCalls = [], overlayCalls = [];
    const frameContext = {drawImage(...args) { drawCalls.push(args); }, clearRect() {}, fillText() {}, beginPath() {}, moveTo() {}, lineTo() {}, stroke() {}, fillRect() {}, strokeRect() {}};
    const overlayContext = {clearRect(...args) { overlayCalls.push(['clearRect', ...args]); }, fillText(...args) { overlayCalls.push(['fillText', ...args]); },
        beginPath() {}, moveTo() {}, lineTo() {}, stroke() {}, fillRect() {}, strokeRect(...args) { overlayCalls.push(['strokeRect', ...args]); }};
    const node = id => {
        if (!nodes.has(id)) nodes.set(id, {textContent: '', value: '', disabled: false, dataset: {}, events: {}, children: [],
            addEventListener(name, fn) { this.events[name] = fn; },
            replaceChildren(...items) { this.children = items; }, append(item) { this.children.push(item); }, add(item) { this.children.push(item); },
            play: async () => {}, getContext: () => id === 'detection-overlay' ? overlayContext : frameContext,
            toBlob: fn => hooks.encode ? hooks.encode(fn) : fn({type: 'image/jpeg'})});
        return nodes.get(id);
    };
    node('webcam-monitor').dataset = {service: 'http://python', feed: '/data', session: '/session', stop: '/stop', csrf: 'csrf-test'};
    Object.assign(node('webcam-video'), {videoWidth: 1280, videoHeight: 720});
    Object.assign(node('detection-overlay'), {width: 640, height: 480});
    const track = {stopped: false, stop() { this.stopped = true; }, addEventListener(name, fn) { trackEvents[name] = fn; }};
    const stream = {getTracks: () => [track], getVideoTracks: () => [track]};
    const feed = {status: 'unknown', latest_observation: null, observations: [], alerts: [], health: {laravel:'connected', database:'connected', fcm:'not_configured'}};
    const timers = new Map();
    let timerId = 0;
    const context = {
        document: {addEventListener: (name, fn) => { windowEvents[name] = fn; }, getElementById: node, createElement: id => node(`created-${id}`)},
        window: {isSecureContext: secure, addEventListener: (name, fn) => { windowEvents[name] = fn; }},
        navigator: {mediaDevices: {enumerateDevices: async () => [{kind:'videoinput', label:'Test camera', deviceId:'test'}],
            getUserMedia: async () => { if (cameraError) throw Object.assign(new Error('camera'), {name: cameraError}); return stream; }, addEventListener() {}}},
        fetch: async (url, options) => { requests.push({url, options}); const response = {ok: true, json: async () =>
            url.endsWith('/session') ? {session_id:'session-1', token:'short-lived-test-token'} :
            url.endsWith('/health') ? {status:'MODEL_NOT_CONFIGURED'} :
            url.endsWith('/infer') ? {status:'MEASURED', latency_ms:5, detections: [
                {class_name:'water_surface', confidence:.9, bbox:[100,195,500,205]},
                {class_name:'staff_gauge', confidence:.85, bbox:[310,100,330,300]},
            ]} : feed}; return hooks.fetch ? hooks.fetch(url, options, response) : response; },
        setTimeout: fn => { timers.set(++timerId, fn); return timerId; },
        clearTimeout: id => timers.delete(id), setInterval: fn => { windowEvents[fn.name] = fn; return 1; }, clearInterval() {},
        AbortController, AbortSignal, Date, performance, Option: function (text, value) {this.text = text; this.value = value;},
    };
    vm.runInNewContext(code, context);
    return {document: context.document, node, track, trackEvents, requests, windowEvents, drawCalls, overlayCalls, timers};
}

const settle = () => new Promise(resolve => setImmediate(resolve));

test('start streams JPEG to Python and stop releases camera and revokes session', async () => {
    const h = harness();
    await h.node('start-monitor').events.click(); await settle();
    assert.equal(h.node('camera-state').textContent, 'Connected');
    assert.match(h.node('inference-state').textContent, /Running/);
    const inference = h.requests.find(r => r.url.endsWith('/infer'));
    assert.equal(inference.options.headers['Content-Type'], 'image/jpeg');
    assert.equal(inference.options.headers.Authorization, 'Bearer short-lived-test-token');
    await h.node('stop-monitor').events.click();
    assert.equal(h.track.stopped, true);
    assert.equal(h.node('alert-status').textContent, 'UNKNOWN');
    assert.ok(h.requests.some(r => r.url === '/stop'));
});

test('16:9 camera is center-cropped to the same 4:3 coordinates sent to inference', async () => {
    const h = harness();
    await h.node('start-monitor').events.click(); await settle();
    const args = h.drawCalls[0];
    assert.equal(args.length, 9);
    assert.deepEqual(args.slice(1), [160, 0, 960, 720, 0, 0, 640, 480]);
});

test('YOLO boxes, confidence, and waterline render on the preview and clear on stop', async () => {
    const h = harness();
    await h.node('start-monitor').events.click(); await settle();
    assert.equal(h.overlayCalls.filter(call => call[0] === 'strokeRect').length, 2);
    assert.ok(h.overlayCalls.some(call => call[0] === 'fillText' && /water_surface 90\.0%/.test(call[1])));
    const clearsBeforeStop = h.overlayCalls.filter(call => call[0] === 'clearRect').length;
    await h.node('stop-monitor').events.click();
    assert.ok(h.overlayCalls.filter(call => call[0] === 'clearRect').length > clearsBeforeStop);
});

for (const [error, message] of [['NotAllowedError', 'Izin kamera ditolak'], ['NotFoundError', 'Kamera tidak ditemukan'], ['NotReadableError', 'sedang digunakan']]) {
    test(`camera ${error} shows an actionable error and remains disconnected`, async () => {
        const h = harness(error); await h.node('start-monitor').events.click();
        assert.match(h.node('camera-message').textContent, new RegExp(message));
        assert.equal(h.node('camera-state').textContent, 'Disconnected');
        assert.equal(h.requests.some(r => r.url.endsWith('/infer')), false);
    });
}

test('insecure contexts cannot start a camera', async () => {
    const h = harness(null, false); await h.node('start-monitor').events.click();
    assert.match(h.node('camera-message').textContent, /HTTPS atau localhost/);
});

test('camera disconnect and leaving the page stop tracks', async () => {
    for (const event of ['ended', 'pagehide']) {
        const h = harness(); await h.node('start-monitor').events.click(); await settle();
        await (event === 'ended' ? h.trackEvents.ended() : h.windowEvents.pagehide());
        assert.equal(h.track.stopped, true);
        assert.equal(h.node('camera-state').textContent, 'Disconnected');
    }
});

test('stop during deferred encoding prevents an obsolete inference upload after restart', async () => {
    const encoders = [];
    let grantCount = 0;
    const h = harness(null, true, {
        encode: done => encoders.push(done),
        fetch(url, options, fallback) {
            if (url === '/session') {
                const grant = ++grantCount;
                return {ok: true, json: async () => ({session_id: `session-${grant}`, token: `token-${grant}`})};
            }
            return fallback;
        },
    });
    await h.node('start-monitor').events.click();
    await h.node('stop-monitor').events.click();
    await h.node('stop-monitor').events.click();
    await h.node('start-monitor').events.click();
    encoders[0]({type: 'image/jpeg'});
    await settle();
    assert.equal(h.requests.filter(request => request.url.endsWith('/infer')).length, 0);
    encoders[1]({type: 'image/jpeg'});
    await settle();
    assert.deepEqual(h.requests.filter(request => request.url.endsWith('/infer'))
        .map(request => request.options.headers.Authorization), ['Bearer token-2']);
    assert.equal(h.requests.filter(request => request.url === '/stop').length, 1);
});

test('queued callbacks and late inference replies cannot update a stopped screen', async () => {
    let release;
    const h = harness(null, true, {fetch(url, options, fallback) {
        if (url.endsWith('/infer')) return new Promise(resolve => { release = () => resolve(fallback); });
        return fallback;
    }});
    await h.node('start-monitor').events.click();
    const request = h.requests.find(entry => entry.url.endsWith('/infer'));
    await h.node('stop-monitor').events.click();
    assert.equal(request.options.signal.aborted, true);
    release();
    await settle();
    assert.equal(h.overlayCalls.filter(entry => entry[0] === 'strokeRect').length, 0);
    assert.equal(h.node('inference-state').textContent, 'Stopped');
    assert.equal(h.timers.size, 0);

    const queued = harness();
    await queued.node('start-monitor').events.click();
    await settle();
    const [callback] = queued.timers.values();
    await queued.node('stop-monitor').events.click();
    await callback(); // Models a timer callback already queued before clearTimeout.
    assert.equal(queued.requests.filter(entry => entry.url.endsWith('/infer')).length, 1);
});

test('a stopped pending grant is revoked before a replacement grant starts', async () => {
    let resolveFirstGrant;
    let grants = 0;
    const h = harness(null, true, {fetch(url, options, fallback) {
        if (url !== '/session') return fallback;
        const id = ++grants;
        const response = {ok: true, json: async () => ({session_id: `session-${id}`, token: `token-${id}`})};
        return id === 1 ? new Promise(resolve => { resolveFirstGrant = () => resolve(response); }) : response;
    }});
    const first = h.node('start-monitor').events.click();
    await settle();
    await h.node('stop-monitor').events.click();
    const replacement = h.node('start-monitor').events.click();
    await settle();
    assert.equal(grants, 1);
    resolveFirstGrant();
    await Promise.all([first, replacement]);
    await settle();
    assert.deepEqual(h.requests.filter(entry => ['/session', '/stop'].includes(entry.url)).map(entry => entry.url),
        ['/session', '/stop', '/session']);
    assert.equal(JSON.parse(h.requests.find(entry => entry.url === '/stop').options.body).session_id, 'session-1');
    assert.equal(h.requests.find(entry => entry.url.endsWith('/infer')).options.headers.Authorization, 'Bearer token-2');
});

test('transport failure stops only the current generation and revokes its grant', async () => {
    const h = harness(null, true, {fetch(url, options, fallback) {
        if (url.endsWith('/infer')) throw new Error('transport unavailable');
        return fallback;
    }});
    await h.node('start-monitor').events.click();
    await settle();
    assert.equal(h.node('inference-state').textContent, 'Error');
    assert.equal(h.node('alert-status').textContent, 'UNKNOWN');
    assert.equal(h.timers.size, 0);
    assert.equal(h.requests.filter(request => request.url === '/stop').length, 1);
});

test('hiding stops the stream and polling, returning never restarts capture', async () => {
    const h = harness();
    await h.node('start-monitor').events.click();
    await settle();
    h.document.hidden = true;
    h.windowEvents.visibilitychange();
    await settle();
    assert.equal(h.track.stopped, true);
    assert.equal(h.requests.filter(r => r.url === '/stop').length, 1);
    const count = h.requests.length;
    await h.windowEvents.poll();
    await h.windowEvents.health();
    await h.node('start-monitor').events.click();
    assert.equal(h.requests.length, count);
    h.document.hidden = false;
    h.windowEvents.visibilitychange();
    await settle();
    assert.equal(h.requests.length, count + 2);
    assert.equal(h.node('webcam-video').srcObject, null);
});

test('a failed refresh clears stale confidence, value and badge styling', async () => {
    let offline = false;
    const h = harness(null, true, {fetch: async (url, options, response) => {
        if (url !== '/data') return response;
        if (offline) throw Error('offline');
        const feed = await response.json();
        return {ok: true, json: async () => ({...feed, status:'normal',
            latest_observation:{confidence:0.9, water_level_cm:12}})};
    }});
    await settle();
    assert.match(h.node('observation-info').textContent, /90.0%/);
    offline = true;
    await h.windowEvents.poll();
    assert.equal(h.node('water-level').textContent, '—');
    assert.equal(h.node('alert-status').textContent, 'UNKNOWN');
    assert.equal(h.node('alert-status').className, 'status');
    assert.doesNotMatch(h.node('observation-info').textContent, /90.0%/);
});
