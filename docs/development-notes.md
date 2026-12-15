# Catatan Pengembangan

## Keputusan Teknis

### 1. Frontend React/Inertia

PRD v2.6 menetapkan React 19, Inertia v3, TypeScript, dan Tailwind CSS v4
sebagai stack aktual. Proyek sudah memakai Laravel React Starter Kit dan
seluruh test lulus, sehingga fondasi autentikasi dan layout yang sudah teruji
dipertahankan.

**Keputusan:** React/Inertia dan Tailwind tetap dipakai. Alpine.js tidak
diperlukan karena interaksi ditangani React.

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
- Controller User membentuk query dan props terpisah; identitas personel IT dan
  aktivitas internal tidak pernah dimuat.

### 5. Notifikasi Telegram

- Hanya tiket baru yang memicu notifikasi Telegram; perubahan status,
  prioritas, penugasan, penyelesaian, dan pengingat SLA tidak mengirim pesan.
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

Aksi penting di halaman Admin (status, prioritas, penyelesaian, dan
penghapusan tiket) memakai konfirmasi sebelum dikirim. Penghapusan tiket
bersifat permanen, termasuk lampiran, riwayat, dan seluruh log notifikasi tiket
tersebut. Kegagalan jaringan dan error server ditampilkan melalui
`useFlashToast`.

### 8. Retry notifikasi otomatis dan monitor Admin

Pengiriman ulang notifikasi gagal dijadwalkan setiap jam melalui
`tickets:retry-notifications`. Command hanya mencoba ulang log berumur maksimal
7 hari secara default (opsi `--days`, `0` = semua umur) agar kegagalan
konfigurasi lama tidak diulang tanpa batas. Halaman Admin `Log Notifikasi`
menampilkan ringkasan status, pesan notifikasi lengkap, waktu kirim, pesan
error, dan tombol kirim ulang per baris, sehingga tim IT dapat memantau tanpa
akses terminal. Tombol **Hapus Semua Log** membersihkan seluruh riwayat
notifikasi lama.

### 9. Halaman error global

Halaman error 403, 404, 419, 429, 500, dan 503 dibuat sebagai Blade di
`resources/views/errors` karena error dirender di luar alur Inertia. Satu
layout bersama (`errors/layout.blade.php`) memakai Tailwind yang sudah
di-scan melalui `@source '../views'`. Tombol mengarah ke dashboard untuk user
yang login dan ke halaman masuk untuk tamu.

### 10. Backup database MySQL

`backup:database` membuat snapshot MySQL memakai `mysqldump` (`.sql`).
Snapshot disimpan di `storage/app/backups`, lalu jumlah snapshot terbaru
dibatasi melalui `--keep` (default 7). Kredensial MySQL ditulis ke file
sementara bermode `0600` agar password tidak tampil di process list. Command
dijadwalkan harian pukul 01:00 WITA melalui `routes/console.php`. Prosedur
restore didokumentasikan di README dan sudah diuji pada database pengembangan:
snapshot diimpor dengan `mysql`, lalu data serta jumlah baris tabel utama
diverifikasi sama dengan kondisi saat snapshot dibuat.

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

### 14. SLA

Target SLA ditentukan dari prioritas tiket melalui `config/ticketing.php`
dan dapat ditimpa per kategori melalui kolom `sla_response_hours` dan
`sla_resolution_hours` pada master data kategori. Bagian SLA pada detail Admin
menampilkan waktu laporan masuk, waktu selesai, durasi total, dan satu status:
`Dalam SLA`, `Terpenuhi`, atau `Tidak terpenuhi`. Status selesai dihitung dari
durasi laporan hingga selesai; tiket aktif yang belum melewati batas penyelesaian
berstatus `Dalam SLA`. Pengingat keterlambatan tidak dikirim melalui Telegram;
informasi SLA hanya ditampilkan pada halaman detail tiket Admin.

### 15. Laporan bulanan dan ekspor

