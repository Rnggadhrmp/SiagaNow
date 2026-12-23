import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import iconUrl from 'leaflet/dist/images/marker-icon.png';
import iconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import shadowUrl from 'leaflet/dist/images/marker-shadow.png';

// Vite may inline or fingerprint the PNGs. Leaflet's filename-based
// path detection cannot recover those URLs from the compiled stylesheet.
L.Marker.mergeOptions({
    icon: L.icon({ ...L.Icon.Default.prototype.options, iconUrl, iconRetinaUrl, shadowUrl }),
});

// Bundle the map library locally so its controls and styling do not depend on a CDN.
window.L = L;
