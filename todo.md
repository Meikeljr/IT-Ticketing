# TODO

## Internal IT Ticketing System

Daftar pekerjaan implementasi berdasarkan PRD. Tandai `[x]` setelah
pekerjaan benar-benar selesai dan diuji.

**Stack:** PHP Laravel + MySQL\
**Role:** Admin (satu akun bersama) dan User\
**Prinsip:** User melaporkan dan memantau; seluruh penugasan serta
pembagian kerja dilakukan internal oleh Admin/Tim IT.

------------------------------------------------------------------------

## 0. Persiapan Proyek

-   [x] Tentukan versi Laravel stabil yang akan digunakan. (Laravel 13.45, PHP 8.5)
-   [x] Tentukan lingkungan pengembangan (Linux, PHP 8.5, Composer 2.8, Node.js 26).
-   [ ] Tentukan target deployment (server perusahaan/VPS/lokal).
-   [x] Siapkan repository Git.
-   [x] Buat proyek Laravel. (sudah tersedia dan diverifikasi)
-   [ ] Konfigurasi `.env` untuk MySQL. (sementara memakai SQLite)
-   [ ] Buat database MySQL.
-   [x] Jalankan migration awal Laravel. (SQLite)
-   [x] Siapkan Tailwind CSS dan frontend. (React/Inertia; lihat `docs/development-notes.md`)
-   [x] Buat layout utama dan desain responsif.
-   [ ] Buat halaman error/empty state yang konsisten. (empty state tabel sudah ada; halaman error global belum)

## 1. Desain Database dan Model

-   [x] Buat migration `departments`.
-   [x] Buat migration `locations`.
-   [x] Buat migration `categories`.
-   [x] Buat migration/penyesuaian `users` dengan role `admin` dan `user`.
-   [x] Buat migration `it_personnel`.
-   [x] Buat migration `tickets`.
-   [x] Buat migration `ticket_assignments`.
-   [x] Buat migration `ticket_activities`.
-   [x] Buat migration `ticket_resolutions`.
-   [x] Buat migration `ticket_status_histories`.
-   [x] Buat migration `notification_logs`.
-   [ ] Buat migration `ticket_attachments` jika lampiran masuk MVP. (ditunda)
-   [x] Tambahkan foreign key dan index yang diperlukan.
-   [x] Tambahkan unique constraint untuk `ticket_number`.
-   [x] Buat model dan relasi Eloquent.
-   [x] Buat seeder untuk satu akun Admin bersama.
-   [x] Buat seeder untuk tiga personel IT.
-   [x] Buat seeder kategori, lokasi, dan departemen contoh.
-   [x] Uji migration fresh dan seeding.

## 2. Autentikasi dan Hak Akses

-   [x] Implementasikan login dan logout.
-   [x] Implementasikan role `admin` dan `user`.
-   [x] Pastikan hanya satu akun Admin bersama yang digunakan pada versi awal.
-   [x] Buat middleware/policy untuk route Admin.
-   [x] Buat policy agar User hanya dapat mengakses tiket miliknya.
-   [x] Batasi User agar tidak dapat mengubah status tiket.
-   [x] Batasi User agar tidak dapat membaca data penugasan.
-   [ ] Batasi User agar hanya dapat membaca aktivitas `public`. (scope tersedia, endpoint belum ada)
-   [ ] Buat manajemen akun User oleh Admin.
-   [ ] Implementasikan aktivasi/nonaktif akun. (penolakan akun nonaktif sudah ada; UI manajemen belum)
-   [x] Uji akses langsung melalui URL dan request HTTP, bukan hanya tampilan UI.
-   [x] Pastikan password di-hash dan validasi login aman.

## 3. Master Data Admin

-   [ ] Buat CRUD departemen.
-   [ ] Buat CRUD lokasi.
-   [ ] Buat CRUD kategori masalah.
-   [ ] Buat CRUD personel IT.
-   [ ] Pastikan data personel IT bukan akun login. (skema dan seeder sudah; CRUD belum)
-   [ ] Validasi agar data master yang tidak aktif tidak dipilih pada tiket baru.
-   [ ] Buat halaman daftar dan form master data.
-   [ ] Uji tambah, ubah, nonaktifkan, dan validasi data.

