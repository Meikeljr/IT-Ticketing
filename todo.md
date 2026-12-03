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

-   [ ] Tentukan versi Laravel stabil yang akan digunakan.
-   [ ] Tentukan lingkungan pengembangan (Windows/Ubuntu, PHP, Composer,
    Node.js).
-   [ ] Tentukan target deployment (server perusahaan/VPS/lokal).
-   [ ] Siapkan repository Git.
-   [ ] Buat proyek Laravel.
-   [ ] Konfigurasi `.env` untuk MySQL.
-   [ ] Buat database MySQL.
-   [ ] Jalankan migration awal Laravel.
-   [ ] Siapkan Tailwind CSS dan frontend Blade.
-   [ ] Buat layout utama dan desain responsif.
-   [ ] Buat halaman error/empty state yang konsisten.

## 1. Desain Database dan Model

-   [ ] Buat migration `departments`.
-   [ ] Buat migration `locations`.
-   [ ] Buat migration `categories`.
-   [ ] Buat migration/penyesuaian `users` dengan role `admin` dan
    `user`.
-   [ ] Buat migration `it_personnel`.
-   [ ] Buat migration `tickets`.
-   [ ] Buat migration `ticket_assignments`.
-   [ ] Buat migration `ticket_activities`.
-   [ ] Buat migration `ticket_resolutions`.
-   [ ] Buat migration `ticket_status_histories`.
-   [ ] Buat migration `notification_logs`.
-   [ ] Buat migration `ticket_attachments` jika lampiran masuk MVP.
-   [ ] Tambahkan foreign key dan index yang diperlukan.
-   [ ] Tambahkan unique constraint untuk `ticket_number`.
-   [ ] Buat model dan relasi Eloquent.
-   [ ] Buat seeder untuk satu akun Admin bersama.
-   [ ] Buat seeder untuk tiga personel IT.
-   [ ] Buat seeder kategori, lokasi, dan departemen contoh.
-   [ ] Uji migration fresh dan seeding.

## 2. Autentikasi dan Hak Akses

-   [ ] Implementasikan login dan logout.
-   [ ] Implementasikan role `admin` dan `user`.
-   [ ] Pastikan hanya satu akun Admin bersama yang digunakan pada versi
    awal.
-   [ ] Buat middleware/policy untuk route Admin.
-   [ ] Buat policy agar User hanya dapat mengakses tiket miliknya.
-   [ ] Batasi User agar tidak dapat mengubah status tiket.
-   [ ] Batasi User agar tidak dapat membaca data penugasan.
-   [ ] Batasi User agar hanya dapat membaca aktivitas `public`.
-   [ ] Buat manajemen akun User oleh Admin.
-   [ ] Implementasikan aktivasi/nonaktif akun.
-   [ ] Uji akses langsung melalui URL dan request HTTP, bukan hanya
    tampilan UI.
-   [ ] Pastikan password di-hash dan validasi login aman.

## 3. Master Data Admin

-   [ ] Buat CRUD departemen.
-   [ ] Buat CRUD lokasi.
-   [ ] Buat CRUD kategori masalah.
-   [ ] Buat CRUD personel IT.
-   [ ] Pastikan data personel IT bukan akun login.
-   [ ] Validasi agar data master yang tidak aktif tidak dipilih pada
    tiket baru.
-   [ ] Buat halaman daftar dan form master data.
-   [ ] Uji tambah, ubah, nonaktifkan, dan validasi data.

## 4. Modul Tiket untuk User

-   [ ] Buat halaman dashboard User.
-   [ ] Buat halaman daftar tiket milik User.
-   [ ] Buat form pembuatan tiket.
-   [ ] Tambahkan field kategori.
-   [ ] Tambahkan field judul.
-   [ ] Tambahkan field deskripsi.
-   [ ] Tambahkan field lokasi/unit kerja.
-   [ ] Tambahkan field informasi perangkat/aset (opsional).
-   [ ] Tambahkan validasi server-side.
-   [ ] Buat generator nomor tiket unik, misalnya `IT-YYYY-000001`.
-   [ ] Simpan pembuat tiket dan waktu pembuatan secara otomatis.
-   [ ] Set status awal menjadi `Open`.
-   [ ] Buat halaman detail tiket User.
-   [ ] Tampilkan nomor tiket, laporan, status, dan riwayat publik.
-   [ ] Tampilkan ringkasan penyelesaian yang bersifat publik.
-   [ ] Pastikan PIC, jumlah personel, assignment, dan catatan internal
    tidak tampil.
