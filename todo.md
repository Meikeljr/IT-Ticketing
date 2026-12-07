# TODO

## Internal IT Ticketing System

Daftar pekerjaan implementasi berdasarkan PRD. Tandai `[x]` setelah
pekerjaan benar-benar selesai dan diuji.

**Stack:** PHP Laravel + MySQL\
**Role:** Admin (satu akun bersama) dan User\
**Prinsip:** User melaporkan dan memantau; seluruh penugasan serta
pembagian kerja dilakukan internal oleh Admin/Tim IT.

---

## 0. Persiapan Proyek

- [x] Tentukan versi Laravel stabil yang akan digunakan. (Laravel 13.45, PHP 8.5)
- [x] Tentukan lingkungan pengembangan (Linux, PHP 8.5, Composer 2.8, Node.js 26).
- [ ] Tentukan target deployment (server perusahaan/VPS/lokal).
- [x] Siapkan repository Git.
- [x] Buat proyek Laravel. (sudah tersedia dan diverifikasi)
- [x] Konfigurasi `.env` untuk MySQL. (MySQL 8.4 lokal, database `ticketing_it`)
- [x] Buat database MySQL. (database dan user aplikasi sudah dibuat)
- [x] Jalankan migration awal Laravel. (SQLite, lalu MySQL 8.4)
- [x] Siapkan Tailwind CSS dan frontend. (React/Inertia; lihat `docs/development-notes.md`)
- [x] Buat layout utama dan desain responsif.
- [x] Buat halaman error/empty state yang konsisten. (empty state tabel sudah ada; halaman error 403/404/419/429/500/503 sudah ada)

## 1. Desain Database dan Model

- [x] Buat migration `departments`.
- [x] Buat migration `locations`.
- [x] Buat migration `categories`.
- [x] Buat migration/penyesuaian `users` dengan role `admin` dan `user`.
- [x] Buat migration `it_personnel`.
- [x] Buat migration `tickets`.
- [x] Tambahkan `department_id` pada `tickets`; diisi otomatis dari departemen pembuat tiket.
- [x] Buat migration `ticket_assignments`.
- [x] Buat migration `ticket_activities`.
- [x] Buat migration `ticket_resolutions`.
- [x] Buat migration `ticket_status_histories`.
- [x] Buat migration `notification_logs`.
- [x] Buat migration `ticket_attachments`. (maks. 5 berkas per tiket, 5 MB per berkas)
- [x] Tambahkan foreign key dan index yang diperlukan.
- [x] Tambahkan unique constraint untuk `ticket_number`.
- [x] Buat model dan relasi Eloquent.
- [x] Buat seeder untuk satu akun Admin bersama.
- [x] Buat seeder untuk tiga personel IT.
- [x] Buat seeder kategori dan departemen contoh. (data lokasi tidak lagi di-seed)
- [x] Uji migration fresh dan seeding. (SQLite dan MySQL 8.4)

## 2. Autentikasi dan Hak Akses

- [x] Implementasikan login dan logout.
- [x] Implementasikan role `admin` dan `user`.
- [x] Pastikan hanya satu akun Admin bersama yang digunakan pada versi awal.
- [x] Buat middleware/policy untuk route Admin.
- [x] Buat policy agar User hanya dapat mengakses tiket miliknya.
- [x] Batasi User agar tidak dapat mengubah status tiket.
- [x] Batasi User agar tidak dapat membaca data penugasan.
- [x] Batasi User agar hanya dapat membaca aktivitas `public`.
- [x] Buat manajemen akun User oleh Admin.
- [x] Wajibkan departemen pada akun User.
- [x] Implementasikan aktivasi/nonaktif akun.
- [x] Uji akses langsung melalui URL dan request HTTP, bukan hanya tampilan UI.
- [x] Pastikan password di-hash dan validasi login aman.

## 3. Master Data Admin

- [x] Buat CRUD departemen.
- [x] Buat CRUD lokasi. (kemudian dihapus dari master data; tabel `locations` dipertahankan hanya untuk data tiket lama)
- [x] Buat CRUD kategori masalah.
- [x] Buat CRUD personel IT.
- [x] Pastikan data personel IT bukan akun login.
- [x] Validasi agar data master yang tidak aktif tidak dipilih pada tiket baru.
- [x] Buat halaman daftar dan form master data.
- [x] Uji tambah, ubah, nonaktifkan, dan validasi data.

