# Arsitektur Aplikasi

## Ringkasan

Aplikasi adalah monolith Laravel dengan Inertia.js sebagai jembatan antara
routing Laravel dan halaman React. Tidak ada API terpisah pada tahap fondasi;
semua data dikirim sebagai props Inertia yang dibentuk di controller.

## Pembagian Peran

- **Admin** — satu akun bersama untuk tiga anggota tim IT. Dapat melihat semua
  tiket dan seluruh data internal.
- **User** — karyawan. Hanya dapat melihat tiket miliknya dan pembaruan publik.

Personel IT (`it_personnel`) adalah data personel, bukan akun login. Identitas
personel pada aktivitas/penyelesaian adalah data yang dinyatakan oleh Admin,
bukan bukti autentikasi individual.

## Lapisan Aplikasi

| Lapisan    | Lokasi                                  | Tanggung jawab                       |
| ---------- | --------------------------------------- | ------------------------------------ |
| Routing    | `routes/web.php`, `routes/settings.php` | Pemisahan route user dan admin       |
| Middleware | `app/Http/Middleware`                   | `role:admin`, `active`               |
| Controller | `app/Http/Controllers`                  | Input HTTP, otorisasi, props Inertia |
| Policy     | `app/Policies/TicketPolicy.php`         | Kepemilikan tiket dan aksi internal  |
| Service    | `app/Services`                          | Nomor tiket dan klien Telegram       |
| Job        | `app/Jobs`                              | Pengiriman notifikasi asinkron       |
| Model      | `app/Models`                            | Relasi, cast enum, scope             |
| Presentasi | `resources/js/pages`                    | Halaman admin dan user terpisah      |

## Alur Otorisasi

1. Route admin memakai middleware `auth`, `active`, dan `role:admin`.
2. `TicketPolicy::view()` mengizinkan Admin atau pemilik tiket
   (`tickets.created_by`).
3. `TicketPolicy` menolak User untuk `updateStatus`, `assign`,
   `addActivity`, dan `resolve`.
4. Controller User tidak pernah memuat relasi `assignments`, `activities`
   internal, atau `resolutions` internal. Pemisahan dilakukan di query dan
   pembentukan props, bukan dengan menyembunyikan elemen UI.

## Alur Tiket (target)

```
User membuat tiket
  -> validasi StoreTicketRequest
  -> DB transaction: nomor tiket + tiket + status history
  -> notification_logs (pending)
  -> commit
  -> dispatch SendTelegramTicketNotification (queue)
       -> sukses: status sent
       -> gagal : status failed, tiket tetap tersimpan
```

Alur pembuatan tiket dan halaman detail tiket (User dan Admin) sudah
diimplementasikan dan diuji. Service nomor tiket, skema, policy, dan job
notifikasi saling terhubung pada alur di atas.

## Notifikasi Telegram

- Konfigurasi: `config/services.php` → `services.telegram.*` dari `.env`.
- Hanya event `ticket.created` yang dikirim; perubahan status, prioritas,
  penugasan, penyelesaian, dan pengingat SLA tidak membuat log notifikasi.
- Service: `TelegramNotifier` memakai HTTP client dengan timeout.
- Job: `SendTelegramTicketNotification` mencatat hasil ke
  `notification_logs` dan tidak melempar exception ke pemanggil.
- Retry: `php artisan tickets:retry-notifications` mengubah log gagal menjadi
  `pending` dan mengirim ulang job.
- Token tidak pernah ditulis ke pesan, response log, atau source code.

## Keputusan Frontend

Frontend memakai React/Inertia yang sudah tersedia pada starter kit. Halaman
`resources/js/pages/admin/*` dan `resources/js/pages/user/*` dipisahkan agar
data internal tidak pernah masuk ke props halaman User. Navigasi sidebar
menyesuaikan role dari shared prop `auth.user.role`.
