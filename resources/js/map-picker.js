import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Leaflet mereferensikan ikon marker lewat URL relatif yang rusak setelah
// di-bundle Vite. Impor eksplisit supaya path-nya ikut di-hash dengan benar.
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
});

// Fallback saat cabang baru belum punya koordinat: Monas, Jakarta.
const DEFAULT_CENTER = [-6.1753924, 106.8271528];

/**
 * Dipakai sebagai: x-data="mapPicker({ lat: $wire.entangle('latitude'), ... })"
 *
 * Nilai yang dioper adalah objek entangle Livewire, jadi menulis ke this.lat
 * otomatis mengirim nilainya ke properti komponen di server — tidak perlu
 * memanggil method Livewire secara manual.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('mapPicker', (bindings = {}) => ({
        lat: bindings.lat,
        lng: bindings.lng,
        radius: bindings.radius,

        map: null,
        marker: null,
        circle: null,
        searching: false,

        // Pencarian nama tempat / alamat (geocoding).
        searchQuery: '',
        searchResults: [],
        geocoding: false,

        init() {
            const hasPoint = this.isNumber(this.lat) && this.isNumber(this.lng);
            const center = hasPoint ? [Number(this.lat), Number(this.lng)] : DEFAULT_CENTER;

            this.map = L.map(this.$refs.map).setView(center, hasPoint ? 17 : 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            if (hasPoint) {
                this.draw(center[0], center[1]);
            }

            this.map.on('click', (e) => this.select(e.latlng.lat, e.latlng.lng));

            this.$watch('radius', () => this.circle?.setRadius(this.radiusMeters()));

            // Koordinat bisa berubah dari sisi server (mis. saat tombol Edit
            // ditekan). Gambar ulang peta, tapi jangan menulis balik ke Livewire.
            this.$watch('lat', () => this.syncFromServer());
            this.$watch('lng', () => this.syncFromServer());

            // Tanpa ini peta abu-abu saat kontainernya baru muncul dari kondisi hidden.
            setTimeout(() => this.map.invalidateSize(), 200);
        },

        /** Titik dipilih user -> gambar sekaligus tulis ke Livewire. */
        select(lat, lng) {
            const [rLat, rLng] = this.draw(lat, lng);
            this.lat = rLat;
            this.lng = rLng;
        },

        /** Gambar marker + lingkaran. Mengembalikan koordinat yang sudah dibulatkan. */
        draw(lat, lng) {
            const rLat = Number(Number(lat).toFixed(7));
            const rLng = Number(Number(lng).toFixed(7));
            const point = [rLat, rLng];

            if (this.marker) {
                this.marker.setLatLng(point);
            } else {
                this.marker = L.marker(point, { draggable: true }).addTo(this.map);
                this.marker.on('dragend', () => {
                    const p = this.marker.getLatLng();
                    this.select(p.lat, p.lng);
                });
            }

            if (this.circle) {
                this.circle.setLatLng(point);
            } else {
                this.circle = L.circle(point, {
                    radius: this.radiusMeters(),
                    color: '#2563eb',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.15,
                }).addTo(this.map);
            }

            return [rLat, rLng];
        },

        syncFromServer() {
            if (!this.map || !this.isNumber(this.lat) || !this.isNumber(this.lng)) {
                return;
            }

            const lat = Number(this.lat);
            const lng = Number(this.lng);
            const current = this.marker?.getLatLng();

            // Sudah sinkron — hentikan sebelum memicu loop watcher.
            if (current && Math.abs(current.lat - lat) < 1e-7 && Math.abs(current.lng - lng) < 1e-7) {
                return;
            }

            this.draw(lat, lng);
            this.map.setView([lat, lng], 17);
        },

        /** Cari nama tempat/alamat lewat proxy geocoding (Nominatim). */
        async searchPlace() {
            const q = this.searchQuery.trim();
            if (q.length < 3) {
                return;
            }

            this.geocoding = true;
            this.searchResults = [];

            try {
                // Titik tengah peta -> proximity, agar hasil diutamakan yang terdekat.
                let url = '/geocode?q=' + encodeURIComponent(q);
                if (this.map) {
                    const c = this.map.getCenter();
                    url += '&proximity=' + c.lng.toFixed(6) + ',' + c.lat.toFixed(6);
                }

                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                this.searchResults = Array.isArray(data) ? data : [];

                if (this.searchResults.length === 0) {
                    alert('Lokasi tidak ditemukan. Coba kata kunci lain.');
                }
            } catch (err) {
                alert('Gagal mencari lokasi: ' + err.message);
            } finally {
                this.geocoding = false;
            }
        },

        /** Pilih salah satu hasil pencarian -> pindahkan peta & marker ke sana. */
        chooseResult(result) {
            this.select(result.lat, result.lng);
            this.map.setView([result.lat, result.lng], 17);
            this.searchResults = [];
            this.searchQuery = result.label;
        },

        /** Lompat ke posisi GPS perangkat. */
        locateMe() {
            if (!navigator.geolocation) {
                alert('Browser ini tidak mendukung Geolocation.');
                return;
            }

            this.searching = true;

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.searching = false;
                    this.select(pos.coords.latitude, pos.coords.longitude);
                    this.map.setView([pos.coords.latitude, pos.coords.longitude], 18);
                },
                (err) => {
                    this.searching = false;
                    alert('Gagal mengambil lokasi: ' + err.message);
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        },

        radiusMeters() {
            return this.isNumber(this.radius) ? Number(this.radius) : 100;
        },

        isNumber(value) {
            return value !== null && value !== '' && Number.isFinite(Number(value));
        },
    }));
});
