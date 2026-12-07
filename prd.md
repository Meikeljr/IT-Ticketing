# Product Requirements Document (PRD)

## Internal IT Ticketing System

**Status:** Draft\
**Versi:** 1.0\
**Stack utama:** PHP Laravel + MySQL\
**Bahasa aplikasi:** Indonesia\
**Jenis aplikasi:** Web internal perusahaan

------------------------------------------------------------------------

## 1. Ringkasan Produk

Internal IT Ticketing System adalah aplikasi berbasis web untuk membantu
karyawan melaporkan kendala atau permintaan bantuan IT, serta membantu
tim IT mengelola, memprioritaskan, membagikan, dan mendokumentasikan
pekerjaan sampai selesai.

Prinsip utama sistem:

> **User hanya melaporkan masalah dan memantau hasilnya. Seluruh
> penentuan PIC, jumlah personel yang menangani, pembagian tugas, dan
> proses teknis merupakan urusan internal Admin/Tim IT.**

Aplikasi menggunakan satu akun Admin bersama yang dipakai oleh tiga
anggota tim IT. Identitas ketiga personel IT disimpan sebagai data
personel tersendiri, bukan sebagai akun login aplikasi.

## 2. Latar Belakang dan Masalah

Penanganan masalah IT melalui pesan pribadi atau komunikasi informal
dapat menyebabkan: - Laporan tersebar dan sulit ditelusuri. - Riwayat
penanganan tidak terdokumentasi dengan baik. - Prioritas dan status
pekerjaan tidak konsisten. - Sulit mengetahui pekerjaan yang masih
terbuka atau tertunda. - Sulit melihat riwayat penyelesaian dan personel
IT yang dinyatakan menangani pekerjaan. - Karyawan harus berulang kali
menanyakan perkembangan laporan.

Sistem ini memusatkan pelaporan dan pencatatan pekerjaan dalam satu
aplikasi.

## 3. Tujuan Produk

1.  Menyediakan kanal resmi pelaporan masalah IT.
2.  Memberikan nomor tiket unik untuk setiap laporan.
3.  Memungkinkan karyawan memantau status dan hasil tiket.
4.  Membantu Admin mengelola prioritas, penugasan internal, dan proses
    penyelesaian.
5.  Menyimpan riwayat aktivitas dan penyelesaian tiket.
6.  Mengirim notifikasi tiket baru ke grup Telegram IT.
7.  Menyediakan pemisahan informasi internal dan informasi yang boleh
    dilihat karyawan.

### 3.1 Indikator Keberhasilan

-   Setiap laporan yang berhasil dikirim memperoleh nomor tiket unik.
-   User hanya dapat melihat tiket miliknya sendiri.
-   User tidak dapat melihat PIC, jumlah personel, catatan internal,
    atau pembagian pekerjaan IT.
-   Admin dapat menugaskan satu atau beberapa personel IT pada tiket.
-   Riwayat aktivitas dan hasil penyelesaian dapat ditelusuri.
-   Notifikasi Telegram dikirim ketika tiket baru dibuat.
-   Status tiket dan pembaruan yang ditampilkan kepada User konsisten
    dengan data tiket.

## 4. Pengguna dan Hak Akses

Sistem memiliki tepat dua role aplikasi: **Admin** dan **User**.

### 4.1 User

User adalah karyawan yang memiliki akun aplikasi.

User dapat: - Login dan logout. - Membuat tiket/laporan masalah IT. -
Melihat daftar tiket miliknya. - Melihat detail dan nomor tiket
miliknya. - Memantau status tiket. - Melihat pembaruan publik dari tim
IT. - Melihat ringkasan hasil penyelesaian yang dipublikasikan. -
Memberikan konfirmasi atau umpan balik setelah tiket dinyatakan selesai,
jika fitur ini diaktifkan.

User tidak dapat: - Melihat atau memilih PIC. - Menentukan jumlah
personel yang menangani tiket. - Melihat penugasan atau pembagian
pekerjaan internal. - Melihat catatan internal tim IT. - Melihat tiket
milik karyawan lain. - Mengubah status tiket secara langsung. -
Mengakses halaman administrasi.

### 4.2 Admin

Admin adalah satu akun bersama yang digunakan oleh tiga anggota tim IT.