## 4. Modul Tiket untuk User

- [x] Buat halaman dashboard User.
- [x] Buat halaman daftar tiket milik User.
- [x] Buat form pembuatan tiket.
- [x] Tambahkan field kategori.
- [x] Tambahkan field judul. (diisi otomatis dari ringkasan deskripsi; field judul dihapus dari form User)
- [x] Tambahkan field deskripsi.
- [x] Tambahkan field lokasi/unit kerja. (diganti departemen otomatis dari akun User; lokasi tidak lagi dipilih pada form)
- [x] Tambahkan field informasi perangkat/aset (opsional).
- [x] Tambahkan validasi server-side.
- [x] Buat generator nomor tiket unik, misalnya `IT-YYYY-000001`.
- [x] Simpan pembuat tiket dan waktu pembuatan secara otomatis.
- [x] Set status awal menjadi `Open`.
- [x] Buat halaman detail tiket User.
- [x] Tampilkan nomor tiket, laporan, status, dan riwayat publik.
- [x] Tampilkan ringkasan penyelesaian yang bersifat publik.
- [x] Pastikan PIC, jumlah personel, assignment, dan catatan internal tidak tampil.
- [x] Uji bahwa User tidak bisa melihat tiket User lain.

## 5. Dashboard dan Modul Tiket Admin

- [x] Buat dashboard Admin.
- [x] Tampilkan ringkasan jumlah tiket berdasarkan status.
- [x] Buat daftar seluruh tiket.
- [x] Buat halaman detail tiket Admin.
- [x] Buat input tiket manual oleh Admin untuk laporan langsung ke IT. (atas nama user terpilih, prioritas opsional, tanpa notifikasi Telegram)
- [x] Tambahkan pencarian nomor tiket/judul.
- [x] Tambahkan filter status.
- [x] Tambahkan filter prioritas.
- [x] Tambahkan filter kategori.
- [x] Tambahkan filter departemen. (menggantikan filter lokasi)
- [x] Izinkan Admin menghapus tiket yang salah dibuat secara permanen, termasuk lampiran dan riwayatnya.
- [x] Tambahkan filter rentang tanggal.
- [x] Buat aksi perubahan prioritas.
- [x] Buat aksi perubahan status.
- [x] Validasi transisi status yang diperbolehkan.
- [x] Simpan setiap perubahan status ke `ticket_status_histories`.
- [x] Tampilkan riwayat status pada detail tiket.
- [x] Uji filter, pencarian, dan pagination.

## 6. Penugasan Internal Tim IT

- [x] Buat komponen penugasan personel pada halaman Admin.
- [x] Tampilkan daftar tiga personel IT aktif.
- [x] Izinkan Admin memilih satu atau beberapa personel.
- [x] Simpan penugasan ke `ticket_assignments`.
- [x] Simpan waktu penugasan.
- [x] Dukung pelepasan/perubahan penugasan tanpa menghilangkan riwayat.
- [x] Tampilkan penugasan hanya pada halaman Admin.
- [x] Pastikan data assignment tidak disertakan pada response User.
- [x] Uji satu tiket dengan satu personel.
- [x] Uji satu tiket dengan beberapa personel.
- [x] Uji perubahan penugasan dan riwayatnya.

## 7. Aktivitas, Catatan, dan Pembaruan

- [x] Buat form tambah aktivitas untuk Admin.
- [x] Tambahkan pilihan visibilitas `internal` atau `public`.
- [x] Tambahkan pilihan personel IT yang dinyatakan melakukan aktivitas.
- [x] Simpan aktivitas ke `ticket_activities`.
- [x] Tampilkan seluruh aktivitas pada halaman Admin.
- [x] Tampilkan hanya aktivitas `public` pada halaman User.
- [x] Beri penanda visual yang jelas untuk catatan internal.
- [x] Validasi agar User tidak dapat mengirim atau mengubah catatan internal.
- [x] Uji kebocoran catatan internal melalui endpoint, query, dan tampilan.

## 8. Penyelesaian dan Penutupan Tiket

