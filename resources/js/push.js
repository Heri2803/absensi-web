/**
 * Registrasi service worker + langganan Web Push.
 *
 * Web Push hanya tersedia pada secure context (HTTPS, atau localhost saat
 * pengembangan). Di iOS, Notification API baru muncul setelah aplikasi
 * dipasang ke layar utama — itu ditangani sebagai kasus tersendiri di bawah.
 */

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(base64);

    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
}

/** Nama perangkat yang bisa dibaca manusia, untuk dashboard HR. */
function deviceLabel() {
    const ua = navigator.userAgent;
    const os = /Android/i.test(ua) ? 'Android'
        : /iPhone|iPad|iPod/i.test(ua) ? 'iOS'
        : /Windows/i.test(ua) ? 'Windows'
        : /Mac/i.test(ua) ? 'macOS'
        : /Linux/i.test(ua) ? 'Linux' : 'Perangkat';

    const browser = /Edg\//i.test(ua) ? 'Edge'
        : /OPR\//i.test(ua) ? 'Opera'
        : /Chrome\//i.test(ua) ? 'Chrome'
        : /Firefox\//i.test(ua) ? 'Firefox'
        : /Safari\//i.test(ua) ? 'Safari' : 'Browser';

    return `${browser} di ${os}`;
}

export const push = {
    get supported() {
        return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    },

    get permission() {
        return this.supported ? Notification.permission : 'unsupported';
    },

    /**
     * iOS hanya mengizinkan notifikasi setelah PWA dipasang ke layar utama,
     * jadi kasus ini perlu instruksi yang berbeda dari sekadar "klik Allow".
     */
    get needsIosInstall() {
        const isIos = /iPhone|iPad|iPod/i.test(navigator.userAgent);
        const isStandalone = window.navigator.standalone === true
            || window.matchMedia('(display-mode: standalone)').matches;

        return isIos && !isStandalone;
    },

    async register() {
        return navigator.serviceWorker.register('/sw.js', { scope: '/' });
    },

    /**
     * Meminta izin lalu mendaftarkan langganan ke server.
     *
     * @returns {Promise<{ok: boolean, reason?: string}>}
     */
    async subscribe(vapidPublicKey) {
        if (!this.supported) {
            return { ok: false, reason: 'unsupported' };
        }

        const permission = await Notification.requestPermission();

        if (permission !== 'granted') {
            return { ok: false, reason: permission }; // 'denied' atau 'default'
        }

        const registration = await this.register();
        await navigator.serviceWorker.ready;

        // Langganan yang sudah ada dipakai ulang; membuat ulang akan
        // menghasilkan endpoint baru dan meninggalkan baris mati di database.
        let subscription = await registration.pushManager.getSubscription();

        if (!subscription) {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
            });
        }

        const payload = subscription.toJSON();

        const response = await fetch('/push/subscribe', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                Accept: 'application/json',
            },
            body: JSON.stringify({
                endpoint: payload.endpoint,
                keys: payload.keys,
                device_label: deviceLabel(),
            }),
        });

        if (!response.ok) {
            return { ok: false, reason: 'server' };
        }

        return { ok: true };
    },
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('pushActivation', (vapidPublicKey, redirectUrl = '/dashboard') => ({
        state: 'idle', // idle | working | granted | denied | unsupported | ios | error
        message: '',

        init() {
            if (!push.supported) {
                this.state = push.needsIosInstall ? 'ios' : 'unsupported';
                return;
            }

            if (push.permission === 'denied') {
                this.state = 'denied';
                return;
            }

            if (push.permission === 'granted') {
                // Izin sudah ada tapi server belum punya langganannya (mis. data
                // browser dibersihkan sebagian). Coba daftar sekali.
                //
                // Guard sessionStorage penting: kalau tidak, dan langganan gagal
                // tersimpan, halaman ini akan me-reload dirinya tanpa henti —
                // itulah "glitch" yang muncul sebelum perbaikan ini.
                if (sessionStorage.getItem('push-auto-attempted')) {
                    this.state = 'idle';
                    this.message = 'Notifikasi sudah diizinkan, tapi langganan belum tersimpan. Klik tombol di bawah untuk mencoba lagi.';
                    return;
                }

                sessionStorage.setItem('push-auto-attempted', '1');
                this.activate();
            }
        },

        async activate() {
            this.state = 'working';
            this.message = '';

            try {
                const result = await push.subscribe(vapidPublicKey);

                if (result.ok) {
                    this.state = 'granted';
                    sessionStorage.removeItem('push-auto-attempted');
                    // Lanjut ke tujuan — JANGAN reload halaman aktivasi ini,
                    // karena itu memicu loop deteksi-izin tanpa henti.
                    window.location.assign(redirectUrl);
                    return;
                }

                if (result.reason === 'denied') {
                    this.state = 'denied';
                } else if (result.reason === 'server') {
                    this.state = 'error';
                    this.message = 'Langganan gagal disimpan di server. Coba lagi.';
                } else {
                    this.state = 'idle';
                    this.message = 'Izin belum diberikan. Klik tombol di atas lalu pilih "Izinkan".';
                }
            } catch (e) {
                this.state = 'error';
                this.message = e.message;
            }
        },

        recheck() {
            // Setelah user membuka blokir manual, lanjut ke tujuan — bukan
            // reload halaman aktivasi, yang bisa memantul balik ke sini.
            sessionStorage.removeItem('push-auto-attempted');

            if (push.permission === 'granted') {
                this.activate();
            } else {
                window.location.assign(redirectUrl);
            }
        },
    }));
});

// Daftarkan service worker untuk semua halaman, supaya push tetap diterima
// meski user belum membuka halaman aktivasi.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        push.register().catch(() => {
            // Registrasi gagal (mis. bukan secure context) bukan alasan untuk
            // merusak halaman — fitur lain tetap harus jalan.
        });
    });
}