Admin dapat: - Melihat dan mengelola seluruh tiket. - Mengubah prioritas
dan status tiket. - Menghapus tiket yang salah input secara permanen,
termasuk lampiran dan riwayatnya. - Mengelola tiga data personel IT. - Menugaskan satu
atau beberapa personel IT pada tiket. - Mengubah atau menghapus
penugasan sesuai kebijakan. - Mencatat aktivitas troubleshooting. -
Menentukan apakah aktivitas merupakan catatan internal atau pembaruan
publik. - Mencatat personel IT yang dinyatakan melakukan aktivitas atau
menyelesaikan tiket. - Mengisi ringkasan penyelesaian. - Mengelola
kategori, departemen, dan data pendukung. - Melihat riwayat dan
log notifikasi.

**Catatan akuntabilitas:** karena ketiga anggota IT menggunakan satu
akun Admin bersama, sistem tidak dapat membuktikan siapa manusia yang
sedang login. Untuk pencatatan operasional, Admin harus memilih
identitas personel IT yang relevan saat mencatat aktivitas atau
penyelesaian. Identitas tersebut merupakan data yang dinyatakan oleh
pengguna Admin, bukan bukti autentikasi individual.

## 5. Ruang Lingkup

### 5.1 Fitur MVP (Wajib)

1.  Autentikasi login/logout.
2.  Role Admin dan User.
3.  Manajemen akun User oleh Admin.
4.  Master data personel IT (tiga personel).
5.  Master data kategori dan departemen.
6.  Pembuatan tiket oleh User.
7.  Nomor tiket otomatis dan unik.
8.  Daftar dan detail tiket untuk User.
9.  Dashboard dan daftar seluruh tiket untuk Admin.
10. Pengaturan prioritas dan status.
11. Penugasan internal satu atau beberapa personel IT.
12. Log aktivitas/troubleshooting dengan visibilitas internal atau
    publik.
13. Ringkasan penyelesaian.
14. Riwayat perubahan status.
15. Notifikasi Telegram untuk tiket baru.
16. Pembatasan akses berdasarkan role dan kepemilikan tiket.

### 5.2 Fitur Tahap Berikutnya

-   Notifikasi Telegram untuk tiket prioritas tinggi/kritis, penugasan,
    tiket selesai, atau tiket dibuka kembali.
-   Lampiran foto atau dokumen.
-   Konfirmasi penyelesaian oleh User.
-   Laporan statistik dan ekspor Excel/PDF.
-   SLA dan pengingat tiket yang melewati batas waktu.
-   Pencarian dan filter lanjutan.
-   Dashboard analitik waktu penyelesaian dan beban kerja.

### 5.3 Di Luar Ruang Lingkup

-   User memilih PIC atau personel IT.
-   User melihat jumlah personel yang ditugaskan.
-   User membagi pekerjaan kepada personel IT.
-   Akun login terpisah untuk masing-masing personel IT pada versi awal.
-   Sistem remote support atau remote desktop.
-   Sistem inventaris aset IT penuh, kecuali data aset sederhana
    diperlukan untuk konteks tiket.

## 6. Alur Kerja Utama

### 6.1 Pelaporan oleh User

1.  User login.
2.  User membuka halaman Buat Tiket.
3.  User mengisi informasi masalah.
4.  User mengirim laporan.
5.  Sistem membuat nomor tiket dan status awal `Open`.
6.  Sistem menyimpan tiket.
7.  Sistem mengirim notifikasi ke grup Telegram IT.
8.  User melihat tiket pada daftar tiket miliknya.

### 6.2 Penanganan oleh Admin/Tim IT

1.  Admin membuka dashboard tiket.
2.  Admin meninjau laporan, menentukan prioritas, dan mengubah status
    jika diperlukan.
3.  Admin menentukan satu atau beberapa personel IT yang menangani
    tiket.
4.  Admin/Tim IT mencatat aktivitas troubleshooting.
5.  Setiap aktivitas ditandai sebagai catatan internal atau pembaruan
    publik.
6.  Admin memperbarui status sesuai perkembangan.
7.  Setelah masalah selesai, Admin mencatat personel IT yang dinyatakan
    menyelesaikan tiket dan mengisi ringkasan penyelesaian.
8.  Admin mengubah status menjadi `Resolved`.
9.  User melihat status dan ringkasan penyelesaian yang dipublikasikan.
10. Tiket dapat ditutup (`Closed`) setelah konfirmasi User atau sesuai
    kebijakan perusahaan.

### 6.3 Tiket Dibuka Kembali

Jika masalah yang sama muncul kembali atau penyelesaian belum
berhasil: 1. Admin dapat mengubah status menjadi `Reopened`. 2. Tiket
kembali masuk ke daftar pekerjaan aktif. 3. Riwayat penyelesaian
sebelumnya tetap disimpan. 4. Admin dapat memperbarui penugasan dan
aktivitas penanganan.

