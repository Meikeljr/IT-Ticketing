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

### 7. Penutupan tiket otomatis

Tiket berstatus `Resolved` ditutup otomatis setelah grace period (default 7
hari) melalui command `tickets:close-resolved` yang dijadwalkan harian di
`routes/console.php`. Perubahan dicatat pada `ticket_status_histories` dengan
akun Admin sebagai `changed_by`. Nilai `TICKETING_AUTO_CLOSE_DAYS=0` mematikan
penutupan otomatis sehingga Admin menutup manual.

Aksi penting di halaman Admin (status, prioritas, penugasan, penyelesaian)
memakai konfirmasi sebelum dikirim. Kegagalan jaringan dan error server
ditampilkan sebagai toast melalui `useFlashToast`.

## Asumsi

- Satu akun Admin bersama; tidak ada identitas login individual untuk personel
  IT.
- Format nomor tiket mengikuti contoh PRD `IT-2026-000001`.
- Tiket `Resolved` ditutup otomatis setelah 7 hari, kecuali dikonfigurasi lain
  atau dinonaktifkan; status `Closed` dan `Reopened` tersedia di enum dan skema.
- Lampiran ditunda ke tahap berikutnya.
- Tautan Telegram mengarah ke halaman detail tiket Admin.

## Status Implementasi

Sudah tersedia dan diuji:

- Skema 11 tabel ticketing + relasi + seeder.
- Login/logout, role Admin/User, middleware role dan status aktif.
- Policy kepemilikan tiket dan pembatasan aksi internal.
- Dashboard Admin dan User dengan ringkasan status.
- Daftar tiket Admin dengan pencarian serta filter status, prioritas,
  kategori, lokasi, dan rentang tanggal; daftar tiket milik User.
- Form pembuatan tiket User (kategori, lokasi, deskripsi, informasi aset)
  dengan validasi server-side dan status awal `Open`.
- Halaman detail tiket User (aktivitas publik, ringkasan penyelesaian, dan
  riwayat status) dan detail internal Admin.
- Aksi Admin: ubah prioritas, transisi status tervalidasi, sinkronisasi
  penugasan personel, aktivitas internal/publik, dan penyelesaian tiket.
- CRUD master data (departemen, lokasi, kategori, personel IT) dan manajemen
  akun User dengan aktivasi/nonaktif.
- Notifikasi Telegram saat tiket baru dibuat, dengan pesan tersimpan di
  `notification_logs` dan tautan ke detail Admin.
- Penutupan otomatis tiket `Resolved` setelah grace period, dijadwalkan harian.
- Konfirmasi aksi penting dan toast kegagalan jaringan/server.
- Antarmuka tiket dan autentikasi berbahasa Indonesia.
- Pengujian: role, kepemilikan tiket, filter admin, seeder, nomor tiket,
  pembuatan tiket, detail User vs Admin, kebocoran data internal, siklus status
  penuh, penugasan, aktivitas, penyelesaian, penutupan otomatis, kegagalan
  Telegram, retry, dan manajemen master data/user.

Belum diimplementasikan (tahap berikutnya):

- Langkah manual Telegram (BotFather, grup nyata, verifikasi `chat_id`).
- Notifikasi Telegram lanjutan (prioritas High/Critical, penugasan, Resolved,
  Reopened).
- Deployment production, MySQL, backup/restore, dan pengujian server.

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
php artisan tickets:close-resolved
```