## 4. Modul Tiket untuk User

-   [x] Buat halaman dashboard User.
-   [x] Buat halaman daftar tiket milik User.
-   [ ] Buat form pembuatan tiket.
-   [ ] Tambahkan field kategori.
-   [ ] Tambahkan field judul.
-   [ ] Tambahkan field deskripsi.
-   [ ] Tambahkan field lokasi/unit kerja.
-   [ ] Tambahkan field informasi perangkat/aset (opsional).
-   [ ] Tambahkan validasi server-side.
-   [x] Buat generator nomor tiket unik, misalnya `IT-YYYY-000001`.
-   [ ] Simpan pembuat tiket dan waktu pembuatan secara otomatis.
-   [ ] Set status awal menjadi `Open`.
-   [ ] Buat halaman detail tiket User.
-   [ ] Tampilkan nomor tiket, laporan, status, dan riwayat publik.
-   [ ] Tampilkan ringkasan penyelesaian yang bersifat publik.
-   [x] Pastikan PIC, jumlah personel, assignment, dan catatan internal tidak tampil.
-   [x] Uji bahwa User tidak bisa melihat tiket User lain.

## 5. Dashboard dan Modul Tiket Admin

-   [x] Buat dashboard Admin.
-   [x] Tampilkan ringkasan jumlah tiket berdasarkan status.
-   [x] Buat daftar seluruh tiket.
-   [ ] Buat halaman detail tiket Admin.
-   [x] Tambahkan pencarian nomor tiket/judul.
-   [x] Tambahkan filter status.
-   [ ] Tambahkan filter prioritas.
-   [ ] Tambahkan filter kategori.
-   [ ] Tambahkan filter lokasi.
-   [ ] Tambahkan filter rentang tanggal.
-   [ ] Buat aksi perubahan prioritas.
-   [ ] Buat aksi perubahan status.
-   [ ] Validasi transisi status yang diperbolehkan.
-   [ ] Simpan setiap perubahan status ke `ticket_status_histories`.
-   [ ] Tampilkan riwayat status pada detail tiket.
-   [x] Uji filter, pencarian, dan pagination.

## 6. Penugasan Internal Tim IT

-   [ ] Buat komponen penugasan personel pada halaman Admin.
-   [ ] Tampilkan daftar tiga personel IT aktif.
-   [ ] Izinkan Admin memilih satu atau beberapa personel.
-   [ ] Simpan penugasan ke `ticket_assignments`.
-   [ ] Simpan waktu penugasan.
-   [ ] Dukung pelepasan/perubahan penugasan tanpa menghilangkan riwayat.
-   [ ] Tampilkan penugasan hanya pada halaman Admin.
-   [ ] Pastikan data assignment tidak disertakan pada response User.
-   [ ] Uji satu tiket dengan satu personel.
-   [ ] Uji satu tiket dengan beberapa personel.
-   [ ] Uji perubahan penugasan dan riwayatnya.

## 7. Aktivitas, Catatan, dan Pembaruan

-   [ ] Buat form tambah aktivitas untuk Admin.
-   [ ] Tambahkan pilihan visibilitas `internal` atau `public`.
-   [ ] Tambahkan pilihan personel IT yang dinyatakan melakukan aktivitas.
-   [ ] Simpan aktivitas ke `ticket_activities`.
-   [ ] Tampilkan seluruh aktivitas pada halaman Admin.
-   [ ] Tampilkan hanya aktivitas `public` pada halaman User.
-   [ ] Beri penanda visual yang jelas untuk catatan internal.
-   [ ] Validasi agar User tidak dapat mengirim atau mengubah catatan internal.
-   [ ] Uji kebocoran catatan internal melalui endpoint, query, dan tampilan.

## 8. Penyelesaian dan Penutupan Tiket

