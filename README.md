# Internal IT Ticketing System

Aplikasi web internal untuk pelaporan kendala IT dan pengelolaan tiket oleh tim IT.
Dokumen kebutuhan ada di `prd.md`, checklist pengembangan di `todo.md`.

## Stack

| Komponen    | Versi / Pilihan                                                               |
| ----------- | ----------------------------------------------------------------------------- |
| PHP         | 8.5                                                                           |
| Laravel     | 13.45                                                                         |
| Database    | MySQL 8.4 (pengembangan dan deployment); test suite memakai SQLite `:memory:` |
| Frontend    | React 19 + Inertia v3 + TypeScript + Tailwind CSS v4                          |
| Autentikasi | Laravel Fortify (login/logout, reset password)                                |
| Testing     | Pest                                                                          |

> Catatan: PRD v2.6 menetapkan React 19 + Inertia v3 sebagai stack aktual.
> Keputusan arsitektur frontend didokumentasikan di
> `docs/development-notes.md`.

## Instalasi

Siapkan database MySQL terlebih dahulu (lihat bagian **Database**), lalu:

```bash
composer install
cp .env.example .env
# sesuaikan DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Jalankan server pengembangan:

```bash
composer run dev
```

atau secara terpisah:

```bash
php artisan serve
npm run dev
```

## Akun Awal

Seeder membuat **satu akun Admin bersama** dan **tiga data personel IT**
(personel bukan akun login).

| Peran | Email                  | Password   |
| ----- | ---------------------- | ---------- |
| Admin | `admin@ticketing.test` | `password` |

Ubah kredensial melalui variabel `.env` berikut sebelum menjalankan seeder:

```dotenv
TICKETING_ADMIN_NAME="IT Administrator"
TICKETING_ADMIN_EMAIL=admin@ticketing.test
TICKETING_ADMIN_PASSWORD=
```

Jika `TICKETING_ADMIN_PASSWORD` kosong, nilai default `password` digunakan.
Ganti password setelah login pertama. Untuk mengatur ulang password akun Admin
bersama, jalankan command interaktif berikut (minimal 14 karakter):

```bash
php artisan admin:password
```

## Undangan Akun dan Reset Password

Akun User hanya dibuat oleh Admin melalui **Kelola User → Tambah User**. Admin
mengisi nama, email, dan departemen; Admin tidak mengisi atau melihat password
User.

- Akun baru berstatus **Menunggu aktivasi** dan tidak dapat login.
- Sistem mengirim email undangan berisi tautan atur password yang berlaku 7 hari
  dan hanya dapat dipakai satu kali.
- Setelah password diatur, status akun menjadi **Aktif**.
- Untuk akun yang belum aktivasi, Admin dapat memilih **Kirim ulang tautan**.
- Untuk akun aktif, Admin dapat memilih **Kirim** tautan reset password (berlaku
  60 menit).
- Jika pengiriman email gagal, akun tetap tersimpan dan Admin melihat pesan
  kegagalan untuk mencoba lagi.

Email dikirim melalui SMTP cPanel. Isi variabel `MAIL_*` di `.env` dengan kotak
surat pengirim khusus (misalnya `no-reply@` domain perusahaan).

## Database

Aplikasi memakai MySQL. Buat database dan user khusus aplikasi (root MySQL
Ubuntu biasanya memakai `auth_socket`, sehingga perlu `sudo mysql`):

```sql
CREATE DATABASE ticketing_it
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER 'ticketing'@'localhost' IDENTIFIED BY 'password-kuat';
CREATE USER 'ticketing'@'127.0.0.1' IDENTIFIED BY 'password-kuat';

GRANT ALL PRIVILEGES ON ticketing_it.* TO 'ticketing'@'localhost';
GRANT ALL PRIVILEGES ON ticketing_it.* TO 'ticketing'@'127.0.0.1';

