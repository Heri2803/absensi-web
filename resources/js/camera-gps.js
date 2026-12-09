/**
 * Komponen Alpine untuk absensi: kamera depan + Geolocation.
 *
 * Dipakai sebagai:
 *   x-data="cameraGps({
 *       photo:    $wire.entangle('photo'),
 *       lat:      $wire.entangle('lat'),
 *       lng:      $wire.entangle('lng'),
 *       accuracy: $wire.entangle('accuracy'),
 *   })"
 *
 * Catatan: getUserMedia dan Geolocation hanya tersedia pada secure context —
 * HTTPS, atau localhost saat pengembangan.
 */

// Foto diperkecil sebelum dikirim; selfie absensi tidak butuh resolusi penuh
// dan payload besar memperlambat submit di jaringan seluler.
const MAX_EDGE = 720;
const JPEG_QUALITY = 0.82;

// Di atas nilai ini pembacaan dianggap belum layak dipakai, komponen menunggu
// pembacaan yang lebih baik sampai GPS_SETTLE_MS terlewati.
const GOOD_ACCURACY = 50;
const GPS_SETTLE_MS = 12000;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('cameraGps', (bindings = {}) => ({
        photo: bindings.photo,
        lat: bindings.lat,
        lng: bindings.lng,
        accuracy: bindings.accuracy,

        stream: null,
        watchId: null,
        cameraState: 'idle', // idle | starting | ready | denied | error
        cameraError: '',
        gpsState: 'idle', // idle | locating | ready | denied | error
        gpsError: '',

        init() {
            this.startCamera();
            this.startGps();

            // Lepaskan kamera & GPS saat komponen dibongkar, kalau tidak lampu
            // kamera tetap menyala dan watchPosition terus menguras baterai.
            this.$el.addEventListener('livewire:navigating', () => this.teardown());
            window.addEventListener('beforeunload', () => this.teardown());
        },

        destroy() {
            this.teardown();
        },

        // ------------------------------------------------------------ Kamera

        async startCamera() {
            if (!navigator.mediaDevices?.getUserMedia) {
                this.cameraState = 'error';
                this.cameraError = 'Browser ini tidak mendukung akses kamera.';
                return;
            }

            this.cameraState = 'starting';

            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false,
                });

                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();

                this.cameraState = 'ready';
            } catch (e) {
                this.stream = null;

                if (e.name === 'NotAllowedError' || e.name === 'SecurityError') {
                    this.cameraState = 'denied';
                    this.cameraError = 'Izin kamera ditolak. Aktifkan lewat ikon gembok di address bar, lalu muat ulang halaman.';
                } else if (e.name === 'NotFoundError') {
                    this.cameraState = 'error';
                    this.cameraError = 'Tidak ada kamera yang terdeteksi pada perangkat ini.';
                } else if (e.name === 'NotReadableError') {
                    this.cameraState = 'error';
                    this.cameraError = 'Kamera sedang dipakai aplikasi lain.';
                } else {
                    this.cameraState = 'error';
                    this.cameraError = 'Gagal membuka kamera: ' + e.message;
                }
            }
        },

        capture() {
            const video = this.$refs.video;

            if (!video?.videoWidth) {
                return;
            }

            const scale = Math.min(1, MAX_EDGE / Math.max(video.videoWidth, video.videoHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);

            const ctx = canvas.getContext('2d');

            // Kamera depan menampilkan pratinjau seperti cermin; balikkan lagi
            // supaya foto tersimpan sesuai orientasi sebenarnya.
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            this.photo = canvas.toDataURL('image/jpeg', JPEG_QUALITY);
        },

        retake() {
            this.photo = null;
        },

        teardown() {
            this.stream?.getTracks().forEach((t) => t.stop());
            this.stream = null;

            if (this.watchId !== null) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
        },

        // --------------------------------------------------------------- GPS

        startGps() {
            if (!navigator.geolocation) {
                this.gpsState = 'error';
                this.gpsError = 'Browser ini tidak mendukung Geolocation.';
                return;
            }

            this.gpsState = 'locating';
            const startedAt = Date.now();

            this.watchId = navigator.geolocation.watchPosition(
                (pos) => {
                    this.lat = Number(pos.coords.latitude.toFixed(7));
                    this.lng = Number(pos.coords.longitude.toFixed(7));
                    this.accuracy = Math.round(pos.coords.accuracy);

                    // Berhenti memantau setelah akurasi cukup baik, atau setelah
                    // menunggu cukup lama — pembacaan pertama sering meleset jauh.
                    const settled = pos.coords.accuracy <= GOOD_ACCURACY;
                    const timedOut = Date.now() - startedAt > GPS_SETTLE_MS;

                    if (settled || timedOut) {
                        this.gpsState = 'ready';
                        navigator.geolocation.clearWatch(this.watchId);
                        this.watchId = null;
                    }
                },
                (err) => {
                    if (err.code === err.PERMISSION_DENIED) {
                        this.gpsState = 'denied';
                        this.gpsError = 'Izin lokasi ditolak. Aktifkan lewat ikon gembok di address bar, lalu muat ulang halaman.';
                    } else if (err.code === err.POSITION_UNAVAILABLE) {
                        this.gpsState = 'error';
                        this.gpsError = 'Lokasi tidak tersedia. Pastikan GPS perangkat aktif.';
                    } else {
                        this.gpsState = 'error';
                        this.gpsError = 'Gagal membaca lokasi: ' + err.message;
                    }
                },
                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
            );
        },

        retryGps() {
            if (this.watchId !== null) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            this.gpsError = '';
            this.startGps();
        },

        // ------------------------------------------------------------ Status

        get hasPhoto() {
            return !!this.photo;
        },

        get hasLocation() {
            return this.lat !== null && this.lng !== null;
        },

        get canSubmit() {
            return this.hasPhoto && this.hasLocation;
        },

        get accuracyLabel() {
            if (this.accuracy === null) return 'menunggu…';
            return `±${this.accuracy} m`;
        },

        get accuracyClass() {
            if (this.accuracy === null) return 'text-gray-500';
            if (this.accuracy <= GOOD_ACCURACY) return 'text-green-600';
            if (this.accuracy <= 100) return 'text-amber-600';
            return 'text-red-600';
        },
    }));
});
