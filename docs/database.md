# Struktur Database

Semua tabel memakai foreign key dan index sesuai kebutuhan query. Migration
dapat dijalankan ulang dengan `php artisan migrate:fresh --seed`.

## Tabel

### `users`

| Kolom               | Tipe             | Catatan                              |
| ------------------- | ---------------- | ------------------------------------ |
| `id`                | bigint           | PK                                   |
| `name`              | string           |                                      |
| `email`             | string           | unik                                 |
| `role`              | string           | `admin` atau `user`, index           |
| `department_id`     | FK `departments` | nullable, null on delete             |
| `is_active`         | boolean          | default true                         |
| `invited_at`        | timestamp        | nullable, waktu undangan dikirim     |
| `password_set_at`   | timestamp        | nullable; kosong = Menunggu aktivasi |
| `invitation_token`  | string(64)       | nullable, hash SHA-256 token undangan |
| `password`          | string           | hash Laravel                         |
| `email_verified_at` | timestamp        | tidak dipakai (verifikasi dimatikan) |
| timestamps          |                  |                                      |

### `departments`

`id`, `name` (unik), timestamps.

### `locations`

`id`, `name` (unik), `description` nullable, timestamps.
Tabel legacy untuk mempertahankan relasi lokasi pada tiket lama; lokasi tidak
lagi dikelola sebagai master data atau digunakan pada tiket baru.

### `categories`

`id`, `name` (unik), `description` nullable, `is_active`,
`sla_response_hours` nullable, `sla_resolution_hours` nullable, timestamps.
Nilai SLA pada kategori menimpa target default per prioritas.

### `it_personnel`

`id`, `name`, `is_active`, timestamps. Bukan tabel akun login.

### `tickets`

| Kolom                      | Tipe             | Catatan                                                       |
| -------------------------- | ---------------- | ------------------------------------------------------------- |
| `id`                       | bigint           | PK                                                            |
| `ticket_number`            | string           | **unik**, format `IT-YYYY-NNNNNN`                             |
| `created_by`               | FK `users`       | restrict on delete                                            |
| `category_id`              | FK `categories`  | restrict on delete                                            |
| `department_id`            | FK `departments` | nullable untuk tiket lama, restrict on delete                 |
| `location_id`              | FK `locations`   | nullable, legacy untuk mempertahankan data tiket lama         |
| `location_text`            | string(100)      | nullable, lokasi teks bebas untuk tiket baru                  |
| `title`                    | string           |                                                               |
| `description`              | text             |                                                               |
| `asset_information`        | text             | nullable                                                      |
| `priority`                 | string           | `low`, `medium`, `high`, `critical`, index                    |
| `status`                   | string           | `open`, `in_progress`, `pending`, `resolved`, `closed`, index |
| `started_at`               | timestamp        | nullable, waktu mulai pengerjaan                              |
| `resolved_at`, `closed_at` | timestamp        | nullable                                                      |
| `sla_reminded_at`          | timestamp        | nullable, legacy penanda pengingat SLA                        |
| `created_at`               | timestamp        | index                                                         |

### `ticket_assignments` (dihapus)

Tabel penugasan PIC per tiket sudah dihapus melalui migration. Tim IT menentukan
sendiri siapa yang bekerja di luar aplikasi; personel hanya dicatat saat
penyelesaian tiket. Data lama tidak dipertahankan karena tabel tidak lagi
digunakan.

### `ticket_activities`

`id`, `ticket_id` (FK, cascade), `it_personnel_id` (FK, nullable),
`activity_type`, `visibility` (`internal`/`public`, index), `description`,
timestamps. Index `(ticket_id, visibility)`.

### `ticket_resolutions`

`id`, `ticket_id` (FK, cascade), `resolved_by` (FK `it_personnel`),
`resolution_notes`, `resolved_at`, timestamps. Satu tiket menyimpan riwayat
resolusinya.

### `ticket_status_histories`

`id`, `ticket_id` (FK, cascade), `old_status` nullable, `new_status`,
`changed_by` (FK `users`), `note` nullable, timestamps.

### `ticket_attachments`

`id`, `ticket_id` (FK, cascade), `user_id` (FK pengunggah, restrict), `path`
privat di disk `local`, `original_name`, `mime_type`, `size`, timestamps.
Index `(ticket_id, created_at)`. Unduhan melalui otorisasi policy tiket.

### `ticket_ratings`

`id`, `ticket_id` (FK unik, cascade), `user_id` (FK, restrict), `rating`
(1–5), `comment` nullable, timestamps. Satu rating per tiket, hanya oleh
pemilik tiket setelah tiket `Resolved` atau `Closed`.

### `notification_logs`

`id`, `ticket_id` (FK, nullable), `channel`, `event_type`, `destination`,
`message`, `status` (`pending`/`sent`/`failed`, index), `response` nullable,
`sent_at` nullable, timestamps.

## Relasi Eloquent

```
User        hasMany Ticket (created_by), belongsTo Department
Department  hasMany User, Ticket
Location    hasMany Ticket (legacy)
Category    hasMany Ticket
ItPersonnel hasMany TicketActivity, TicketResolution
Ticket      belongsTo User(creator), Category, Department, Location (legacy)
            hasMany Activity, Resolution, StatusHistory
```

## Catatan

- Nomor tiket dibuat oleh `TicketNumberGenerator` di dalam transaction.
  Unique index `ticket_number` menjadi pengaman terakhir terhadap duplikasi.
- Tiket baru mengisi `department_id` dari dropdown (bawaan dari departemen akun
  pembuat) dan menyimpan lokasi teks bebas pada `location_text`. Tiket lama
  tetap menyimpan `location_id`.
- Penghapusan tiket oleh Admin bersifat permanen: lampiran, rating, aktivitas,
  resolusi, riwayat status, dan seluruh log notifikasi tiket tersebut ikut
  terhapus.
- Lingkungan pengembangan memakai MySQL 8.4; test suite memakai SQLite
  `:memory:`. Skema tetap kompatibel dengan keduanya.