## 7. Status Tiket

  -----------------------------------------------------------------------
  Status                  Makna                   Terlihat oleh User
  ----------------------- ----------------------- -----------------------
  `Open`                  Laporan baru diterima   Ya
                          dan belum mulai         
                          ditangani               

  `In Progress`           Tim IT sedang menangani Ya
                          laporan                 

  `Pending`               Penanganan menunggu     Ya, dengan penjelasan
                          informasi, komponen,    publik yang sesuai
                          vendor, atau kondisi    
                          lain                    

  `Resolved`              Tim IT menyatakan       Ya
                          masalah telah           
                          diselesaikan            

  `Closed`                Tiket telah ditutup     Ya

  `Reopened`              Tiket yang sebelumnya   Ya
                          selesai dibuka kembali  
  -----------------------------------------------------------------------

Status hanya dapat diubah oleh Admin. User tidak dapat mengubah status
secara langsung.

## 8. Prioritas Tiket

Prioritas ditentukan oleh Admin, bukan User, agar penilaian dan antrean
pekerjaan konsisten.

  Prioritas    Definisi umum
  ------------ -----------------------------------------------------------
  `Low`        Gangguan ringan dengan dampak terbatas
  `Medium`     Kendala yang menghambat sebagian pekerjaan
  `High`       Gangguan signifikan yang berdampak pada pekerjaan penting
  `Critical`   Gangguan besar atau layanan penting berhenti

Form laporan User tidak perlu meminta User menetapkan prioritas. Jika
User menyampaikan tingkat urgensi, informasi tersebut dapat dicatat
sebagai deskripsi tambahan, tetapi prioritas resmi tetap ditentukan
Admin.

## 9. Kebutuhan Fungsional

### FR-01 Autentikasi

-   Sistem menyediakan login dan logout.
-   Password disimpan menggunakan hashing Laravel.
-   Halaman dan aksi dibatasi berdasarkan role.
-   Akun Admin bersama hanya satu akun aktif pada versi awal.
-   Admin dapat mengelola akun User.

### FR-02 Pembuatan Tiket

Form minimal: - Kategori masalah. - Judul laporan. - Deskripsi
masalah. - Departemen pemilik tiket (terisi otomatis dari data user). - Informasi perangkat atau aset
(opsional). - Lampiran (opsional, dapat masuk tahap berikutnya).

Sistem mengisi otomatis: - Nomor tiket. - Pembuat tiket. - Waktu
pembuatan. - Status awal `Open`.

### FR-03 Pengelolaan Tiket Admin

-   Admin dapat melihat seluruh tiket.
-   Admin dapat mencari dan memfilter berdasarkan nomor, status,
    prioritas, kategori, departemen, dan tanggal.
-   Admin dapat mengubah status dan prioritas.
-   Admin dapat menambahkan catatan internal dan pembaruan publik.
-   Admin dapat melihat seluruh riwayat tiket.

### FR-04 Penugasan Internal

-   Admin dapat menugaskan satu atau beberapa personel IT ke tiket.
-   Data penugasan tidak ditampilkan pada halaman User maupun respons
    API User.
-   Penugasan dapat memiliki waktu mulai dan selesai/pelepasan.
-   Penugasan dapat berubah tanpa menghapus riwayat yang diperlukan.

### FR-05 Aktivitas Penanganan

-   Admin dapat menambahkan catatan aktivitas.
-   Aktivitas memiliki visibilitas `internal` atau `public`.
-   Aktivitas dapat mencatat personel IT yang dinyatakan melakukan
    pekerjaan.
-   Catatan internal hanya dapat diakses Admin.
-   Pembaruan publik dapat dilihat User pemilik tiket.

### FR-06 Penyelesaian

-   Admin dapat mencatat ringkasan solusi.
-   Admin memilih personel IT yang dinyatakan menyelesaikan tiket.
-   Sistem mencatat waktu penyelesaian.
-   Ringkasan yang ditampilkan kepada User harus merupakan informasi
    publik.
-   Riwayat penyelesaian sebelumnya tidak dihapus ketika tiket dibuka
    kembali.

### FR-07 Notifikasi Telegram

-   Sistem mengirim pesan ke grup Telegram IT saat tiket baru dibuat.
-   Pesan minimal berisi nomor tiket, judul, kategori, departemen, waktu,
    dan tautan aplikasi jika tersedia.
-   Jangan mengirim password, token, atau informasi rahasia.
-   Penugasan dan catatan internal hanya dikirim ke kanal internal yang
    sesuai.
-   Kegagalan Telegram tidak boleh menggagalkan penyimpanan tiket.
-   Status pengiriman disimpan agar dapat diperiksa dan dicoba ulang.