`TicketReport::forMonth()` menghasilkan ringkasan tiket bulan berjalan: total
dibuat/selesai/aktif, jumlah per status/kategori/departemen, serta rata-rata waktu
respons (transisi status pertama) dan penyelesaian dalam jam. Dashboard Admin
menampilkan ringkasan bulan berjalan, sedangkan halaman `/admin/reports`
menyediakan pemilihan bulan/tahun, ekspor Excel
(`/admin/reports/export`), dan halaman cetak HTML (`/admin/reports/print`).
Ekspor menghasilkan berkas Excel `.xlsx` dan print-friendly HTML agar tidak
menambah dependensi Excel/PDF; berkas `.xlsx` disusun dengan `ZipArchive`
bawaan PHP.

### 16. Ekspor data tiket

Halaman `/admin/tickets` menyediakan tombol **Ekspor Excel** yang mengunduh
seluruh tiket atau tiket yang cocok dengan filter aktif (status, prioritas,
kategori, departemen, rentang tanggal, dan pencarian). `TicketExcelExporter`
memakai `TicketSla::summary()` untuk durasi dan status SLA, lalu menulis satu
baris per tiket berisi data pelapor, klasifikasi, waktu, penyelesaian, dan
rating. Penghapusan tiket juga menghapus seluruh log notifikasi yang terkait.

### 17. Undangan akun dan pengerasan keamanan akses

- Admin membuat akun User tanpa password. Aplikasi menyimpan password acak yang
  tidak diberikan kepada siapa pun, menandai `password_set_at = null`
  (**Menunggu aktivasi**), lalu mengirim tautan atur password.
- Token undangan berupa string acak 64 karakter; yang disimpan di
  `users.invitation_token` hanya hash SHA-256. Tautan berlaku 7 hari dan tidak
  berlaku lagi setelah password diatur atau saat Admin mengirim ulang tautan.
- Status akun diturunkan dari `password_set_at` dan `is_active`: Menunggu
  aktivasi, Aktif, atau Nonaktif. Login ditolak untuk akun yang belum aktivasi
  atau nonaktif melalui `Fortify::authenticateUsing`.
- Reset password memakai password broker Laravel (token ter-hash, 60 menit).
  Admin dapat mengirim tautan reset untuk akun yang sudah aktif.
- Rate limit: login 5 percobaan/menit per email+IP, reset password dan kirim
  ulang undangan 3 permintaan/jam per email+IP.
- Password minimal 10 karakter untuk User; command `admin:password` mewajibkan
  minimal 14 karakter untuk akun Admin.
