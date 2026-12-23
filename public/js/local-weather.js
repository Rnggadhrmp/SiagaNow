(() => {
    const card = document.querySelector('[data-local-weather]');
    if (!card) return;

    const find = selector => card.querySelector(selector);
    const picker = find('[data-picker]');
    const regions = find('select');
    const note = find('.dash-weather-note');
    const status = find('[role=status]');
    const refresh = find('[data-refresh]');
    const gps = find('[data-gps]');
    const key = 'siaganow.weather.v1';
    const visitor = card.hasAttribute('data-visitor');
    let saved, pending = false, timer, checked = 0, located = 0, denied = false;
    try { if (!visitor) saved = JSON.parse(localStorage.getItem(key)); } catch { /* Optional storage. */ }

    async function request(path, body) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 12000);
        try {
            const response = await fetch('/api/' + path, {
                signal: controller.signal, credentials: 'omit', redirect: 'error',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
                method: body ? 'POST' : 'GET', body: JSON.stringify(body),
            });
            if (!response.ok) throw new Error(String(response.status));
            return await response.json();
        } finally { clearTimeout(timeout); }
    }

    function element(tag, text) {
        const node = document.createElement(tag);
        node.textContent = text;
        return node;
    }

    function render(archive) {
        const data = saved?.forecast;
        if (!Array.isArray(data?.forecasts) || data.data_type !== 'actual') return;
        const periods = data.forecasts.filter(p => Date.parse(p.utc_datetime) >= Date.now());
        const period = periods[0];
        find('.dash-location').textContent = data.location;
        const details = find('dl');
        details.replaceChildren();
        const headline = find('[data-headline]');
        headline.replaceChildren();
        const row = find('[data-periods]');
        row.replaceChildren();
        let icon = 'unknown';
        if (period) {
            const {temperature, condition, rain_mm, humidity, wind_kmh} = period;
            if (Number.isFinite(temperature)) {
                const temp = element('p', '');
                temp.className = 'dash-temperature';
                temp.append(element('span', temperature), element('span', '°C'));
                headline.append(temp);
            }
            const label = element('p', condition || 'Kondisi belum tersedia');
            label.className = 'dash-condition';
            headline.append(label);
            for (const [name, value, unit] of [['Curah hujan', rain_mm, ' mm'],
                ['Kelembapan udara', humidity, '%'], ['Kecepatan angin', wind_kmh, ' km/jam']]) {
                if (!Number.isFinite(value)) continue;
                const group = element('div', '');
                group.append(element('dt', name), element('dd', value + unit));
                details.append(group);
            }
            note.textContent = (archive || data.stale ? 'Arsip · ' : '') +
                'Prakiraan BMKG · Berlaku ' + period.valid_label + ' · Diperbarui ' + period.updated_label;
            for (const p of periods.slice(1)) {
                row.append(element('span', [p.valid_label, p.condition,
                    Number.isFinite(p.temperature) ? p.temperature + '°C' : null].filter(Boolean).join(' · ')));
            }
            icon = period.symbol;
        } else {
            note.textContent = 'Periode prakiraan sudah lewat. Perbarui cuaca.';
        }
        const template = [...card.querySelectorAll('template')].find(t => t.dataset.symbol === icon);
        if (!template) return;
        const mark = find('.dash-weather-mark');
        mark.replaceChildren(template.content.cloneNode(true));
        for (const [node, prefix] of [[card,'dash-weather--'], [mark,'dash-icon-well--'], [find('.dash-weather-art'),'dash-weather-art--']]) {
            for (const name of [...node.classList]) if (name.startsWith(prefix)) node.classList.remove(name);
            node.classList.add(prefix + icon.split(':')[0]);
        }
    }

    async function choose() {
        picker.hidden = false;
        if (regions.length > 1) return;
        try {
            const {data} = await request('weather-regions');
            for (const item of data) regions.add(new Option(item.name, item.code));
        } catch { status.textContent = 'Daftar wilayah tidak tersedia. Coba lagi.'; }
    }

    function schedule() {
        clearTimeout(timer);
        if (document.hidden || !saved) return;
        timer = setTimeout(() => update(false), checked ? Math.max(0, checked + 2700000 - Date.now()) : 600000);
    }

    async function update(locate, code) {
        if (pending || document.hidden) return;
        pending = true;
        clearTimeout(timer);
        refresh.disabled = gps.disabled = regions.disabled = true;
        card.setAttribute('aria-busy','true');
        let params;
        try {
            if (locate) {
                try {
                    if (!window.isSecureContext || !navigator.geolocation) throw new Error();
                    const pos = await new Promise((ok, fail) => navigator.geolocation.getCurrentPosition(
                        ok, fail, {timeout: 9000, maximumAge: 60000, enableHighAccuracy: false}));
                    params = {latitude:pos.coords.latitude, longitude:pos.coords.longitude};
                    located = Date.now();
                    denied = false;
                } catch {
                    denied = true;
                    status.textContent = saved ? 'GPS tidak tersedia. Menggunakan wilayah terakhir.' :
                        'Lokasi tidak tersedia. Pilih wilayah Sumatera Barat.';
                    if (!saved) return await choose();
                }
            }
            const selected = code || saved?.forecast?.administrative_code;
            if (!params && !selected) return await choose();
            const forecast = await request('weather-local', params || {code:selected});
            if (forecast.data_type !== 'actual' || !forecast.forecasts?.length ||
                (!params && forecast.administrative_code !== selected)) throw new Error();
            saved = {manual:params ? false : Boolean(code || saved?.manual), forecast};
            if (params || code || !denied) status.textContent = '';
            checked = forecast.stale ? 0 : Date.now();
            picker.hidden = true;
            try { if (!visitor) localStorage.setItem(key,JSON.stringify(saved)); } catch { /* Memory only. */ }
            render(false);
        } catch (error) {
            checked = 0;
            render(true);
            status.textContent = (error.message === '422' ? 'Lokasi belum didukung. Pilih wilayah.' :
                'Pembaruan gagal. Coba lagi.') + (saved ? ' Menampilkan wilayah terakhir.' : '');
            if (error.message === '422') await choose();
        } finally {
            refresh.disabled = gps.disabled = regions.disabled = pending = false;
            card.removeAttribute('aria-busy');
            schedule();
        }
    }
    find('[data-choose]').onclick = () => picker.hidden ? choose() : picker.hidden = true;
    regions.onchange = () => { if (regions.value) update(false,regions.value); };
    gps.onclick = () => update(true);
    refresh.onclick = () => update(!saved?.manual);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return clearTimeout(timer);
        const relocate = !saved?.manual && !denied && Date.now() - located >= 1800000;
        if (relocate || (saved && Date.now() - checked >= 2700000)) update(relocate);
        else { render(!checked); schedule(); }
    });
    render(true);
    update(!saved?.manual);
})();