- [x] Buat form penyelesaian tiket untuk Admin.
- [x] Wajibkan ringkasan penyelesaian.
- [x] Catat personel IT yang dinyatakan menyelesaikan tiket.
- [x] Simpan waktu penyelesaian.
- [x] Simpan record ke `ticket_resolutions`.
- [x] Ubah status tiket menjadi `Resolved`.
- [x] Tampilkan ringkasan penyelesaian publik kepada User.
- [x] Tentukan dan implementasikan kebijakan penutupan tiket. (Resolved ditutup otomatis setelah 7 hari; dapat diatur via `TICKETING_AUTO_CLOSE_DAYS`, 0 = manual)
- [x] Implementasikan status `Closed`.
- [x] Implementasikan pembukaan kembali `Reopened`.
- [x] Pastikan penyelesaian sebelumnya tetap tersimpan saat tiket dibuka kembali.
- [x] Uji alur Open → In Progress → Pending → In Progress → Resolved → Closed.
- [x] Uji alur Reopened.

## 9. Integrasi Telegram Bot

- [x] Buat Telegram Bot melalui BotFather.
- [x] Tambahkan bot ke grup Telegram IT.
- [x] Dapatkan dan verifikasi `chat_id` grup.
- [x] Simpan `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_CHAT_ID` di `.env`.
- [x] Buat konfigurasi Telegram di `config/services.php`.
- [x] Buat service untuk mengirim pesan Telegram.
- [x] Buat job/queue untuk pengiriman notifikasi.
- [x] Kirim notifikasi ketika tiket baru dibuat.
- [x] Sertakan nomor tiket, judul, kategori, departemen, dan waktu.
- [x] Sertakan tautan tiket Admin jika aplikasi dapat diakses dari jaringan tujuan.
- [x] Catat hasil pengiriman ke `notification_logs`.
- [x] Tangani kegagalan API dan sediakan mekanisme retry.
- [x] Pastikan tiket tetap tersimpan meskipun Telegram gagal.
- [x] Uji bot pada grup sebenarnya. (log `notification_logs` #1 berstatus `sent`)
- [x] Tahap lanjutan: notifikasi prioritas High/Critical, assignment, Resolved, dan Reopened. (`TicketEventNotifier`)
- [x] Pastikan informasi internal hanya dikirim ke grup/kanal internal.

## 10. Antarmuka dan Pengalaman Pengguna

- [x] Buat navigasi berbeda untuk Admin dan User.
- [x] Buat badge status dan prioritas.
- [x] Buat tampilan timeline aktivitas.
- [x] Buat konfirmasi sebelum aksi penting.
- [x] Buat notifikasi sukses dan gagal. (toast sukses aksi tiket + toast gagal jaringan/server)
- [x] Buat tampilan loading dan empty state.
- [x] Pastikan form nyaman digunakan di ponsel.
- [x] Pastikan tabel dapat digunakan di layar kecil.
- [x] Periksa konsistensi bahasa dan istilah aplikasi. (halaman tiket dan auth sudah Indonesia)
- [x] Pastikan informasi internal tidak muncul pada komponen User.

## 11. Pengujian

### Pengujian User

- [x] User dapat login/logout.
- [x] User dapat membuat tiket.
- [x] Nomor tiket dibuat otomatis dan unik. (generator dan unique index diuji)
- [x] User dapat melihat tiket miliknya.
- [x] User tidak dapat melihat tiket milik orang lain.
- [x] User dapat melihat status dan pembaruan publik.
- [x] User tidak dapat melihat PIC/personel/assignment.
- [x] User tidak dapat melihat catatan internal.
- [x] User tidak dapat mengubah status.

### Pengujian Admin

- [x] Admin dapat melihat seluruh tiket.
- [x] Admin dapat mengubah prioritas dan status.
- [x] Admin dapat menugaskan satu atau beberapa personel.
- [x] Admin dapat mencatat aktivitas internal dan publik.
- [x] Admin dapat mencatat personel penyelesai.
- [x] Admin dapat melihat riwayat tiket.
- [x] Admin dapat mengelola akun User dan master data.

### Pengujian Keamanan dan Integrasi

- [x] Uji akses tanpa login.
- [x] Uji akses User ke route Admin.
- [x] Uji manipulasi ID tiket pada URL/request. (policy kepemilikan diuji)
- [x] Uji kebocoran field internal pada JSON/API. (props Inertia User diuji)
- [x] Uji validasi input. (termasuk validasi lampiran: tipe, ukuran, dan jumlah berkas)
- [x] Uji kegagalan Telegram.
- [x] Uji queue worker dan retry. (retry diuji; worker belum dijalankan di server)
- [x] Uji backup dan restore database. (command `backup:database` untuk SQLite/MySQL + panduan restore di README)

## 12. Deployment dan Operasional

- [ ] Siapkan server dan domain/subdomain internal.
- [ ] Pasang versi PHP dan ekstensi yang sesuai dengan Laravel.
- [ ] Pasang Composer dan konfigurasi web server.
- [ ] Buat database dan user MySQL khusus aplikasi.
- [ ] Deploy source code melalui Git atau metode yang disepakati.
- [ ] Atur `.env` production dengan aman.
- [ ] Jalankan `php artisan key:generate` hanya saat instalasi awal jika `APP_KEY` belum tersedia.
- [ ] Jalankan migration production dengan prosedur backup terlebih dahulu.
- [ ] Jalankan optimasi/cache konfigurasi Laravel sesuai kebutuhan.
- [ ] Atur permission folder `storage` dan `bootstrap/cache`.
- [ ] Konfigurasikan HTTPS jika aplikasi diakses melalui jaringan yang mendukung.
- [ ] Jalankan queue worker sebagai service/process manager.
- [ ] Konfigurasikan Laravel Scheduler jika digunakan.
- [ ] Uji login, pembuatan tiket, akses role, dan Telegram di server.
- [ ] Buat jadwal backup database.
- [ ] Dokumentasikan prosedur restore dan pemeliharaan.

## 13. Fitur Pengembangan Berikutnya

- [x] Lampiran gambar/dokumen pada laporan. (disimpan privat; unduhan melalui otorisasi tiket)
- [x] Konfirmasi atau rating penyelesaian oleh User. (rating 1–5 + komentar, satu kali per tiket)
- [x] SLA berdasarkan kategori/prioritas. (target respons & penyelesaian per prioritas, override per kategori)
- [x] Pengingat tiket yang terlalu lama terbuka. (`tickets:send-sla-reminders`, sekali per tiket)
- [x] Dashboard statistik bulanan. (ringkasan bulan berjalan + halaman laporan)
- [x] Laporan jumlah tiket per kategori/departemen/status.
- [x] Analisis waktu respons dan waktu penyelesaian. (rata-rata jam per periode)
- [x] Ekspor laporan ke Excel/PDF. (CSV + halaman cetak HTML tanpa dependensi baru)
- [x] Riwayat notifikasi yang lebih lengkap. (monitor `/admin/notifications`, multi-event, retry per baris)

---

## Urutan Prioritas Implementasi

---

Tahap Fokus Hasil yang diharapkan

---

1 Setup, database, Aplikasi dapat
autentikasi, role dijalankan dan akses
terpisah
2 Master data dan User dapat membuat dan
pembuatan tiket melihat tiket
3 Dashboard Admin dan Admin dapat mengelola
status tiket
4 Penugasan dan aktivitas Tim IT dapat mengatur
internal/publik pekerjaan tanpa membuka
detail internal ke User
5 Penyelesaian dan Tiket dapat
riwayat diselesaikan dan
ditelusuri
6 Telegram Grup IT menerima
notifikasi tiket baru
7 Pengujian keamanan dan Aplikasi siap digunakan
deployment secara internal
-----------------------------------------------------------------------

## Catatan Implementasi Penting

- Jangan membuat role ketiga untuk personel IT pada versi awal.
- Jangan membuat pilihan PIC pada form User.
- Jangan menampilkan jumlah personel yang ditugaskan kepada User.
- Pisahkan data aktivitas internal dan publik pada level
  query/resource serta policy.
- Satu akun Admin bersama tidak memberikan identitas audit individual.
  Field personel IT yang dipilih pada aktivitas/penyelesaian hanya
  mencatat personel yang dinyatakan melakukan pekerjaan.
- Jangan menandai TODO selesai sebelum implementasi dan pengujian
  terkait benar-benar dilakukan.
