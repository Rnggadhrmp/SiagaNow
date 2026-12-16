(function () {
    'use strict';

    const mounted = new WeakMap();
    const levels = new Map([
        ['low', { label: 'Rendah', color: '#18764a' }],
        ['moderate', { label: 'Sedang', color: '#946300' }],
        ['high', { label: 'Tinggi', color: '#b84013' }],
        ['critical', { label: 'Kritis', color: '#9f153b' }],
        ['unknown', { label: 'Belum diketahui', color: '#475569' }],
    ]);

    function levelFor(severity) {
        return levels.get(severity) || levels.get('unknown');
    }

    function popupFor(properties) {
        const popup = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = properties.name || 'Zona tanpa nama';
        popup.appendChild(title);

        const severity = levels.get(properties.severity)?.label || properties.severity || 'Tidak ditentukan';
        [
            'Jenis bahaya: ' + (properties.hazardType || 'Belum dicatat'),
            'Tingkat: ' + severity,
            'Sumber tercatat: ' + (properties.source || 'Belum dicatat'),
            'Verifikasi SiagaNow: ' + properties.verifiedAt,
        ].forEach((text) => {
            const line = document.createElement('p');
            line.textContent = text;
            popup.appendChild(line);
        });

        // Only absolute HTTP(S) URLs supplied by the server may become links.
        let url;
        if (typeof properties.sourceUrl === 'string' && /^https?:\/\//i.test(properties.sourceUrl)) {
            try {
                url = new URL(properties.sourceUrl);
            } catch (error) {
                if (!(error instanceof TypeError)) throw error;
            }
        }
        if (url && ['http:', 'https:'].includes(url.protocol)) {
            const link = document.createElement('a');
            link.href = url.href;
            link.textContent = 'Buka rujukan';
            link.rel = 'noopener noreferrer';
            link.target = '_blank';
            popup.appendChild(link);
        }
        return popup;
    }

    function mount(leaflet, map, features, { toggle, legend, status }) {
        if (mounted.has(map)) return mounted.get(map);

        const layer = leaflet.layerGroup();
        mounted.set(map, layer);
        let rendered = 0;
        for (const feature of features) {
            const geometry = feature?.geometry;
            if (!['Polygon', 'MultiPolygon'].includes(geometry?.type) || !feature.properties) continue;
            try {
                const paths = leaflet.geoJSON(feature, {
                    style: { color: levelFor(feature.properties.severity).color, weight: 2, fillOpacity: 0.25 },
                });
                paths.bindPopup(() => popupFor(feature.properties));
                layer.addLayer(paths);
                rendered++;
            } catch (error) {
                // A malformed path must not prevent other zones from being added.
                if (!(error instanceof Error)) throw error;
            }
        }

        if (rendered !== features.length) {
            status.textContent = 'Cakupan zona tidak lengkap. Sebagian zona gagal digambar.';
        }
        if (!rendered) return layer;

        for (const level of levels.values()) {
            const item = document.createElement('li');
            item.textContent = '■ ' + level.label;
            item.style.color = level.color;
            legend.appendChild(item);
        }
        toggle.disabled = false;
        const updateVisibility = () => {
            if (toggle.checked) layer.addTo(map);
            else map.removeLayer(layer);
            legend.hidden = !toggle.checked;
        };
        toggle.addEventListener('change', updateVisibility);
        map.once('unload', () => {
            toggle.removeEventListener('change', updateVisibility);
            toggle.disabled = true;
            legend.replaceChildren();
            legend.hidden = true;
            mounted.delete(map);
        });
        updateVisibility();
        return layer;
    }

    window.SiagaNowHazardOverlay = { mount };
}());