FLUSH PRIVILEGES;
```

Sesuaikan `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ticketing_it
DB_USERNAME=ticketing
DB_PASSWORD="password-kuat"
DB_TIMEZONE=+08:00
```

Lalu jalankan `php artisan migrate --seed`. Test suite tetap memakai SQLite
`:memory:` melalui `phpunit.xml`, sehingga tidak membutuhkan database MySQL
terpisah.

## Notifikasi Telegram

Isi variabel berikut agar notifikasi tiket baru dikirim ke grup IT:

```dotenv
TELEGRAM_BOT_TOKEN=...
TELEGRAM_CHAT_ID=...
```

Pengiriman dilakukan oleh job antrean `SendTelegramTicketNotification`.
Notifikasi hanya dikirim saat tiket baru dibuat oleh User. Perubahan
prioritas, penugasan personel, penyelesaian tiket, dan pengingat SLA tidak
mengirim notifikasi Telegram. Jalankan worker:

```bash
php artisan queue:work
php artisan queue:work --once -v
```

Kegagalan Telegram dicatat pada tabel `notification_logs` dan tidak
menggagalkan penyimpanan tiket. Coba ulang notifikasi gagal dengan:

```bash
php artisan tickets:retry-notifications
```

Retry juga dijadwalkan otomatis setiap jam melalui `routes/console.php`.
Secara default hanya notifikasi yang berumur maksimal 7 hari yang dicoba ulang;
atur dengan `--days` (nilai `0` mencoba semua umur):

```bash
php artisan tickets:retry-notifications --days=3 --limit=25
```

Riwayat pengiriman tersedia di halaman Admin **Log Notifikasi**
(`/admin/notifications`). Halaman ini menampilkan ringkasan status, pesan
notifikasi lengkap, status pengiriman, tombol kirim ulang untuk log gagal, dan
tombol **Hapus Semua Log** untuk membersihkan riwayat lama.

## Backup dan Restore Database

Command `backup:database` membuat snapshot MySQL dengan `mysqldump` dan
menghasilkan `ticketing-YYYYmmdd-HHmmss.sql`. Snapshot disimpan di
`storage/app/backups`:

```bash
php artisan backup:database
```

Opsi yang tersedia:

```bash
php artisan backup:database --keep=7 --path=/path/backup
```

`--keep` membatasi jumlah snapshot terbaru yang disimpan (default 7, `0` =
simpan semua). Backup dijadwalkan otomatis setiap hari pukul 01:00 WITA melalui
`routes/console.php`; pastikan cron `php artisan schedule:run` berjalan di
server.

Untuk memulihkan MySQL, hentikan aplikasi dan worker, lalu impor snapshot:

```bash
php artisan down
mysql -h 127.0.0.1 -u ticketing -p ticketing_it \
    < storage/app/backups/ticketing-YYYYmmdd-HHmmss.sql
