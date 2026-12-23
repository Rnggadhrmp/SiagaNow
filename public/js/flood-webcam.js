(() => {
    'use strict';
    const root = document.getElementById('webcam-monitor');
    if (!root) return;
    const el = id => document.getElementById(id);
    const text = (id, value) => { el(id).textContent = value; };
    const label = value => ({normal: 'NORMAL', warning: 'WASPADA', danger: 'SIAGA', unknown: 'UNKNOWN'}[value] || 'UNKNOWN');
    const video = el('webcam-video'), overlay = el('detection-overlay'), select = el('camera-device');
    const canvas = document.createElement('canvas');
    canvas.width = 640; canvas.height = 480;
    const overlayContext = overlay.getContext('2d');
    let stream, session, token, running = false, timer, frameAbort, generation = 0;
    let grantTime = 0, lastProcessed = 0, pollBusy = false;
    let grantQueue = Promise.resolve();
    const isCurrent = currentGeneration => currentGeneration === generation;
    const request = async (url, options = {}) => {
        const response = await fetch(url, {...options, signal: options.signal || AbortSignal.timeout(15000)});
        if (!response.ok) throw new Error(`HTTP ${response.status}: ${await response.text()}`);
        return response.json();
    };
    const serverPost = (url, body, keepalive = false) => request(url, {method: 'POST', keepalive,
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf}, body: JSON.stringify(body)});
    function clearOverlay() {
        overlayContext.clearRect(0, 0, overlay.width, overlay.height);
    }
    function drawCroppedFrame() {
        const sourceWidth = video.videoWidth || 640, sourceHeight = video.videoHeight || 480;
        const targetRatio = canvas.width / canvas.height;
        let sx = 0, sy = 0, sw = sourceWidth, sh = sourceHeight;
        if (sourceWidth / sourceHeight > targetRatio) {
            sw = sourceHeight * targetRatio;
            sx = (sourceWidth - sw) / 2;
        } else if (sourceWidth / sourceHeight < targetRatio) {
            sh = sourceWidth / targetRatio;
            sy = (sourceHeight - sh) / 2;
        }
        canvas.getContext('2d').drawImage(video, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
    }
    function drawOverlay(result) {
        clearOverlay();
        const detections = Array.isArray(result.detections) ? result.detections : [];
        overlayContext.font = 'bold 14px sans-serif';
        overlayContext.lineWidth = 3;
        detections.forEach(detection => {
            const box = detection?.bbox;
            if (!Array.isArray(box) || box.length !== 4 || !box.every(Number.isFinite)) return;
            const [x1, y1, x2, y2] = box;
            const color = detection.class_name === 'staff_gauge' ? '#ffd166' : '#56e0c1';
            overlayContext.strokeStyle = color;
            overlayContext.fillStyle = color;
            overlayContext.strokeRect(x1, y1, Math.max(0, x2 - x1), Math.max(0, y2 - y1));
            const confidence = Number.isFinite(detection.confidence) ? ` ${(detection.confidence * 100).toFixed(1)}%` : '';
            overlayContext.fillText(`${detection.class_name || 'object'}${confidence}`, x1 + 4, Math.max(16, y1 - 6));
        });
        const water = detections.find(d => d.class_name === 'water_surface' && Array.isArray(d.bbox));
        if (water) {
            const y = (water.bbox[1] + water.bbox[3]) / 2;
            overlayContext.strokeStyle = '#e9fff8';
            overlayContext.lineWidth = 2;
            overlayContext.beginPath(); overlayContext.moveTo(0, y); overlayContext.lineTo(overlay.width, y); overlayContext.stroke();
        }
    }
    async function devices(currentGeneration = generation) {
        if (!navigator.mediaDevices?.enumerateDevices) return;
        const current = select.value;
        const available = (await navigator.mediaDevices.enumerateDevices()).filter(d => d.kind === 'videoinput');
        if (!isCurrent(currentGeneration)) return;
        select.replaceChildren(new Option('Kamera default', ''));
        available.forEach((d, i) => select.add(new Option(d.label || `Kamera ${i + 1}`, d.deviceId)));
        select.value = current;
    }
    function clearReading() {
        text('water-level', '—');
        text('alert-status', 'UNKNOWN');
        el('alert-status').className = 'status';
        text('observation-info', 'Menunggu observasi valid.');
    }
    async function stop(message = 'Monitoring dihentikan.', failed = false) {
        const stoppedGeneration = ++generation;
        running = false;
        clearTimeout(timer); frameAbort?.abort(); frameAbort = null;
        stream?.getTracks().forEach(track => track.stop()); stream = null; video.srcObject = null;
        clearOverlay();
        const oldSession = session; session = token = null;
        lastProcessed = 0;
        text('camera-state', 'Disconnected'); text('inference-state', failed ? 'Error' : 'Stopped'); text('camera-message', message);
        clearReading();
        el('start-monitor').disabled = false; el('stop-monitor').disabled = true; select.disabled = false;
        if (oldSession) {
            try { await serverPost(root.dataset.stop, {session_id: oldSession}, true); }
            catch {
                if (isCurrent(stoppedGeneration)) {
                    text('camera-message', `${message} Server belum menerima stop; status otomatis kedaluwarsa.`);
                }
            }
        }
    }
    function grant(currentGeneration) {
        // An interrupted start must finish revoking its grant before a replacement can start.
        const pending = grantQueue.then(async () => {
            if (!isCurrent(currentGeneration)) return;
            const renewing = session !== null && session !== undefined;
            const response = await serverPost(root.dataset.session, {session_id: session});
            if (!isCurrent(currentGeneration)) {
                if (!renewing) await serverPost(root.dataset.stop, {session_id: response.session_id}, true);
                return;
            }
            session = response.session_id; token = response.token; grantTime = Date.now();
        });
        grantQueue = pending.catch(() => {});
        return pending;
    }
    async function frame(currentGeneration) {
        if (!running || !isCurrent(currentGeneration)) return;
        const started = performance.now();
        try {
            if (Date.now() - grantTime > 60000) await grant(currentGeneration);
            if (!running || !isCurrent(currentGeneration)) return;
            const frameToken = token;
            drawCroppedFrame();
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.75));
            if (!running || !isCurrent(currentGeneration)) return;
            if (!blob) throw new Error('Frame kamera kosong');
            const controller = new AbortController();
            frameAbort = controller;
            const timeout = setTimeout(() => controller.abort(), 15000);
            let result;
            try { result = await request(`${root.dataset.service}/infer`, {method: 'POST',
                headers: {'Content-Type': 'image/jpeg', Authorization: `Bearer ${frameToken}`}, body: blob, signal: controller.signal}); }
            finally {
                clearTimeout(timeout);
                if (frameAbort === controller) frameAbort = null;
            }
            if (!running || !isCurrent(currentGeneration)) return;
            drawOverlay(result);
            text('inference-state', result.status === 'MEASURED' ? 'Running' : `Running · ${result.status}`);
            text('last-frame', new Date().toLocaleTimeString()); text('latency', `${result.latency_ms} ms`);
            text('frame-rate', lastProcessed ? `${(1000 / (performance.now() - lastProcessed)).toFixed(2)} FPS` : '1 FPS target');
            lastProcessed = performance.now();
            await poll(currentGeneration);
        } catch (error) {
            if (!isCurrent(currentGeneration)) return;
            await stop(`Pemrosesan gagal: ${error.message}`, true);
        }
        if (running && isCurrent(currentGeneration)) {
            timer = setTimeout(() => frame(currentGeneration), Math.max(100, 1000 - (performance.now() - started)));
        }
    }
    el('start-monitor').addEventListener('click', async () => {
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            text('camera-message', 'Akses kamera memerlukan HTTPS atau localhost dan browser yang mendukung.'); return;
        }
        if (document.hidden || el('start-monitor').disabled) return;
        el('start-monitor').disabled = true;
        el('stop-monitor').disabled = false; select.disabled = true;
        const currentGeneration = ++generation;
        try {
            const acquired = await navigator.mediaDevices.getUserMedia({audio: false, video: {width: {ideal: 640}, height: {ideal: 480}, ...(select.value ? {deviceId: {exact: select.value}} : {})}});
            if (!isCurrent(currentGeneration)) { acquired.getTracks().forEach(t => t.stop()); return; }
            stream = acquired; video.srcObject = acquired;
            const track = acquired.getVideoTracks()[0];
            track.addEventListener('ended', () => { if (isCurrent(currentGeneration)) return stop('Kamera terputus.'); });
            track.addEventListener('mute', () => { if (isCurrent(currentGeneration)) return stop('Kamera tidak menghasilkan frame.'); });
            await video.play();
            if (!isCurrent(currentGeneration)) return;
            await devices(currentGeneration);
            if (!isCurrent(currentGeneration)) return;
            await grant(currentGeneration);
            if (!isCurrent(currentGeneration)) return;
            running = true;
            text('camera-state', 'Connected'); text('inference-state', 'Running'); text('camera-message', 'Monitoring SIMULASI aktif. Jangan pindahkan kamera atau penggaris.');
            frame(currentGeneration);
        } catch (error) {
            if (!isCurrent(currentGeneration)) return;
            const messages = {NotAllowedError: 'Izin kamera ditolak.', NotFoundError: 'Kamera tidak ditemukan.', NotReadableError: 'Kamera sedang digunakan atau tidak dapat dibaca.', OverconstrainedError: 'Perangkat kamera tidak tersedia.'};
            await stop(messages[error.name] || `Tidak dapat memulai: ${error.message}`);
        }
    });
    el('stop-monitor').addEventListener('click', () => stop());
    window.addEventListener('pagehide', () => stop('Halaman ditinggalkan.'));
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop('Monitoring dihentikan karena halaman tidak terlihat.');
        } else {
            poll();
            health();
        }
    });
    navigator.mediaDevices?.addEventListener('devicechange', () => devices().catch(() => {}));
    function rows(target, values) {
        el(target).replaceChildren(...values.map(cells => {
            const row = document.createElement('tr');
            cells.forEach(value => { const cell = document.createElement('td'); cell.textContent = value ?? '—'; row.append(cell); });
            return row;
        }));
    }
    function chart(observations) {
        const c = el('water-chart'), ctx = c.getContext('2d');
        ctx.clearRect(0, 0, c.width, c.height);
        const points = [...observations].reverse(), levels = points.map(p => p.observed_water_level_cm).filter(v => v !== null);
        ctx.fillStyle = '#53665c'; ctx.font = '14px sans-serif';
        if (!levels.length) { ctx.fillText('Belum ada pengukuran air valid.', 25, 100); return; }
        const max = Math.max(1, ...levels); ctx.fillText(`${max.toFixed(1)} cm`, 0, 20); ctx.fillText('0 cm', 0, 195);
        ctx.strokeStyle = '#075b49'; ctx.lineWidth = 3; ctx.beginPath(); let connected = false;
        points.forEach((point, i) => {
            if (point.observed_water_level_cm == null) { connected = false; return; }
            const x = 65 + i * 920 / Math.max(1, points.length - 1), y = 190 - point.observed_water_level_cm / max * 165;
            if (connected) ctx.lineTo(x, y); else ctx.moveTo(x, y); connected = true;
            ctx.fillRect(x - 2, y - 2, 4, 4);
        }); ctx.stroke();
        ctx.fillText(new Date(points[0].observed_at).toLocaleTimeString(), 65, 215);
        ctx.fillText(new Date(points.at(-1).observed_at).toLocaleTimeString(), 890, 215);
    }
    async function poll(currentGeneration = generation) {
        if (document.hidden || pollBusy) return; pollBusy = true;
        try {
            const data = await request(root.dataset.feed, {headers: {Accept: 'application/json'}}), latest = data.latest_observation;
            if (document.hidden || !isCurrent(currentGeneration)) return;
            text('water-level', latest?.water_level_cm == null ? '—' : Number(latest.water_level_cm).toFixed(1));
            text('alert-status', label(data.status)); el('alert-status').className = `status ${{normal:'status-ok',warning:'status-warn',danger:'status-danger'}[data.status] || ''}`;
            text('observation-info', latest ? `${latest.camera?.location || '—'} · Confidence ${latest.confidence == null ? '—' : (Number(latest.confidence) * 100).toFixed(1) + '%'} · ${latest.observed_at}` : 'Menunggu observasi valid.');
            rows('detection-history', data.observations.map(d => [d.observed_at, d.camera?.name, d.observed_water_level_cm, d.confidence, label(d.observed_status), [d.model_name, d.model_version].filter(Boolean).join(' ')]));
            rows('alert-history', data.alerts.map(a => [a.observed_at, label(a.status), a.location, a.water_level_cm, a.delivery_status]));
            chart(data.observations);
            text('system-health', `Laravel: ${data.health.laravel} · Database: ${data.health.database} · FCM: ${data.health.fcm} · Heartbeat: ${data.health.heartbeat}`);
        } catch {
            if (isCurrent(currentGeneration)) {
                text('system-health', 'Data Laravel / database tidak tersedia.');
                clearReading();
            }
        }
        finally { pollBusy = false; }
    }
    async function health(currentGeneration = generation) {
        if (document.hidden) return;
        let status;
        try { status = (await request(`${root.dataset.service}/health`)).status; }
        catch { status = 'Disconnected'; }
        if (!document.hidden && isCurrent(currentGeneration)) text('yolo-health', status);
    }
    devices().catch(() => {}); poll(); health(); setInterval(poll, 3000); setInterval(health, 10000);
})();
