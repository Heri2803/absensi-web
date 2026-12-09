# Absensi Web — Sistem Absensi, Cuti, & Penggajian Karyawan

Aplikasi web internal berbasis **Laravel 10**, **Livewire 3**, **Tailwind CSS**, dan **PWA (Web Push)** untuk pengelolaan kehadiran karyawan, pengajuan cuti/izin, pengajuan khusus (WFH/Visit), penggajian bulanan beserta export transfer massal Bank Mandiri KOPRA, serta pemantauan aktivitas tools kerja.

---

## Fitur Utama

### 1. Absensi & Geofencing
- **Absen Masuk & Pulang** dengan validasi **kamera (swafoto)** dan **GPS (geofence radius cabang)** menggunakan perhitungan Haversine.
- **Peta & Pencarian Lokasi** berbasis Leaflet + geocoding lintas provider (Nominatim default, opsional Mapbox / LocationIQ).
- **Kunjungan (Visit) & WFH**: dukungan absensi WFH dan Visit (termasuk pencatatan kembali ke kantor & auto-checkout terjadwal).
- **Jadwal Kerja & Hari Libur**: jadwal global & override per cabang (termasuk toleransi terlambat & pulang cepat), sinkronisasi hari libur nasional via API (`api.co.id`), serta izin masuk hari libur khusus per karyawan.
- **Notifikasi Telegram**: pengiriman ringkasan absensi secara asinkron ke grup monitoring Telegram.

### 2. Cuti, Izin, & Pengajuan Khusus
- Pengajuan **Cuti Tahunan, Sakit, dan Izin** dengan lampiran dokumen & pratinjau gambar.
- Perhitungan otomatis **hari kerja** (mengecualikan akhir pekan & hari libur nasional) dan **jatah cuti berbasis masa kerja**.
- Pengajuan **WFH & Visit** dengan durasi dan lokasi tujuan.
- Alur **persetujuan berjenjang** (Manager untuk timnya, HR/Super Admin untuk semua karyawan) lengkap dengan fitur tolak beserta alasan dan tarik persetujuan.

### 3. Penggajian (Payroll) & Export KOPRA
- Manajemen **komponen gaji** (penerimaan & potongan: prorata pokok, per hari masuk, per jam telat/pulang cepat, tetap, dan manual) serta tarif global/per karyawan.
- Pembuatan **draft payroll otomatis** per periode (tgl 26 bulan lalu s/d tgl 25 bulan berjalan), finalisasi/pembayaran, dan **cetak slip gaji**.
- **Estimasi Gaji Berjalan** (dapat diaktifkan/nonaktifkan per karyawan oleh HR).
- **Export Transfer Massal Bank Mandiri KOPRA (`.xlsx`)** dengan pemetaan kode SWIFT bank Indonesia (In-House Mandiri & BI FAST).

### 4. Notifikasi PWA (Web Push) & Pengingat Otomatis
- Dukungan **PWA** (`manifest.json`, Service Worker `sw.js`, halaman offline) dan **Web Push Notifications** berbasis VAPID.
- Gate aktivasi notifikasi opsional (`PUSH_REQUIRED`).
- Penjadwalan otomatis (Laravel Scheduler): penandaan alpha harian, reset saldo cuti tahunan, pengingat absen masuk/pulang, pengingat approval tertunda (>24 jam), auto-checkout, generate periode payroll, dan sinkron hari libur.

### 5. Pelacakan Aktivitas Tools, Laporan, & Audit Log
- API Sanctum (`/api/extension/config` & `/api/extension/heartbeat`) dengan token ber-ability `extension:log` untuk menerima log durasi aktivitas tools kerja.
- Pemetaan domain tools per karyawan & dashboard ringkasan durasi kerja.
- **Export Laporan Excel (`.xlsx`)**: absensi, cuti, aktivitas tools, dan gaji KOPRA.
- **RBAC (`spatie/laravel-permission`)**: Super Admin, HR, Manager, dan Karyawan dengan proteksi hierarki & **Log Aktivitas** lintas role.

---

## Tech Stack

- **Backend:** PHP 8.1+, Laravel 10, Livewire 3, Laravel Sanctum, Spatie Laravel Permission
- **Frontend:** Blade, Alpine.js, Tailwind CSS 3, Vite 4, Leaflet
- **Export & Push:** Maatwebsite Excel, Laravel Notification Channels WebPush
- **Database:** MySQL 8.x / MariaDB 10.4+

---

## Instalasi Lokal

1. **Clone repository & pasang dependensi**
   ```bash
   git clone https://github.com/Heri2803/absensi-web.git
   cd absensi-web
   composer install
   npm install
   ```

2. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database (`DB_*`) dan layanan opsional di `.env` (lihat bagian Konfigurasi di bawah).

3. **Migrasi, seeder, & storage symlink**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Generate kunci VAPID untuk Web Push**
   ```bash
   php artisan webpush:vapid
   ```

5. **Build aset frontend & jalankan aplikasi**
   ```bash
   npm run build
   php artisan serve
   ```

6. **Jalankan Queue Worker & Scheduler**
   ```bash
   # Queue worker (wajib agar notifikasi email, Web Push, & Telegram terkirim)
   php artisan queue:work

   # Scheduler (jalankan via cron setiap 1 menit di server)
   php artisan schedule:run
   ```

---

## Konfigurasi Variabel Lingkungan Penting

Lihat [`.env.example`](.env.example) untuk daftar lengkap. Beberapa variabel kunci:

| Variabel | Keterangan |
|---|---|
| `PUSH_REQUIRED` | Jika `true`, pengguna wajib mengaktifkan Web Push sebelum masuk aplikasi |
| `VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Kredensial Web Push (`php artisan webpush:vapid`) |
| `GEOCODER`, `MAPBOX_TOKEN`, `LOCATIONIQ_KEY` | Provider pencarian peta (`nominatim` default gratis, `mapbox`, atau `locationiq`) |
| `HOLIDAY_API_URL`, `HOLIDAY_API_KEY` | Integrasi sinkron hari libur nasional (`api.co.id`) |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | Integrasi feed monitoring absensi ke grup Telegram (kosongkan untuk menonaktifkan) |
| `KOPRA_DEBIT_ACCOUNT`, `KOPRA_REF_PREFIX` | Rekening sumber & prefix referensi export gaji template Bank Mandiri KOPRA |

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