php artisan up
php artisan migrate:status
```

Prosedur restore ini sudah diuji pada database pengembangan: snapshot
dipulihkan dengan `mysql`, lalu data dan jumlah baris tabel utama diverifikasi
sama dengan kondisi saat snapshot dibuat.

## Input Tiket oleh Admin

Jika user melapor langsung ke tim IT (tanpa melalui web), Admin dapat mencatat
tiket dari menu **Semua Tiket → Buat Tiket (laporan langsung)** di
`/admin/tickets/create`. Admin memilih user pemilik tiket agar laporan muncul
di halaman "Tiket Saya" milik user tersebut. Prioritas boleh diisi saat itu
atau dikosongkan. Tiket yang diinput Admin tidak mengirim notifikasi Telegram.
Jika terjadi salah input, Admin dapat menghapus tiket dari halaman detail;
penghapusan permanen juga menghapus lampiran, riwayat tiket, dan seluruh log
notifikasi tiket tersebut.

## Ekspor Data Tiket

Menu **Semua Tiket** memiliki tombol **Ekspor Excel** yang mengunduh seluruh
tiket, atau hanya tiket yang cocok dengan filter aktif, sebagai berkas `.xlsx`.
Berkas memuat nomor, judul, deskripsi, pelapor, departemen, kategori, lokasi,
informasi aset, prioritas, status, waktu dibuat/mulai/selesai/ditutup, durasi,
status SLA, personel penyelesai, ringkasan penyelesaian, dan rating.

## Lampiran Tiket

User dan Admin dapat melampirkan maksimal 5 berkas per tiket, masing-masing
maksimal 5 MB, dengan format JPG/JPEG, PNG, PDF, DOC/DOCX, XLS/XLSX, TXT, atau
ZIP. Berkas disimpan privat di `storage/app/private/ticket-attachments` dan
hanya dapat diunduh oleh pemilik tiket atau Admin melalui tautan pada halaman
detail tiket.

## Rating Penyelesaian

Setelah tiket `Resolved` atau `Closed`, pemilik tiket dapat memberi rating 1–5
dan komentar opsional pada halaman detail tiket. Rating hanya dapat dikirim
sekali dan hasilnya terlihat oleh Admin pada detail tiket internal.

## SLA

Bagian SLA pada detail tiket Admin menampilkan waktu laporan masuk, waktu
selesai, durasi total, dan status **Dalam SLA**, **Terpenuhi**, atau
**Tidak terpenuhi**. Status penyelesaian mengikuti prioritas tiket dan dapat
disesuaikan per kategori: tiket selesai dalam batas waktu berstatus
**Terpenuhi**, tiket yang melewati batas berstatus **Tidak terpenuhi**, dan
tiket aktif yang masih dalam batas berstatus **Dalam SLA**. Status ini hanya
ditampilkan di halaman Admin; pengingat keterlambatan tidak dikirim melalui
Telegram.

## Laporan Bulanan

Menu **Laporan** (`/admin/reports`) menampilkan statistik bulan berjalan atau
bulan lain: jumlah tiket dibuat/selesai/aktif, sebaran per status, kategori,
dan departemen, serta rata-rata waktu respons dan penyelesaian. Data yang sama
dirangkum pada dashboard Admin.

- **Ekspor Excel**: `/admin/reports/export?year=2026&month=12`
- **Halaman cetak**: `/admin/reports/print?year=2026&month=12`

Ekspor menghasilkan berkas Excel `.xlsx` dan halaman cetak memakai HTML siap
cetak, sehingga tidak memerlukan dependensi Excel/PDF tambahan.

## Penutupan Tiket Otomatis

Tiket berstatus `Resolved` ditutup otomatis setelah 7 hari. Ubah grace period
melalui `.env`:

```dotenv
TICKETING_AUTO_CLOSE_DAYS=7
```

Nilai `0` mematikan penutupan otomatis (penutupan manual oleh Admin). Command
berikut dijadwalkan harian dan juga dapat dijalankan manual:

```bash
php artisan tickets:close-resolved
```

Pastikan scheduler berjalan di server (`php artisan schedule:work` saat
pengembangan atau cron `schedule:run` di production).

## Pengujian

```bash
php artisan test --compact
vendor/bin/pint --dirty
vendor/bin/phpstan analyse --memory-limit=1G
npm run types:check
```

## Struktur Utama

```
app/Enums/                  Enum status, prioritas, visibilitas, role
app/Models/                 Model Eloquent dan relasi
app/Http/Controllers/       Dashboard, Admin\TicketController, User\TicketController
app/Http/Middleware/        EnsureUserHasRole, EnsureUserIsActive
app/Policies/               TicketPolicy (kepemilikan dan aksi internal)
app/Services/               TicketCreator, TicketSla, TicketReport, TelegramNotifier
app/Jobs/                   SendTelegramTicketNotification
database/migrations/        Skema 13 tabel ticketing
database/seeders/           Admin, personel IT, master data
resources/js/pages/         Halaman admin/ dan user/
tests/Feature/Ticketing/    Pengujian fondasi ticketing
docs/                       Arsitektur, database, catatan pengembangan
```
