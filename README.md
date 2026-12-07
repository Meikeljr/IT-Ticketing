# Internal IT Ticketing System

Aplikasi web internal untuk pelaporan kendala IT dan pengelolaan tiket oleh tim IT.
Dokumen kebutuhan ada di `prd.md`, checklist pengembangan di `todo.md`.

## Stack

| Komponen | Versi / Pilihan |
| --- | --- |
| PHP | 8.5 |
| Laravel | 13.45 |
| Database | SQLite (pengembangan), MySQL (deployment) |
| Frontend | React 19 + Inertia v3 + TypeScript + Tailwind CSS v4 |
| Autentikasi | Laravel Fortify (login/logout, reset password) |
| Testing | Pest |

> Catatan: PRD merekomendasikan Blade, tetapi proyek awal sudah berupa
> Laravel React Starter Kit yang berfungsi penuh. Keputusan mempertahankan
> React/Inertia didokumentasikan di `docs/development-notes.md`.

## Instalasi

```bash
composer install
cp .env.example .env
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

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@ticketing.test` | `password` |

Ubah kredensial melalui variabel `.env` berikut sebelum menjalankan seeder:

```dotenv
TICKETING_ADMIN_NAME="IT Administrator"
TICKETING_ADMIN_EMAIL=admin@ticketing.test
TICKETING_ADMIN_PASSWORD=
```

Jika `TICKETING_ADMIN_PASSWORD` kosong, nilai default `password` digunakan.
Ganti password setelah login pertama.

## Database MySQL

Pengembangan saat ini memakai SQLite agar bisa langsung dijalankan. Untuk
MySQL, ubah `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ticketing_it
DB_USERNAME=ticketing
DB_PASSWORD=secret
```

Lalu jalankan `php artisan migrate --seed`.

## Notifikasi Telegram

Isi variabel berikut agar notifikasi tiket baru dikirim ke grup IT:

```dotenv
TELEGRAM_BOT_TOKEN=...
TELEGRAM_CHAT_ID=...
```

Pengiriman dilakukan oleh job antrean `SendTelegramTicketNotification`.
Notifikasi dikirim saat tiket baru dibuat, prioritas berubah menjadi
High/Critical, personel baru ditugaskan, tiket diselesaikan, tiket dibuka
kembali, dan tiket melewati SLA penyelesaian. Jalankan worker:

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

Riwayat pengiriman dan tombol kirim ulang tersedia di halaman Admin
**Log Notifikasi** (`/admin/notifications`).

## Backup dan Restore Database

SQLite dibackup secara konsisten memakai `VACUUM INTO` (aman meski aplikasi
sedang berjalan). Snapshot disimpan di `storage/app/backups`:

```bash
php artisan backup:database
```

Opsi yang tersedia:

```bash
php artisan backup:database --keep=7 --path=/path/backup
```

`--keep` membatasi jumlah snapshot terbaru yang disimpan (default 7, `0` =
simpan semua). Untuk memulihkan, hentikan aplikasi dan worker, lalu ganti file
database aktif dengan snapshot:

```bash
php artisan down
cp storage/app/backups/ticketing-YYYYmmdd-HHmmss.sqlite database/database.sqlite
php artisan up
php artisan migrate:status
```

## Input Tiket oleh Admin

Jika user melapor langsung ke tim IT (tanpa melalui web), Admin dapat mencatat
tiket dari menu **Semua Tiket → Buat Tiket (laporan langsung)** di
`/admin/tickets/create`. Admin memilih user pemilik tiket agar laporan muncul
di halaman "Tiket Saya" milik user tersebut. Prioritas boleh diisi saat itu
atau dikosongkan. Tiket yang diinput Admin tidak mengirim notifikasi Telegram.
Jika terjadi salah input, Admin dapat menghapus tiket dari halaman detail;
penghapusan permanen juga menghapus lampiran dan riwayat tiket serta membatalkan
notifikasi yang belum terkirim.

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

## SLA dan Pengingat Keterlambatan

Bagian SLA pada detail tiket Admin menampilkan waktu laporan masuk, waktu
selesai, durasi total, dan status **Dalam SLA**, **Terpenuhi**, atau
**Tidak terpenuhi**. Status penyelesaian mengikuti prioritas tiket dan dapat
disesuaikan per kategori: tiket selesai dalam batas waktu berstatus
**Terpenuhi**, tiket yang melewati batas berstatus **Tidak terpenuhi**, dan
tiket aktif yang masih dalam batas berstatus **Dalam SLA**. Command berikut
dijadwalkan setiap jam untuk mengirim satu pengingat Telegram per tiket aktif
yang melewati SLA penyelesaian:

```bash
php artisan tickets:send-sla-remindersx
```

Pengingat tidak dikirim ulang sampai tiket dibuka kembali (`Reopened`).

## Laporan Bulanan

Menu **Laporan** (`/admin/reports`) menampilkan statistik bulan berjalan atau
bulan lain: jumlah tiket dibuat/selesai/aktif, sebaran per status, kategori,
dan departemen, serta rata-rata waktu respons dan penyelesaian. Data yang sama
dirangkum pada dashboard Admin.

- **Ekspor CSV**: `/admin/reports/export?year=2026&month=12`
- **Halaman cetak**: `/admin/reports/print?year=2026&month=12`

Ekspor memakai CSV dan HTML siap cetak sehingga tidak memerlukan dependensi
Excel/PDF tambahan.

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
app/Services/               TicketCreator, TicketEventNotifier, TicketSla, TicketReport, TelegramNotifier
app/Jobs/                   SendTelegramTicketNotification
database/migrations/        Skema 13 tabel ticketing
database/seeders/           Admin, personel IT, master data
resources/js/pages/         Halaman admin/ dan user/
tests/Feature/Ticketing/    Pengujian fondasi ticketing
docs/                       Arsitektur, database, catatan pengembangan
```
