# Catatan Pengembangan

## Keputusan Teknis

### 1. Frontend React/Inertia, bukan Blade

PRD merekomendasikan Blade + Tailwind + Alpine.js. Proyek yang tersedia sudah
berupa Laravel React Starter Kit (React 19, Inertia v3, TypeScript, Tailwind v4)
dan seluruh test awalnya lulus. Membangun ulang dengan Blade akan membuang
fondasi autentikasi dan layout yang sudah teruji tanpa manfaat fungsional.

**Keputusan:** mempertahankan React/Inertia. Tailwind tetap dipakai. Alpine.js
tidak diperlukan karena interaksi ditangani React.

### 2. MySQL untuk pengembangan dan deployment

Pengembangan sekarang memakai MySQL 8.4. Database `ticketing_it` dan user
khusus aplikasi dibuat melalui `sudo mysql` karena root MySQL Ubuntu memakai
`auth_socket`. Konfigurasi koneksi berada di `.env`, lalu skema dibuat dengan
`migrate --seed`. Test suite tetap memakai SQLite `:memory:` melalui
`phpunit.xml` agar cepat dan tidak bergantung pada server MySQL.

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

Aksi penting di halaman Admin (status, prioritas, penugasan, penyelesaian, dan
penghapusan tiket) memakai konfirmasi sebelum dikirim. Penghapusan tiket
bersifat permanen, termasuk lampiran dan riwayat, sedangkan log notifikasi
yang telah terkirim tetap tersimpan tanpa tautan ke tiket. Notifikasi yang
belum terkirim dibatalkan. Kegagalan jaringan dan error server ditampilkan
melalui `useFlashToast`.

### 8. Retry notifikasi otomatis dan monitor Admin

Pengiriman ulang notifikasi gagal dijadwalkan setiap jam melalui
`tickets:retry-notifications`. Command hanya mencoba ulang log berumur maksimal
7 hari secara default (opsi `--days`, `0` = semua umur) agar kegagalan
konfigurasi lama tidak diulang tanpa batas. Halaman Admin `Log Notifikasi`
menampilkan status `pending`/`sent`/`failed`, pesan error, dan tombol kirim
ulang per baris, sehingga tim IT dapat memantau tanpa akses terminal.

### 9. Halaman error global

Halaman error 403, 404, 419, 429, 500, dan 503 dibuat sebagai Blade di
`resources/views/errors` karena error dirender di luar alur Inertia. Satu
layout bersama (`errors/layout.blade.php`) memakai Tailwind yang sudah
di-scan melalui `@source '../views'`. Tombol mengarah ke dashboard untuk user
yang login dan ke halaman masuk untuk tamu.

### 10. Backup database MySQL dan SQLite

`backup:database` membuat snapshot sesuai driver koneksi aktif: MySQL memakai
`mysqldump` (`.sql`) dan SQLite memakai `VACUUM INTO` (`.sqlite`). Snapshot
disimpan di `storage/app/backups`, lalu jumlah snapshot terbaru dibatasi
melalui `--keep` (default 7). Kredensial MySQL ditulis ke file sementara
bermode `0600` agar password tidak tampil di process list. `VACUUM` tidak
dapat berjalan di dalam transaksi, karena itu test SQLite memakai koneksi file
terpisah, bukan `:memory:` milik suite. Prosedur restore untuk kedua driver
didokumentasikan di README.

### 11. Input tiket manual oleh Admin

Laporan yang disampaikan langsung ke tim IT dicatat melalui
`admin/tickets/create`. Admin memilih user pemilik tiket, sehingga `created_by`
tetap diisi user tersebut dan tiket muncul di halaman "Tiket Saya" miliknya.
Prioritas boleh langsung diisi atau dikosongkan. Input admin **tidak**
mengirim notifikasi Telegram karena Admin sendiri yang mencatat, sehingga
`notification_logs` tidak dibuat. Logika transaksi (nomor tiket, riwayat,
aktivitas, log notifikasi opsional) dipusatkan di `App\Services\TicketCreator`
dan dipakai bersama oleh jalur User dan Admin. Aktivitas publik mencatat nama
Admin yang mencatat laporan.

### 12. Lampiran tiket

Lampiran disimpan pada disk `local` di bawah
`storage/app/private/ticket-attachments/{ticket_id}` dan hanya dapat diunduh
melalui route `tickets.attachments.download`, yang memeriksa `TicketPolicy`
lebih dulu. User hanya dapat mengunduh lampiran tiket miliknya; Admin dapat
mengunduh semua. Setiap tiket menerima maksimal 5 berkas berukuran maksimal
5 MB dengan format JPG/JPEG, PNG, PDF, DOC/DOCX, XLS/XLSX, TXT, atau ZIP.
Penyimpanan berkas dilakukan setelah transaksi tiket berhasil, melalui
`TicketCreator`, sehingga baik jalur User maupun input manual Admin memakai
aturan yang sama. Metadata (nama asli, MIME, ukuran, pengunggah) dicatat pada
tabel `ticket_attachments`.

### 13. Rating penyelesaian oleh User

Setelah tiket berstatus `Resolved` atau `Closed`, pemilik tiket dapat memberi
rating 1–5 beserta komentar opsional pada halaman detail tiket. Rating disimpan
satu kali per tiket di `ticket_ratings` dan hanya pemilik tiket yang boleh
mengirimkannya; Admin dapat melihat hasilnya pada halaman detail internal.
Form rating tidak muncul lagi setelah tiket dinilai.

