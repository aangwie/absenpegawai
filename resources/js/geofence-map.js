import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/*
 * Peta penentuan titik pusat area absensi (geofence).
 * ---------------------------------------------------
 * Admin cukup klik pada peta untuk menaruh checkpoint. Latitude & longitude
 * pada form terisi otomatis dan bersifat readonly (tidak bisa diketik manual).
 * Radius digambar sebagai lingkaran dan ikut diperbarui saat radius diubah.
 */
const DEFAULT_CENTER = [-6.2000000, 106.8166667];
const DEFAULT_ZOOM = 13;

const initGeofenceMap = (root) => {
    if (root.dataset.geofenceReady === '1') {
        return;
    }

    root.dataset.geofenceReady = '1';

    const canvas = root.querySelector('[data-geofence-canvas]');
    const latitudeInput = document.getElementById(root.dataset.latitudeTarget);
    const longitudeInput = document.getElementById(root.dataset.longitudeTarget);
    const radiusInput = document.getElementById(root.dataset.radiusTarget);
    const radiusLabel = root.querySelector('[data-geofence-radius-label]');
    const statusLabel = root.querySelector('[data-geofence-status]');

    // Tombol aksi berada di luar kontainer peta — cari pada form yang sama.
    const scope = root.closest('form') ?? document;
    const locateButton = scope.querySelector('[data-geofence-locate]');
    const resetButton = scope.querySelector('[data-geofence-reset]');

    if (!canvas || !latitudeInput || !longitudeInput) {
        return;
    }

    const parseCoordinate = (value) => {
        const number = Number.parseFloat(String(value ?? '').replace(',', '.'));

        return Number.isFinite(number) ? number : null;
    };

    const radiusInMeters = () => {
        const km = Number.parseFloat(String(radiusInput?.value ?? '').replace(',', '.'));

        return Number.isFinite(km) && km > 0 ? km * 1000 : 0;
    };

    let lat = parseCoordinate(latitudeInput.value);
    let lng = parseCoordinate(longitudeInput.value);
    const hasCheckpoint = lat !== null && lng !== null;

    const map = L.map(canvas, {
        center: hasCheckpoint ? [lat, lng] : DEFAULT_CENTER,
        zoom: hasCheckpoint ? DEFAULT_ZOOM : 5,
        scrollWheelZoom: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    // Ikon pin kustom (HTML) agar tidak bergantung pada berkas gambar Leaflet
    // yang jalurnya bisa rusak setelah bundling Vite.
    const checkpointIcon = L.divIcon({
        className: 'geofence-marker',
        html: '<span style="display:flex;align-items:center;justify-content:center;'
            + 'width:30px;height:30px;border-radius:9999px;background:#059669;'
            + 'border:3px solid #ffffff;box-shadow:0 2px 8px rgba(5,150,105,.45);'
            + 'color:#fff;font-size:15px;line-height:1;">&#128205;</span>',
        iconSize: [30, 30],
        iconAnchor: [15, 15],
    });

    const marker = L.marker(hasCheckpoint ? [lat, lng] : DEFAULT_CENTER, {
        draggable: true,
        autoPan: true,
        icon: checkpointIcon,
        title: 'Titik pusat area absensi',
    });

    const circle = L.circle(hasCheckpoint ? [lat, lng] : DEFAULT_CENTER, {
        radius: radiusInMeters(),
        color: '#059669',
        weight: 2,
        fillColor: '#10b981',
        fillOpacity: 0.15,
    });

    if (hasCheckpoint) {
        marker.addTo(map);
        circle.addTo(map);
    }

    const syncStatus = (filled) => {
        if (!statusLabel) {
            return;
        }

        statusLabel.textContent = filled
            ? `${lat.toFixed(7)}, ${lng.toFixed(7)}`
            : 'Belum dipilih — klik peta untuk menandai titik pusat';
    };

    const syncRadiusLabel = () => {
        if (!radiusLabel) {
            return;
        }

        const meters = radiusInMeters();

        if (meters <= 0) {
            radiusLabel.textContent = 'Radius belum diatur';
            return;
        }

        radiusLabel.textContent = meters >= 1000
            ? `Radius ${(meters / 1000).toLocaleString('id-ID', { maximumFractionDigits: 2 })} km`
            : `Radius ${Math.round(meters).toLocaleString('id-ID')} m`;
    };

    const setCheckpoint = (nextLat, nextLng, { recenter = false } = {}) => {
        lat = Number(nextLat);
        lng = Number(nextLng);

        latitudeInput.value = lat.toFixed(7);
        longitudeInput.value = lng.toFixed(7);

        marker.setLatLng([lat, lng]).addTo(map);
        circle.setLatLng([lat, lng]);
        circle.setRadius(radiusInMeters());

        if (circle.getRadius() > 0) {
            circle.addTo(map);
        }

        if (recenter) {
            map.setView([lat, lng], DEFAULT_ZOOM);
        }

        syncStatus(true);
        syncRadiusLabel();
    };

    map.on('click', (event) => {
        setCheckpoint(event.latlng.lat, event.latlng.lng);
    });

    marker.on('dragend', () => {
        const position = marker.getLatLng();
        setCheckpoint(position.lat, position.lng);
    });

    radiusInput?.addEventListener('input', () => {
        circle.setRadius(radiusInMeters());
        syncRadiusLabel();
    });

    locateButton?.addEventListener('click', () => {
        if (!('geolocation' in navigator)) {
            return;
        }

        locateButton.disabled = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                setCheckpoint(position.coords.latitude, position.coords.longitude, {
                    recenter: true,
                });
                locateButton.disabled = false;
            },
            () => {
                locateButton.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 15000 },
        );
    });

    resetButton?.addEventListener('click', () => {
        latitudeInput.value = '';
        longitudeInput.value = '';
        marker.remove();
        circle.remove();
        lat = null;
        lng = null;
        map.setView(DEFAULT_CENTER, 5);
        syncStatus(false);
    });

    if (hasCheckpoint) {
        syncStatus(true);
    } else {
        syncStatus(false);
    }

    syncRadiusLabel();

    // Pastikan ukuran peta benar setelah layout & saat halaman dipulihkan.
    const invalidate = () => map.invalidateSize();
    window.requestAnimationFrame(invalidate);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            invalidate();
        }
    });
};

const bootGeofenceMaps = () => {
    document.querySelectorAll('[data-geofence-map]').forEach(initGeofenceMap);
};

bootGeofenceMaps();

export default bootGeofenceMaps;
