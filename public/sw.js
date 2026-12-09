/**
 * Service worker aplikasi absensi.
 *
 * Sengaja tidak melakukan caching aset apa pun. Aplikasi ini menampilkan data
 * absensi yang berubah setiap saat; menyajikan versi basi dari cache lebih
 * berbahaya daripada sekadar offline. Tugasnya hanya menerima Web Push.
 */

const OFFLINE_URL = '/offline.html';
const CACHE_NAME = 'absensi-shell-v1';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll([OFFLINE_URL]))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

/**
 * Hanya navigasi yang di-fallback ke halaman offline; request data dibiarkan
 * gagal apa adanya supaya aplikasi tidak menampilkan angka yang menyesatkan.
 */
self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') return;

    event.respondWith(
        fetch(event.request).catch(() => caches.match(OFFLINE_URL))
    );
});

self.addEventListener('push', (event) => {
    if (!event.data) return;

    let payload;
    try {
        payload = event.data.json();
    } catch (e) {
        payload = { title: 'Absensi', body: event.data.text() };
    }

    const title = payload.title || 'Absensi';
    const options = {
        body: payload.body || '',
        icon: payload.icon || '/icons/icon-192.png',
        badge: payload.badge || '/icons/badge-72.png',
        tag: payload.tag || 'absensi',
        // Notifikasi baru dengan tag sama menimpa yang lama, tapi tetap
        // memunculkan bunyi/getar supaya tidak terlewat.
        renotify: true,
        requireInteraction: false,
        data: payload.data || {},
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = event.notification.data?.url || '/';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            // Kalau aplikasi sudah terbuka di suatu tab, arahkan tab itu
            // daripada membuka jendela baru setiap kali notifikasi diklik.
            for (const client of clientList) {
                if ('focus' in client) {
                    client.navigate(target);
                    return client.focus();
                }
            }

            return self.clients.openWindow(target);
        })
    );
});

/**
 * Browser dapat mengganti endpoint langganan kapan saja. Tanpa penanganan ini,
 * perangkat tsb diam-diam berhenti menerima notifikasi.
 */
self.addEventListener('pushsubscriptionchange', (event) => {
    event.waitUntil(
        self.registration.pushManager
            .subscribe(event.oldSubscription.options)
            .then((subscription) =>
                fetch('/push/subscribe', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(subscription.toJSON()),
                })
            )
    );
});