### 14. SLA dan pengingat keterlambatan

Target SLA ditentukan dari prioritas tiket melalui `config/ticketing.php`
dan dapat ditimpa per kategori melalui kolom `sla_response_hours` dan
`sla_resolution_hours` pada master data kategori. Bagian SLA pada detail Admin
menampilkan waktu laporan masuk, waktu selesai, durasi total, dan satu status:
`Dalam SLA`, `Terpenuhi`, atau `Tidak terpenuhi`. Status selesai dihitung dari
durasi laporan hingga selesai; tiket aktif yang belum melewati batas penyelesaian
berstatus `Dalam SLA`. Command
`tickets:send-sla-reminders` berjalan setiap jam, mengirim satu notifikasi
Telegram `ticket.sla_overdue` per tiket aktif yang melewati batas penyelesaian,
lalu mengisi `sla_reminded_at`. Penanda tersebut dikosongkan saat tiket dibuka
kembali agar pengingat baru dapat dikirim.

### 15. Laporan bulanan dan ekspor

`TicketReport::forMonth()` menghasilkan ringkasan tiket bulan berjalan: total
dibuat/selesai/aktif, jumlah per status/kategori/departemen, serta rata-rata waktu
respons (transisi status pertama) dan penyelesaian dalam jam. Dashboard Admin
menampilkan ringkasan bulan berjalan, sedangkan halaman `/admin/reports`
menyediakan pemilihan bulan/tahun, ekspor CSV
(`/admin/reports/export`), dan halaman cetak HTML (`/admin/reports/print`).
Ekspor memakai CSV dan print-friendly HTML agar tidak menambah dependensi
Excel/PDF.

## Asumsi

- Satu akun Admin bersama; tidak ada identitas login individual untuk personel
  IT.
- Format nomor tiket mengikuti contoh PRD `IT-2026-000001`.
- Tiket `Resolved` ditutup otomatis setelah 7 hari, kecuali dikonfigurasi lain
  atau dinonaktifkan; status `Closed` dan `Reopened` tersedia di enum dan skema.
- Tautan Telegram mengarah ke halaman detail tiket Admin.

## Status Implementasi

Sudah tersedia dan diuji:

- Skema 13 tabel ticketing + relasi + seeder.
- Login/logout, role Admin/User, middleware role dan status aktif.
- Policy kepemilikan tiket dan pembatasan aksi internal.
- Dashboard Admin dan User dengan ringkasan status.
- Daftar tiket Admin dengan pencarian serta filter status, prioritas,
  kategori, departemen, dan rentang tanggal; daftar tiket milik User.
- Form pembuatan tiket User (kategori, departemen otomatis dari akun,
  deskripsi, informasi aset,
  lampiran) dengan validasi server-side dan status awal `Open`.
- Halaman detail tiket User (aktivitas publik, ringkasan penyelesaian, dan
  riwayat status) dan detail internal Admin.
- Aksi Admin: ubah prioritas, transisi status tervalidasi, sinkronisasi
  penugasan personel, aktivitas internal/publik, penyelesaian, dan penghapusan
  tiket beserta lampiran serta riwayatnya.
- Input tiket manual oleh Admin atas nama user untuk laporan langsung ke IT.
- CRUD master data (departemen, kategori, personel IT) dan manajemen akun
  User dengan departemen wajib serta aktivasi/nonaktif.
- Notifikasi Telegram saat tiket baru dibuat, prioritas menjadi High/Critical,
  penugasan personel baru, tiket diselesaikan, dan tiket dibuka kembali;
  pesan tersimpan di `notification_logs` dan tautan mengarah ke detail Admin.
- Lampiran tiket privat dengan unduhan terotorisasi dan batas jumlah/ukuran.
- Rating penyelesaian 1–5 beserta komentar dari pemilik tiket.
- SLA per prioritas dengan override kategori, ringkasan SLA Admin, dan
  pengingat Telegram otomatis untuk tiket yang melewati batas penyelesaian.
- Laporan bulanan per status/kategori/departemen, analisis waktu respons dan
  penyelesaian, ekspor CSV, dan halaman cetak.
- Penutupan otomatis tiket `Resolved` setelah grace period, dijadwalkan harian.
- Retry notifikasi gagal otomatis setiap jam dan halaman Admin Log Notifikasi.
- Backup database MySQL/SQLite dengan rotasi snapshot dan panduan restore.
- Halaman error global 403/404/419/429/500/503.
- Konfirmasi aksi penting dan toast kegagalan jaringan/server.
- Antarmuka tiket dan autentikasi berbahasa Indonesia.
- Pengujian: role, kepemilikan tiket, filter admin, seeder, nomor tiket,
  pembuatan tiket, lampiran, detail User vs Admin, kebocoran data internal,
  siklus status penuh, penugasan, aktivitas, penyelesaian, penutupan otomatis,
  kegagalan Telegram, notifikasi multi-event, retry, backup, halaman error,
  monitor notifikasi, input tiket oleh Admin, rating, SLA, laporan bulanan, dan
  manajemen master data/user.

Belum diimplementasikan (tahap berikutnya):

- Deployment production dan pengujian server.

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
php artisan backup:database
```