-   [ ] Buat form penyelesaian tiket untuk Admin.
-   [ ] Wajibkan ringkasan penyelesaian.
-   [ ] Catat personel IT yang dinyatakan menyelesaikan tiket.
-   [ ] Simpan waktu penyelesaian.
-   [ ] Simpan record ke `ticket_resolutions`.
-   [ ] Ubah status tiket menjadi `Resolved`.
-   [ ] Tampilkan ringkasan penyelesaian publik kepada User.
-   [ ] Tentukan dan implementasikan kebijakan penutupan tiket.
-   [ ] Implementasikan status `Closed`.
-   [ ] Implementasikan pembukaan kembali `Reopened`.
-   [ ] Pastikan penyelesaian sebelumnya tetap tersimpan saat tiket dibuka kembali.
-   [ ] Uji alur Open → In Progress → Pending → In Progress → Resolved → Closed.
-   [ ] Uji alur Reopened.

## 9. Integrasi Telegram Bot

-   [ ] Buat Telegram Bot melalui BotFather.
-   [ ] Tambahkan bot ke grup Telegram IT.
-   [ ] Dapatkan dan verifikasi `chat_id` grup.
-   [x] Simpan `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_CHAT_ID` di `.env`.
-   [x] Buat konfigurasi Telegram di `config/services.php`.
-   [x] Buat service untuk mengirim pesan Telegram.
-   [x] Buat job/queue untuk pengiriman notifikasi.
-   [ ] Kirim notifikasi ketika tiket baru dibuat. (menunggu modul pembuatan tiket)
-   [x] Sertakan nomor tiket, judul, kategori, lokasi, dan waktu.
-   [x] Sertakan tautan tiket Admin jika aplikasi dapat diakses dari jaringan tujuan.
-   [x] Catat hasil pengiriman ke `notification_logs`.
-   [x] Tangani kegagalan API dan sediakan mekanisme retry.
-   [x] Pastikan tiket tetap tersimpan meskipun Telegram gagal.
-   [ ] Uji bot pada grup sebenarnya.
-   [ ] Tahap lanjutan: notifikasi prioritas High/Critical, assignment, Resolved, dan Reopened.
-   [x] Pastikan informasi internal hanya dikirim ke grup/kanal internal.

## 10. Antarmuka dan Pengalaman Pengguna

-   [x] Buat navigasi berbeda untuk Admin dan User.
-   [x] Buat badge status dan prioritas.
-   [ ] Buat tampilan timeline aktivitas.
-   [ ] Buat konfirmasi sebelum aksi penting.
-   [ ] Buat notifikasi sukses dan gagal. (toast settings sudah ada; aksi tiket belum)
-   [x] Buat tampilan loading dan empty state.
-   [x] Pastikan form nyaman digunakan di ponsel.
-   [x] Pastikan tabel dapat digunakan di layar kecil.
-   [ ] Periksa konsistensi bahasa dan istilah aplikasi. (halaman tiket sudah Indonesia; halaman auth masih Inggris)
-   [x] Pastikan informasi internal tidak muncul pada komponen User.

## 11. Pengujian

### Pengujian User

-   [x] User dapat login/logout.
-   [ ] User dapat membuat tiket.
-   [x] Nomor tiket dibuat otomatis dan unik. (generator dan unique index diuji)
-   [x] User dapat melihat tiket miliknya.
-   [x] User tidak dapat melihat tiket milik orang lain.
-   [ ] User dapat melihat status dan pembaruan publik. (status sudah; pembaruan publik belum)
-   [x] User tidak dapat melihat PIC/personel/assignment.
-   [ ] User tidak dapat melihat catatan internal. (belum ada endpoint aktivitas)
-   [x] User tidak dapat mengubah status.

### Pengujian Admin

-   [x] Admin dapat melihat seluruh tiket.
-   [ ] Admin dapat mengubah prioritas dan status.
-   [ ] Admin dapat menugaskan satu atau beberapa personel.
-   [ ] Admin dapat mencatat aktivitas internal dan publik.
-   [ ] Admin dapat mencatat personel penyelesai.
-   [ ] Admin dapat melihat riwayat tiket.
-   [ ] Admin dapat mengelola akun User dan master data.

### Pengujian Keamanan dan Integrasi