-   [ ] Uji bahwa User tidak bisa melihat tiket User lain.

## 5. Dashboard dan Modul Tiket Admin

-   [ ] Buat dashboard Admin.
-   [ ] Tampilkan ringkasan jumlah tiket berdasarkan status.
-   [ ] Buat daftar seluruh tiket.
-   [ ] Buat halaman detail tiket Admin.
-   [ ] Tambahkan pencarian nomor tiket/judul.
-   [ ] Tambahkan filter status.
-   [ ] Tambahkan filter prioritas.
-   [ ] Tambahkan filter kategori.
-   [ ] Tambahkan filter lokasi.
-   [ ] Tambahkan filter rentang tanggal.
-   [ ] Buat aksi perubahan prioritas.
-   [ ] Buat aksi perubahan status.
-   [ ] Validasi transisi status yang diperbolehkan.
-   [ ] Simpan setiap perubahan status ke `ticket_status_histories`.
-   [ ] Tampilkan riwayat status pada detail tiket.
-   [ ] Uji filter, pencarian, pagination, dan perubahan status.

## 6. Penugasan Internal Tim IT

-   [ ] Buat komponen penugasan personel pada halaman Admin.
-   [ ] Tampilkan daftar tiga personel IT aktif.
-   [ ] Izinkan Admin memilih satu atau beberapa personel.
-   [ ] Simpan penugasan ke `ticket_assignments`.
-   [ ] Simpan waktu penugasan.
-   [ ] Dukung pelepasan/perubahan penugasan tanpa menghilangkan
    riwayat.
-   [ ] Tampilkan penugasan hanya pada halaman Admin.
-   [ ] Pastikan data assignment tidak disertakan pada response User.
-   [ ] Uji satu tiket dengan satu personel.
-   [ ] Uji satu tiket dengan beberapa personel.
-   [ ] Uji perubahan penugasan dan riwayatnya.

## 7. Aktivitas, Catatan, dan Pembaruan

-   [ ] Buat form tambah aktivitas untuk Admin.
-   [ ] Tambahkan pilihan visibilitas `internal` atau `public`.
-   [ ] Tambahkan pilihan personel IT yang dinyatakan melakukan
    aktivitas.
-   [ ] Simpan aktivitas ke `ticket_activities`.
-   [ ] Tampilkan seluruh aktivitas pada halaman Admin.
-   [ ] Tampilkan hanya aktivitas `public` pada halaman User.
-   [ ] Beri penanda visual yang jelas untuk catatan internal.
-   [ ] Validasi agar User tidak dapat mengirim atau mengubah catatan
    internal.
-   [ ] Uji kebocoran catatan internal melalui endpoint, query, dan
    tampilan.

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
-   [ ] Pastikan penyelesaian sebelumnya tetap tersimpan saat tiket
    dibuka kembali.
-   [ ] Uji alur Open → In Progress → Pending → In Progress → Resolved →
    Closed.
-   [ ] Uji alur Reopened.

## 9. Integrasi Telegram Bot

-   [ ] Buat Telegram Bot melalui BotFather.
-   [ ] Tambahkan bot ke grup Telegram IT.
-   [ ] Dapatkan dan verifikasi `chat_id` grup.
-   [ ] Simpan `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_CHAT_ID` di `.env`.
-   [ ] Buat konfigurasi Telegram di `config/services.php`.
-   [ ] Buat service untuk mengirim pesan Telegram.
-   [ ] Buat job/queue untuk pengiriman notifikasi.
-   [ ] Kirim notifikasi ketika tiket baru dibuat.
-   [ ] Sertakan nomor tiket, judul, kategori, lokasi, dan waktu.
-   [ ] Sertakan tautan tiket Admin jika aplikasi dapat diakses dari
    jaringan tujuan.