- `ForceHttps` mengalihkan HTTP ke HTTPS saat `APP_FORCE_HTTPS` aktif (default
  production). `SecurityHeaders` menambahkan `X-Frame-Options`,
  `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, dan HSTS
  pada permintaan HTTPS.
- Percobaan login gagal dicatat di log aplikasi tanpa menyertakan password.
- Cookie sesi memakai `HttpOnly`, `SameSite=Lax`, dan otomatis `Secure` saat
  `APP_ENV=production`.

## Asumsi

- Satu akun Admin bersama; tidak ada identitas login individual untuk personel
  IT.
- Format nomor tiket mengikuti contoh PRD `IT-2026-000001`.
- Tiket `Resolved` ditutup otomatis setelah 7 hari, kecuali dikonfigurasi lain
  atau dinonaktifkan; status `Closed` tersedia di enum dan skema.
- Tautan Telegram mengarah ke halaman detail tiket Admin.

## Status Implementasi

Sudah tersedia dan diuji:

- Skema tabel ticketing + relasi + seeder.
- Login/logout, role Admin/User, middleware role dan status aktif.
- Policy kepemilikan tiket dan pembatasan aksi internal.
- Dashboard Admin dan User dengan ringkasan status.
- Daftar tiket Admin dengan pencarian (termasuk lokasi) serta filter status,
  prioritas, kategori, departemen, dan rentang tanggal; daftar tiket milik
  User.
- Form pembuatan tiket User dengan dropdown enam departemen (bawaan dari akun)
  berdampingan dengan lokasi teks bebas, kategori, prioritas opsional,
  deskripsi, informasi aset, dan lampiran.
- Halaman detail tiket User (lokasi, aktivitas publik, ringkasan penyelesaian,
  dan riwayat status) dan detail internal Admin (termasuk durasi dan status
  SLA).
- Aksi Admin: ubah prioritas, transisi status tervalidasi, aktivitas
  internal/publik, penyelesaian, dan penghapusan tiket beserta lampiran,
  riwayat, serta seluruh log notifikasinya.
- Input tiket manual oleh Admin atas nama user, termasuk tanggal lapor, waktu
  mulai, waktu selesai, ringkasan penyelesaian, dan personel penyelesai.
- Ekspor Excel seluruh tiket atau tiket sesuai filter aktif dari halaman
  **Semua Tiket**.
- CRUD master data (departemen, kategori, personel IT) dan manajemen akun
  User dengan departemen wajib, undangan email, aktivasi, kirim ulang tautan,
  reset password, serta aktivasi/nonaktif.
- Notifikasi Telegram hanya saat tiket baru dibuat oleh User; pesan tersimpan
  di `notification_logs` dan tautan mengarah ke detail Admin.
- Lampiran tiket privat dengan unduhan terotorisasi dan batas jumlah/ukuran.
- Rating penyelesaian 1–5 beserta komentar dari pemilik tiket.
- SLA per prioritas dengan override kategori, dihitung dari waktu mulai, serta
  ringkasan durasi dan status SLA Admin.
- Laporan bulanan per status/kategori/departemen dengan filter bulan/tahun dan
  rentang tanggal, KPI SLA Compliance, grafik donut kategori, rekap durasi per
  kategori, ekspor Excel, dan halaman cetak.
- Zona waktu WITA (`Asia/Makassar`, MySQL `+08:00`) pada aplikasi, scheduler,
  dan tampilan waktu.
- Penutupan otomatis tiket `Resolved` setelah grace period, dijadwalkan harian.
- Retry notifikasi gagal otomatis setiap jam dan halaman Admin Log Notifikasi
  dengan ringkasan status, detail pesan, serta aksi hapus semua log.
- Backup database MySQL dengan rotasi snapshot, jadwal harian, dan panduan
  restore yang sudah diuji.
- Undangan akun User melalui email, aktivasi password, kirim ulang tautan,
  reset password, serta rate limit login/reset/undangan.
- Pengerasan keamanan: password minimal 10/14 karakter, HTTPS+HSTS, header
  keamanan, cookie sesi aman, pencatatan login gagal, dan penolakan akun
  Menunggu aktivasi/Nonaktif.
- Halaman error global 403/404/419/429/500/503.
- Konfirmasi aksi penting dan toast kegagalan jaringan/server.
- Antarmuka tiket dan autentikasi berbahasa Indonesia.
- Pengujian: role, kepemilikan tiket, filter admin, seeder, nomor tiket,
  pembuatan tiket, lampiran, detail User vs Admin, kebocoran data internal,
  siklus status penuh, aktivitas, penyelesaian, penutupan otomatis,
  kegagalan Telegram, notifikasi tiket baru, retry, backup, halaman error,
  monitor notifikasi, input tiket oleh Admin, rating, SLA, laporan bulanan,
  ekspor data tiket, dan manajemen master data/user.

Belum diimplementasikan (tahap berikutnya):

- Deployment production dan pengujian server.
- Pengisian kredensial SMTP cPanel dan uji kirim email undangan/reset password
  di staging/production.
- Migrasi test suite ke MySQL (database test terpisah).
- Pembatasan area `/admin/*` ke IP kantor atau VPN di web server.
- Keputusan kotak surat akun User bersama dan jejak audit log.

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