-   [x] Uji akses tanpa login.
-   [x] Uji akses User ke route Admin.
-   [x] Uji manipulasi ID tiket pada URL/request. (policy kepemilikan diuji)
-   [x] Uji kebocoran field internal pada JSON/API. (props Inertia User diuji)
-   [ ] Uji validasi input dan upload file jika tersedia.
-   [x] Uji kegagalan Telegram.
-   [x] Uji queue worker dan retry. (retry diuji; worker belum dijalankan di server)
-   [ ] Uji backup dan restore database.

## 12. Deployment dan Operasional

-   [ ] Siapkan server dan domain/subdomain internal.
-   [ ] Pasang versi PHP dan ekstensi yang sesuai dengan Laravel.
-   [ ] Pasang Composer dan konfigurasi web server.
-   [ ] Buat database dan user MySQL khusus aplikasi.
-   [ ] Deploy source code melalui Git atau metode yang disepakati.
-   [ ] Atur `.env` production dengan aman.
-   [ ] Jalankan `php artisan key:generate` hanya saat instalasi awal jika `APP_KEY` belum tersedia.
-   [ ] Jalankan migration production dengan prosedur backup terlebih dahulu.
-   [ ] Jalankan optimasi/cache konfigurasi Laravel sesuai kebutuhan.
-   [ ] Atur permission folder `storage` dan `bootstrap/cache`.
-   [ ] Konfigurasikan HTTPS jika aplikasi diakses melalui jaringan yang mendukung.
-   [ ] Jalankan queue worker sebagai service/process manager.
-   [ ] Konfigurasikan Laravel Scheduler jika digunakan.
-   [ ] Uji login, pembuatan tiket, akses role, dan Telegram di server.
-   [ ] Buat jadwal backup database.
-   [ ] Dokumentasikan prosedur restore dan pemeliharaan.

## 13. Fitur Pengembangan Berikutnya

-   [ ] Lampiran gambar/dokumen pada laporan.
-   [ ] Konfirmasi atau rating penyelesaian oleh User.
-   [ ] SLA berdasarkan kategori/prioritas.
-   [ ] Pengingat tiket yang terlalu lama terbuka.
-   [ ] Dashboard statistik bulanan.
-   [ ] Laporan jumlah tiket per kategori/lokasi/status.
-   [ ] Analisis waktu respons dan waktu penyelesaian.
-   [ ] Ekspor laporan ke Excel/PDF.
-   [ ] Riwayat notifikasi yang lebih lengkap.

------------------------------------------------------------------------

## Urutan Prioritas Implementasi

  -----------------------------------------------------------------------
  Tahap                   Fokus                   Hasil yang diharapkan
  ----------------------- ----------------------- -----------------------
  1                       Setup, database,        Aplikasi dapat
                          autentikasi, role       dijalankan dan akses
                                                  terpisah
  2                       Master data dan         User dapat membuat dan
                          pembuatan tiket         melihat tiket
  3                       Dashboard Admin dan     Admin dapat mengelola
                          status                  tiket
  4                       Penugasan dan aktivitas Tim IT dapat mengatur
                          internal/publik         pekerjaan tanpa membuka
                                                  detail internal ke User
  5                       Penyelesaian dan        Tiket dapat
                          riwayat                 diselesaikan dan
                                                  ditelusuri
  6                       Telegram                Grup IT menerima
                                                  notifikasi tiket baru
  7                       Pengujian keamanan dan  Aplikasi siap digunakan
                          deployment              secara internal
  -----------------------------------------------------------------------

## Catatan Implementasi Penting

-   Jangan membuat role ketiga untuk personel IT pada versi awal.
-   Jangan membuat pilihan PIC pada form User.
-   Jangan menampilkan jumlah personel yang ditugaskan kepada User.
-   Pisahkan data aktivitas internal dan publik pada level
    query/resource serta policy.
-   Satu akun Admin bersama tidak memberikan identitas audit individual.
    Field personel IT yang dipilih pada aktivitas/penyelesaian hanya
    mencatat personel yang dinyatakan melakukan pekerjaan.
-   Jangan menandai TODO selesai sebelum implementasi dan pengujian
    terkait benar-benar dilakukan.