### FR-08 Pembatasan Data

-   User hanya dapat membaca tiket dengan `created_by` miliknya.
-   User hanya dapat membaca aktivitas dengan visibilitas `public`.
-   User tidak dapat membaca tabel atau data penugasan personel.
-   Semua endpoint harus menerapkan otorisasi di server, bukan hanya
    menyembunyikan elemen UI.
-   Admin dapat membaca seluruh data tiket dan data internal.

## 10. Kebutuhan Non-Fungsional

-   **Keamanan:** validasi input, proteksi CSRF, hashing password,
    otorisasi server-side, pembatasan percobaan login, dan penyimpanan
    secret di environment.
-   **Privasi:** data internal IT tidak boleh bocor ke User melalui
    halaman, API, ekspor, atau notifikasi.
-   **Keandalan:** kegagalan Telegram tidak boleh membatalkan transaksi
    tiket.
-   **Auditabilitas:** perubahan status, aktivitas, penugasan, dan
    penyelesaian memiliki waktu pencatatan.
-   **Kemudahan penggunaan:** antarmuka responsif untuk desktop dan
    ponsel.
-   **Pemeliharaan:** struktur Laravel mengikuti pemisahan controller,
    model, request validation, policy, service, dan job.
-   **Backup:** database MySQL dicadangkan secara berkala sesuai
    kebijakan perusahaan.

## 11. Rancangan Data Awal

Rancangan berikut merupakan baseline dan dapat disesuaikan saat
implementasi.

### 11.1 `users`

-   `id`
-   `name`
-   `username` atau `email` (unik)
-   `password`
-   `role` (`admin` atau `user`)
-   `department_id` (wajib pada pembuatan dan pembaruan akun User)
-   `is_active`
-   `created_at`, `updated_at`

Hanya satu akun Admin bersama yang digunakan pada versi awal.

### 11.2 `departments`

-   `id`
-   `name`
-   `created_at`, `updated_at`

### 11.3 `locations` (legacy)

-   `id`
-   `name`
-   `description` (nullable)
-   `created_at`, `updated_at`

Tabel ini hanya dipertahankan untuk relasi tiket lama; tidak lagi menjadi
master data dan tidak digunakan saat membuat tiket baru.

### 11.4 `categories`

-   `id`
-   `name`
-   `description` (nullable)
-   `is_active`
-   `created_at`, `updated_at`

### 11.5 `it_personnel`

-   `id`
-   `name`
-   `is_active`
-   `created_at`, `updated_at`

Berisi tiga identitas personel IT. Tabel ini bukan tabel akun login.

### 11.6 `tickets`

-   `id`
-   `ticket_number` (unik)
-   `created_by` (FK users)
-   `category_id` (FK categories)
-   `department_id` (FK departments; nullable untuk tiket lama)
-   `location_id` (FK locations, nullable, legacy)
-   `title`
-   `description`
-   `asset_information` (nullable)
-   `priority` (`low`, `medium`, `high`, `critical`)
-   `status`
-   `created_at`, `updated_at`
-   `resolved_at` (nullable)
-   `closed_at` (nullable)

### 11.7 `ticket_assignments`

-   `id`
-   `ticket_id` (FK tickets)
-   `it_personnel_id` (FK it_personnel)
-   `assigned_at`
-   `unassigned_at` (nullable)
-   `created_at`, `updated_at`

Gunakan tabel relasi agar satu tiket dapat ditangani satu atau beberapa
personel.

### 11.8 `ticket_activities`

-   `id`
-   `ticket_id` (FK tickets)
-   `it_personnel_id` (FK it_personnel, nullable)
-   `activity_type`
-   `visibility` (`internal` atau `public`)
-   `description`
-   `created_at`, `updated_at`

`it_personnel_id` adalah identitas personel yang dinyatakan melakukan
aktivitas, bukan identitas akun yang terautentikasi.

### 11.9 `ticket_resolutions`

-   `id`
-   `ticket_id` (FK tickets)
-   `resolved_by` (FK it_personnel)
-   `resolution_notes`
-   `resolved_at`
-   `created_at`, `updated_at`

Jika tiket dapat diselesaikan lebih dari sekali karena dibuka kembali,
simpan riwayat penyelesaian sebagai beberapa record, bukan menimpa
record lama.

### 11.10 `ticket_status_histories`

-   `id`
-   `ticket_id`
-   `old_status`
-   `new_status`
-   `changed_by` (FK users)
-   `note` (nullable)
-   `created_at`

### 11.11 `ticket_attachments` (opsional tahap berikutnya)

