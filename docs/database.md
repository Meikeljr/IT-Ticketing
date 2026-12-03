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
| `password`          | string           | hash Laravel                         |
| `email_verified_at` | timestamp        | tidak dipakai (verifikasi dimatikan) |
| timestamps          |                  |                                      |

### `departments`

`id`, `name` (unik), timestamps.

### `locations`

`id`, `name` (unik), `description` nullable, timestamps.

### `categories`

`id`, `name` (unik), `description` nullable, `is_active`, timestamps.

### `it_personnel`

`id`, `name`, `is_active`, timestamps. Bukan tabel akun login.

### `tickets`

| Kolom                      | Tipe            | Catatan                                                                   |
| -------------------------- | --------------- | ------------------------------------------------------------------------- |
| `id`                       | bigint          | PK                                                                        |
| `ticket_number`            | string          | **unik**, format `IT-YYYY-NNNNNN`                                         |
| `created_by`               | FK `users`      | restrict on delete                                                        |
| `category_id`              | FK `categories` | restrict on delete                                                        |
| `location_id`              | FK `locations`  | nullable, null on delete                                                  |
| `title`                    | string          |                                                                           |
| `description`              | text            |                                                                           |
| `asset_information`        | text            | nullable                                                                  |
| `priority`                 | string          | `low`, `medium`, `high`, `critical`, index                                |
| `status`                   | string          | `open`, `in_progress`, `pending`, `resolved`, `closed`, `reopened`, index |
| `resolved_at`, `closed_at` | timestamp       | nullable                                                                  |
| `created_at`               | timestamp       | index                                                                     |

### `ticket_assignments`

`id`, `ticket_id` (FK, cascade), `it_personnel_id` (FK, restrict),
`assigned_at`, `unassigned_at` nullable, timestamps.
Index `(ticket_id, unassigned_at)`. Pelepasan penugasan mengisi
`unassigned_at`, bukan menghapus baris.

### `ticket_activities`

`id`, `ticket_id` (FK, cascade), `it_personnel_id` (FK, nullable),
`activity_type`, `visibility` (`internal`/`public`, index), `description`,
timestamps. Index `(ticket_id, visibility)`.

### `ticket_resolutions`

`id`, `ticket_id` (FK, cascade), `resolved_by` (FK `it_personnel`),
`resolution_notes`, `resolved_at`, timestamps. Satu tiket dapat memiliki
beberapa resolusi (riwayat saat tiket dibuka kembali).

### `ticket_status_histories`

`id`, `ticket_id` (FK, cascade), `old_status` nullable, `new_status`,
`changed_by` (FK `users`), `note` nullable, timestamps.

### `notification_logs`

`id`, `ticket_id` (FK, nullable), `channel`, `event_type`, `destination`,
`message`, `status` (`pending`/`sent`/`failed`, index), `response` nullable,
`sent_at` nullable, timestamps.

## Relasi Eloquent

```
User        hasMany Ticket (created_by), belongsTo Department
Department  hasMany User
Location    hasMany Ticket
Category    hasMany Ticket
ItPersonnel hasMany TicketAssignment, TicketActivity, TicketResolution
Ticket      belongsTo User(creator), Category, Location
            hasMany Assignment, Activity, Resolution, StatusHistory
```

## Catatan

- Nomor tiket dibuat oleh `TicketNumberGenerator` di dalam transaction.
  Unique index `ticket_number` menjadi pengaman terakhir terhadap duplikasi.
- Tabel `ticket_attachments` belum dibuat karena lampiran berada di luar MVP.
- MySQL belum dikonfigurasi pada lingkungan pengembangan; skema dirancang
  kompatibel dengan MySQL dan SQLite.