-   [ ] Catat hasil pengiriman ke `notification_logs`.
-   [ ] Tangani kegagalan API dan sediakan mekanisme retry.
-   [ ] Pastikan tiket tetap tersimpan meskipun Telegram gagal.
-   [ ] Uji bot pada grup sebenarnya.
-   [ ] Tahap lanjutan: notifikasi prioritas High/Critical, assignment,
    Resolved, dan Reopened.
-   [ ] Pastikan informasi internal hanya dikirim ke grup/kanal
    internal.

## 10. Antarmuka dan Pengalaman Pengguna

-   [ ] Buat navigasi berbeda untuk Admin dan User.
-   [ ] Buat badge status dan prioritas.
-   [ ] Buat tampilan timeline aktivitas.
-   [ ] Buat konfirmasi sebelum aksi penting.
-   [ ] Buat notifikasi sukses dan gagal.
-   [ ] Buat tampilan loading dan empty state.
-   [ ] Pastikan form nyaman digunakan di ponsel.
-   [ ] Pastikan tabel dapat digunakan di layar kecil.
-   [ ] Periksa konsistensi bahasa dan istilah aplikasi.
-   [ ] Pastikan informasi internal tidak muncul pada komponen User.

## 11. Pengujian

### Pengujian User

-   [ ] User dapat login/logout.
-   [ ] User dapat membuat tiket.
-   [ ] Nomor tiket dibuat otomatis dan unik.
-   [ ] User dapat melihat tiket miliknya.
-   [ ] User tidak dapat melihat tiket milik orang lain.
-   [ ] User dapat melihat status dan pembaruan publik.
-   [ ] User tidak dapat melihat PIC/personel/assignment.
-   [ ] User tidak dapat melihat catatan internal.
-   [ ] User tidak dapat mengubah status.

### Pengujian Admin

-   [ ] Admin dapat melihat seluruh tiket.
-   [ ] Admin dapat mengubah prioritas dan status.
-   [ ] Admin dapat menugaskan satu atau beberapa personel.
-   [ ] Admin dapat mencatat aktivitas internal dan publik.
-   [ ] Admin dapat mencatat personel penyelesai.
-   [ ] Admin dapat melihat riwayat tiket.
-   [ ] Admin dapat mengelola akun User dan master data.

### Pengujian Keamanan dan Integrasi

-   [ ] Uji akses tanpa login.
-   [ ] Uji akses User ke route Admin.
-   [ ] Uji manipulasi ID tiket pada URL/request.
-   [ ] Uji kebocoran field internal pada JSON/API.
-   [ ] Uji validasi input dan upload file jika tersedia.
-   [ ] Uji kegagalan Telegram.
-   [ ] Uji queue worker dan retry.
-   [ ] Uji backup dan restore database.

## 12. Deployment dan Operasional

-   [ ] Siapkan server dan domain/subdomain internal.
-   [ ] Pasang versi PHP dan ekstensi yang sesuai dengan Laravel.
-   [ ] Pasang Composer dan konfigurasi web server.
-   [ ] Buat database dan user MySQL khusus aplikasi.
-   [ ] Deploy source code melalui Git atau metode yang disepakati.
-   [ ] Atur `.env` production dengan aman.
-   [ ] Jalankan `php artisan key:generate` hanya saat instalasi awal
    jika APP_KEY belum tersedia.
-   [ ] Jalankan migration production dengan prosedur backup terlebih
    dahulu.
-   [ ] Jalankan optimasi/cache konfigurasi Laravel sesuai kebutuhan.
-   [ ] Atur permission folder `storage` dan `bootstrap/cache`.
-   [ ] Konfigurasikan HTTPS jika aplikasi diakses melalui jaringan yang
    mendukung.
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