-   `id`
-   `ticket_id`
-   `uploaded_by`
-   `file_path`
-   `original_name`
-   `mime_type`
-   `file_size`
-   `visibility`
-   `created_at`

### 11.12 `notification_logs`

-   `id`
-   `ticket_id` (nullable)
-   `channel` (contoh: `telegram`)
-   `event_type`
-   `destination`
-   `message`
-   `status` (`pending`, `sent`, `failed`)
-   `response` (nullable)
-   `sent_at` (nullable)
-   `created_at`, `updated_at`

## 12. Aturan Privasi dan Keamanan Data

1.  Jangan mengirim daftar personel yang ditugaskan ke halaman User.
2.  Jangan mengirim jumlah personel yang menangani tiket ke halaman
    User.
3.  Jangan mengirim catatan `internal` ke User.
4.  Jangan mengandalkan penyembunyian tombol atau kolom di frontend
    sebagai pengamanan.
5.  Gunakan Laravel Policy/Gate atau middleware untuk membatasi akses.
6.  Pisahkan query dan resource/response Admin dari User.
7.  Pastikan file lampiran memiliki pemeriksaan kepemilikan dan
    visibilitas.
8.  Simpan Telegram Bot Token dan konfigurasi rahasia di `.env`.
9.  Jangan mencatat password atau token ke log aplikasi.
10. Batasi akses Admin bersama dan simpan kredensial dengan aman sesuai
    kebijakan perusahaan.

## 13. Rekomendasi Arsitektur Teknis

Arsitektur awal yang disarankan: - Backend: Laravel. - Database:
MySQL. - Frontend: Laravel Blade dengan Tailwind CSS; Alpine.js dapat
digunakan untuk interaksi ringan. - Autentikasi: Laravel authentication
starter kit atau mekanisme autentikasi Laravel yang sesuai versi. -
Notifikasi: Laravel HTTP Client ke Telegram Bot API. - Pengiriman
notifikasi: Laravel Queue agar proses pembuatan tiket tidak menunggu
Telegram. - Scheduler/worker: digunakan untuk menjalankan antrean dan
tugas terjadwal jika dibutuhkan.

Struktur modul: - Authentication - User Management - Master Data -
Ticket Management - Internal Assignment - Ticket Activities - Ticket
Resolution - Notifications - Reports (tahap berikutnya)

## 14. Kriteria Penerimaan Utama

### User

-   [ ] User berhasil membuat tiket dan menerima nomor tiket unik.
-   [ ] User hanya melihat tiket miliknya sendiri.
-   [ ] User dapat melihat status dan pembaruan publik.
-   [ ] User tidak dapat melihat PIC, jumlah personel, penugasan, atau
    catatan internal.
-   [ ] User tidak dapat mengubah status tiket.

### Admin

-   [ ] Admin dapat melihat seluruh tiket.
-   [ ] Admin dapat mengubah status dan prioritas.
-   [ ] Admin dapat menghapus tiket salah input beserta lampiran dan riwayatnya.
-   [ ] Admin dapat menugaskan lebih dari satu personel IT.
-   [ ] Admin dapat menambahkan aktivitas internal dan publik.
-   [ ] Admin dapat mencatat personel yang dinyatakan menyelesaikan
    tiket.
-   [ ] Admin dapat melihat riwayat tiket.

### Telegram

-   [ ] Tiket baru memicu notifikasi ke grup Telegram IT.
-   [ ] Kegagalan Telegram tidak menghapus atau menggagalkan tiket.
-   [ ] Riwayat pengiriman notifikasi dapat diperiksa.

### Keamanan

-   [ ] User tidak dapat mengakses tiket milik User lain dengan
    mengganti ID/URL.
-   [ ] User tidak dapat mengakses endpoint Admin.
-   [ ] Data internal tidak bocor melalui API, halaman, atau ekspor
    User.

## 15. Asumsi dan Keputusan yang Masih Perlu Dikonfirmasi

-   Versi Laravel akan dipilih saat inisialisasi proyek berdasarkan
    versi stabil yang kompatibel dengan server.
-   Lingkungan pengembangan dan target deployment belum ditentukan.
-   Pilihan frontend awal yang direkomendasikan adalah Blade + Tailwind
    CSS.
-   Kebijakan penutupan tiket perlu ditentukan: otomatis setelah
    beberapa waktu, ditutup oleh Admin, atau menunggu konfirmasi User.
-   Format nomor tiket perlu disepakati, misalnya `IT-2026-000001`.
-   Detail field laporan dan master data dapat disesuaikan dengan proses
    perusahaan.
