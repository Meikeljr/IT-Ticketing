# Catatan Pengembangan

## Keputusan Teknis

### 1. Frontend React/Inertia, bukan Blade

PRD merekomendasikan Blade + Tailwind + Alpine.js. Proyek yang tersedia sudah
berupa Laravel React Starter Kit (React 19, Inertia v3, TypeScript, Tailwind v4)
dan seluruh test awalnya lulus. Membangun ulang dengan Blade akan membuang
fondasi autentikasi dan layout yang sudah teruji tanpa manfaat fungsional.

**Keputusan:** mempertahankan React/Inertia. Tailwind tetap dipakai. Alpine.js
tidak diperlukan karena interaksi ditangani React.

### 2. SQLite untuk pengembangan, MySQL untuk deployment

Server MySQL tersedia, tetapi kredensial root tidak dapat diakses tanpa sudo.
Fondasi dikerjakan dengan SQLite agar dapat langsung dijalankan dan diuji.
Migration tidak memakai fitur khusus SQLite sehingga dapat dipindahkan ke MySQL
dengan mengubah `.env` dan menjalankan `migrate --seed`.

### 3. Fitur Fortify dikurangi

PRD hanya membutuhkan login/logout, dan akun User dibuat oleh Admin. Fitur
registrasi publik, verifikasi email, 2FA, dan passkeys dinonaktifkan di
`config/fortify.php` untuk mengurangi permukaan keamanan. Reset password tetap
aktif.

### 4. Otorisasi berlapis

- Middleware `role:admin` pada seluruh route `admin/*`.
- Middleware `active` menolak dan melogout akun nonaktif.
- `TicketPolicy` menjaga kepemilikan tiket di level model.
- Controller User membentuk query dan props terpisah; data penugasan dan
  aktivitas internal tidak pernah dimuat.

### 5. Notifikasi Telegram

- Pengiriman lewat job antrean.
- Job menangkap seluruh exception dan mencatat status `failed`, sehingga
  kegagalan Telegram tidak membatalkan tiket.
- Retry tersedia lewat command `tickets:retry-notifications` (mengubah log
  gagal menjadi `pending` dan mengirim ulang job).
- Token dibaca dari `.env` melalui `config/services.php`; tidak pernah
  ditulis ke log, pesan, atau source code.

### 6. Nomor tiket

Format `IT-YYYY-NNNNNN` dengan sequence per tahun. Generator memakai
`lockForUpdate` dan harus dipanggil di dalam transaction saat tiket dibuat.
Unique index menjadi pengaman terakhir.

## Asumsi

- Satu akun Admin bersama; tidak ada identitas login individual untuk personel
  IT.
- Format nomor tiket mengikuti contoh PRD `IT-2026-000001`.
- Kebijakan penutupan tiket (otomatis vs manual) belum ditetapkan; status
  `Closed` sudah tersedia di enum dan skema.
- Lampiran ditunda ke tahap berikutnya.
- Tautan Telegram mengarah ke halaman detail tiket Admin.

## Status Implementasi

Sudah tersedia dan diuji:

- Skema 11 tabel ticketing + relasi + seeder.
- Login/logout, role Admin/User, middleware role dan status aktif.
- Policy kepemilikan tiket dan pembatasan aksi internal.
- Dashboard Admin dan User dengan ringkasan status.
- Daftar tiket read-only untuk Admin (dengan pencarian dan filter status) dan
  daftar tiket milik User.
- Form pembuatan tiket User (kategori, lokasi, judul, deskripsi, informasi
  aset) dengan validasi server-side dan status awal `Open`.
- Halaman detail tiket User (hanya aktivitas publik dan riwayat status) dan
  detail internal Admin (penugasan, seluruh aktivitas, resolusi, riwayat).
- Notifikasi Telegram saat tiket baru dibuat, dengan pesan tersimpan di
  `notification_logs` dan tautan ke detail Admin.
- Service nomor tiket, service Telegram, job notifikasi, command retry.
- Pengujian: role, kepemilikan tiket, filter admin, seeder, nomor tiket,
  pembuatan tiket, detail User vs Admin, kebocoran data internal, kegagalan
  Telegram, retry.

Belum diimplementasikan (tahap berikutnya):

- Perubahan prioritas/status, penugasan personel, aktivitas, penyelesaian.
- CRUD akun User dan master data oleh Admin.
- Ringkasan penyelesaian publik pada halaman User.
- Kebijakan penutupan tiket dan konfirmasi User.

## Perintah Penting

```bash
php artisan migrate:fresh --seed
php artisan test --compact
vendor/bin/pint --dirty
vendor/bin/phpstan analyse --memory-limit=1G
npm run types:check
npm run build
php artisan queue:work
php artisan tickets:retry-notifications
```
