# Design System & UI Specification: IT Support Hub

**Versi:** 2.0 (disesuaikan dengan PRD v3.4)
**Referensi visual:** `Gemini_Generated_Image.jpeg` (mockup Beranda User)
**Stack:** React 19, Inertia v3, TypeScript, Tailwind CSS v4

Dokumen ini adalah panduan desain (*design system* dan *layout specification*)
untuk antarmuka aplikasi **IT Support Hub** bergaya **modern glassmorphism**.
Bila ada perbedaan antara dokumen ini dan mockup, **dokumen ini yang berlaku**,
karena dokumen ini sudah disesuaikan dengan fitur, status, dan aturan privasi di
PRD. Perbedaan dan alasannya dirangkum di bagian 7.

---

## 1. Filosofi Desain

* **Berorientasi aksi, bukan dashboard.** Halaman awal User adalah **Beranda**
  yang berfokus pada melapor kendala dan memantau tiket sendiri. Tidak ada
  halaman statistik sebagai halaman awal. Admin langsung masuk ke **Antrean
  Tiket**. KPI dan statistik hanya ada di halaman **Laporan**.
* **Atmospheric glassmorphism.** Panel kaca transparan di atas latar gradien
  pastel lembut dengan aksen aurora tipis.
* **Floating and rounded.** Sidebar, bilah atas, dan kartu melayang dengan jarak
  tepi lega dan sudut melengkung besar (`20px`–`32px`).
* **Jujur pada data.** Antarmuka hanya menampilkan data yang benar-benar ada di
  sistem. Tidak ada status layanan palsu, nama teknisi, atau estimasi waktu.
* **Privasi mengikuti PRD.** User tidak pernah melihat personel IT, status SLA,
  estimasi, atau catatan internal.

---

## 2. Design Tokens

### 2.1 Latar dan Permukaan Kaca

* **Canvas:** gradien mesh dari `#F4F7FE` ke `#EEF2FF`, dengan pancaran radial
  `rgba(99, 102, 241, 0.12)` dan `rgba(56, 189, 248, 0.10)`.
* **Primary Glass Panel** (sidebar, bilah atas, hero, widget):
  * Background `rgba(255, 255, 255, 0.72)`
  * `backdrop-filter: blur(20px) saturate(160%)`
  * Border `1px solid rgba(255, 255, 255, 0.85)`
  * Shadow `0 12px 32px -4px rgba(15, 23, 42, 0.05), 0 4px 12px -2px rgba(15, 23, 42, 0.03)`
* **Elevated Inner Card** (kartu kategori, tracker):
  * Background `rgba(255, 255, 255, 0.82)`
  * Hover: `rgba(255, 255, 255, 0.96)`, `translateY(-2px)`, border
    `rgba(99, 102, 241, 0.35)`
* **Solid Card** (tabel dan form pada halaman Admin): `#FFFFFF` tanpa blur. Tabel
  padat tidak boleh berada di atas kaca transparan karena sulit dibaca.

### 2.2 Warna Aksen dan Teks

| Token | Nilai |
| --- | --- |
| Brand gradient (tombol utama) | `linear-gradient(135deg, #38BDF8 0%, #6366F1 55%, #8B5CF6 100%)` |
| Heading | `#0F172A` |
| Body / sekunder | `#475569` |
| Metadata bermakna (tanggal, nomor tiket) | `#64748B` |
| Dekoratif / nonaktif saja | `#94A3B8` |

> **Penyesuaian kontras:** `#94A3B8` di atas putih hanya sekitar 2,6:1, di bawah
> batas keterbacaan WCAG AA (4,5:1). Karena itu teks yang membawa informasi
> memakai `#64748B`, dan `#94A3B8` hanya untuk elemen dekoratif atau nonaktif.

### 2.3 Warna Status

Warna status dipakai pada pill dengan latar terang. Teks memakai warna yang
lebih gelap agar terbaca.

| Status tiket | Pill background | Teks | Titik / aksen |
| --- | --- | --- | --- |
| `Open` | `#EFF6FF` | `#1D4ED8` | `#3B82F6` |
| `In Progress` | `#EEF2FF` | `#4338CA` | `#6366F1` |
| `Pending` ("Menunggu") | `#FFFBEB` | `#B45309` | `#F59E0B` |
| `Resolved` ("Selesai") | `#ECFDF5` | `#047857` | `#10B981` |
| `Closed` ("Ditutup") | `#F1F5F9` | `#475569` | `#94A3B8` |

Prioritas: `Critical` merah (`#B91C1C` pada `#FEF2F2`), `High` oranye, `Medium`
biru, `Low` abu-abu.

---

## 3. Tipografi dan Corner Radius

* **Font:** `Plus Jakarta Sans`, dimuat dari paket npm (*self-hosted*), **tanpa
  CDN eksternal**. Alasannya, sebagian lokasi memiliki koneksi terbatas dan font
  eksternal dapat gagal dimuat.
* **Skala:**
  * Hero Title `28px`–`32px`, `700`, `letter-spacing: -0.02em`
  * Section Heading `16px`–`18px`, `600`
  * Card Title `15px`, `600`
  * Body dan Subtitle `13px`–`14px`, `400`
* **Radius:**
  * Sidebar dan panel utama `28px`
  * Kartu kategori dan widget `20px`
  * Pencarian dan kolom hero `18px`
  * Tombol dan badge `12px`–`9999px`

---

## 4. Struktur Layout

Layout **3 zona melayang** dengan padding luar `20px` dan jarak antar elemen
`20px`. Shell yang sama dipakai untuk User dan Admin, tetapi isinya berbeda.

### 4.1 Zona 1: Floating Sidebar (kiri, lebar `250px`)

Melayang terpisah dari tepi layar (`height: calc(100vh - 40px)`).

* **Header brand:** ikon kubus gradien ungu-biru di kotak kaca, teks **"IT
  Support Hub"**.
* **Menu menurut role** (hanya menu yang relevan; otorisasi tetap di server):

| Urutan | User | Admin |
| --- | --- | --- |
| 1 | **Beranda** (halaman awal) | **Antrean Tiket** (halaman awal) |
| 2 | Buat Tiket | Buat Tiket (input tiket langsung) |
| 3 | Tiket Saya, dengan badge jumlah tiket aktif | Laporan |
| 4 | | Notifikasi |
| 5 | | Kelola User |
| 6 | | Master Data |

* Menu aktif: latar kaca bercahaya lembut, border indigo halus, teks `#2563EB`.
* **Footer profil:** avatar bulat berisi **inisial** nama, nama, dan departemen
  (User) atau "IT Administrator" (Admin), serta tombol **Keluar**. Tidak ada
  indikator "Online" karena sistem tidak memiliki data kehadiran.

### 4.2 Zona 2: Area Utama (tengah, `1fr`)

**Bilah atas melayang:**

* Kiri: kolom pencarian kaca. Pada User berbunyi **"Cari tiket saya..."**
  (nomor atau judul tiket miliknya). Pada Admin mencari seluruh tiket.
* Kanan: menu profil (nama, departemen, Keluar).
* Tidak ada ikon lonceng dan tidak ada tautan "Bantuan 24/7", karena aplikasi
  tidak memiliki notifikasi dalam aplikasi dan jam layanan belum ditetapkan.

**Isi halaman:** lihat bagian 4.3 (Beranda User) dan 4.5 (Antrean Tiket Admin).

### 4.3 Beranda User

**A. Hero Action Card** (titik fokus)

* Judul tengah: **"Ada kendala teknis? Kami siap bantu."**
* Subjudul: *"Laporkan masalah IT Anda ke tim support PT. Menumbar Kaltim."*
* **Kolom kendala cepat:** kontainer putih melayang dengan ikon, placeholder
  *"Ketik kendala Anda, misal: WiFi putus, Printer macet, Reset password..."*,
  dan tombol gradien **`+ Buat Tiket Baru`**.
  * Kolom kosong: tombol membuka form Buat Tiket kosong.
  * Kolom berisi: teks dibawa ke kolom **Deskripsi** pada form. **Tiket belum
    tersimpan** sampai User menekan Kirim.
* **Quick tags** di bawah kolom, label *"Sering dicari"*. Setiap tag mengisi
  kategori dan teks awal pada form:

| Tag | Kategori | Teks awal |
| --- | --- | --- |
| WiFi putus | Network | "WiFi putus: " |
| Printer macet | Hardware | "Printer macet: " |
| Reset password email | Email | "Perlu reset password email: " |
| Aplikasi error | Aplikasi | "Aplikasi error: " |

**B. Grid Kategori (3 kolom x 2 baris)**

* Judul bagian: **"Pilih Kategori Kendala"**, anak judul *"Pilih kategori untuk
  mulai membuat tiket"*. Tidak memakai istilah "1-Klik", karena tiket tetap
  memerlukan deskripsi dan departemen (lihat bagian 7).
* Enam kartu mengikuti **master kategori aktif** di PRD (`sla_resolution_hours`
  dan laporan memakai kategori yang sama):

| Kartu | Deskripsi singkat | Ikon (gradien) |
| --- | --- | --- |
| **Network** | WiFi putus, koneksi lambat, kabel LAN | Wifi (sky) |
| **Hardware** | PC lambat, monitor mati, printer, mouse | Laptop (biru) |
| **Software** | Instal aplikasi, lisensi, sistem operasi | Kubus (ungu) |
| **Aplikasi** | Aplikasi kerja error atau tidak bisa diakses | Jendela aplikasi (hijau) |
| **Email** | Outlook, login email, reset password | Amplop (amber) |
| **User Error** | Butuh bantuan penggunaan atau panduan | Tanda tanya (rose) |

* Klik kartu membuka **halaman** Buat Tiket dengan kategori terpilih. Bila
  jumlah kategori aktif berubah, grid mengikuti dan tidak dibatasi enam.
* Label kategori diambil dari master data, sehingga dapat diubah Admin (mis.
  `User Error` menjadi nama yang lebih netral).

### 4.4 Zona 3: Kolom Kanan (lebar `320px`–`340px`)

Seluruh isi hanya memuat **tiket milik User yang sedang login**.

**Widget 1: Ringkasan Tiket Saya**

* Banner: titik berwarna dan teks. Contoh: *"2 tiket sedang diproses"* (titik
  biru), *"1 tiket menunggu"* (amber), atau *"Tidak ada tiket aktif"* (hijau).
* Tiga angka mini dengan ikon garis:

| Label | Isi |
| --- | --- |
| Aktif | Jumlah `Open` + `In Progress` |
| Menunggu | Jumlah `Pending` |
| Perlu dinilai | Tiket `Resolved`/`Closed` yang belum diberi rating |

**Widget 2: Tiket Aktif Saya**

* Tiket aktif terbaru: nomor dan judul (mis. `#IT-2026-000841 • WiFi Gedung B`).
* **Stepper horizontal 4 tahap** (bagian 4.6).
* Metadata: **waktu dibuat** dalam WITA (mis. *"Dibuat 15 Des 2026, 09:14
  WITA"*). Tidak ada estimasi waktu dan tidak ada nama personel.
* **Kotak kutipan:** pembaruan publik terbaru dari tim IT, bila ada. Bila tidak
  ada, kotak disembunyikan. Catatan otomatis seperti "Dicatat oleh Admin" tidak
  ditampilkan di sini.
* Hingga 3 tiket aktif lainnya sebagai daftar ringkas, ditambah tautan **Lihat
  semua** ke Tiket Saya.
* Bila tidak ada tiket aktif: *empty state* dengan tombol Buat Tiket.

**Widget 3: Selesai Terbaru**

* Tiga tiket `Resolved`/`Closed` terakhir: nomor, judul, tanggal.
* Tombol **Beri rating** bila belum dinilai; bintang bila sudah.

### 4.5 Antrean Tiket (halaman awal Admin)

* Halaman daftar seluruh tiket, **bukan dashboard statistik**.
* Di atas daftar: chip ringkasan status dengan jumlah, yaitu **Aktif** (bawaan,
  `Open` + `In Progress` + `Pending`), `Open`, `In Progress`, `Pending`,
  `Resolved`, dan `Semua`.
* Baris filter: kategori, departemen, prioritas, rentang tanggal; pencarian
  nomor, judul, dan lokasi; tombol **Ekspor Excel**.
* Tabel pada **solid card** dengan kolom: Nomor, Pelapor, Departemen, Kategori,
  Judul, Prioritas, Status, Durasi, SLA, Dibuat. Klik baris membuka detail.
* Urutan bawaan: tiket aktif paling lama di atas.
* Statistik dan KPI tidak ada di sini; semuanya di **Laporan**.

### 4.6 Stepper Tahapan Tiket

Empat tahap, dipetakan dari status di PRD. Tahap "Ditinjau" pada mockup
**dihapus** karena tidak ada statusnya.

| Tahap | Status | Keterangan |
| --- | --- | --- |
| **Dibuat** | `Open` | Laporan diterima |
| **Sedang Ditangani** | `In Progress` | Titik aktif biru dengan halo |
| | `Pending` | Tetap di tahap ini, titik dan pill **amber** berlabel "Menunggu" |
| **Selesai** | `Resolved` | Menunggu penutupan; muncul ajakan beri rating |
| **Ditutup** | `Closed` | Selesai dan ditutup |

Stepper yang sama dipakai pada halaman detail tiket User.

---

## 5. Halaman Lain (Konsisten dengan Beranda)

| Halaman | Panduan |
| --- | --- |
| **Buat Tiket** (User) | Halaman penuh pada panel kaca. Urutan: Departemen (dropdown 6) dan Lokasi berdampingan, Kategori, Prioritas, Deskripsi, Informasi aset, Lampiran. Menerima kategori dan teks awal dari Beranda. |
| **Tiket Saya** | Tab filter Aktif / Selesai / Semua, pencarian, daftar kartu dengan pill status. |
| **Detail Tiket** (User) | Stepper, pembaruan publik, ringkasan penyelesaian, lampiran, rating. Tanpa SLA, personel, dan catatan internal. |
| **Halaman Admin** (Antrean, Detail, Laporan, Notifikasi, Kelola User, Master Data) | Shell kaca yang sama; isi tabel dan form pada **solid card**. |
| **Laporan** | Kartu KPI, grafik kategori, tabel rekap. Warna grafik mengambil dari token aksen. |
| **Login dan Atur Password** | Satu panel kaca di tengah layar di atas canvas yang sama, dengan nama dan ikon IT Support Hub. |

---

## 6. Pemetaan Komponen ke Data PRD

| Komponen | Sumber data | Catatan |
| --- | --- | --- |
| Kartu kategori | `categories` (aktif) | Jumlah dan label mengikuti master |
| Quick tags | Konfigurasi tetap di frontend | Memetakan ke nama kategori; diabaikan bila kategori nonaktif |
| Badge "Tiket Saya" dan angka Aktif/Menunggu | `tickets` milik User, per status | Dihitung di server |
| Perlu dinilai | `tickets` Resolved/Closed tanpa `ticket_ratings` | Hanya tiket milik User |
| Tiket aktif terbaru dan daftar ringkas | `tickets` milik User, status Open/In Progress/Pending | Urut terbaru |
| Stepper | `tickets.status` | Pemetaan bagian 4.6 |
| Kotak pembaruan | `ticket_activities` dengan `visibility = public` | Tanpa catatan otomatis |
| Waktu dibuat | `tickets.created_at` | Format WITA |
| Selesai Terbaru | `tickets` Resolved/Closed milik User | 3 terakhir |
| Chip Antrean | `tickets` seluruhnya, dihitung per status | Hanya Admin |
| Kolom Durasi dan SLA (Admin) | `started_at`, `resolved_at`, target SLA | Hanya Admin |

---

## 7. Perbedaan dari Spesifikasi Awal dan Mockup

| Elemen awal | Penyesuaian | Alasan |
| --- | --- | --- |
| Enam kategori: Jaringan & WiFi, Hardware & PC, Printer & Scanner, Software & Akun, CCTV & VoIP, Akses Folder | Enam kategori master: Network, Hardware, Software, Aplikasi, Email, User Error | Kategori memiliki target SLA dan dipakai di laporan, jadi harus sama dengan master data |
| "Buat Tiket 1-Klik" | "Pilih Kategori"; klik membuka form dengan kategori terpilih | Tiket memerlukan deskripsi dan departemen, sehingga tidak bisa jadi dengan satu klik |
| Widget Status Layanan IT ("100% Online") | Diganti **Ringkasan Tiket Saya** | Sistem tidak memonitor infrastruktur; angka "Normal" tanpa data akan menyesatkan |
| Menu Status Sistem | Dihapus | Sama seperti di atas |
| "Ditangani oleh Ahmad F." | Dihapus | Aturan PRD: User tidak melihat personel IT |
| "Est. 15 mnt" | Diganti waktu dibuat | Tidak ada fitur estimasi; SLA bersifat internal |
| Stepper dengan "Ditinjau" | Dibuat, Sedang Ditangani, Selesai, Ditutup; Pending sebagai varian amber | Mengikuti lima status PRD |
| Kutipan komentar teknisi | Pembaruan publik terbaru, tersembunyi bila kosong | Sumbernya aktivitas publik, yang bergantung pada UI aktivitas Admin |
| Quick Knowledge Base dan menu Panduan IT | Diganti widget **Selesai Terbaru**; menu dihapus | Belum ada fitur knowledge base dan pengelola kontennya |
| Ikon lonceng dan "Bantuan 24/7" | Dihapus | Tidak ada notifikasi dalam aplikasi; jam layanan belum ditetapkan |
| Pencarian global dengan `⌘K` | "Cari tiket saya" | Tidak ada konten lain untuk dicari; shortcut opsional |
| Indikator "Online" dan foto avatar | Inisial dan departemen | Tidak ada data kehadiran dan fitur unggah foto |
| "Admin Panel" pada menu yang sama | Admin punya menu sendiri; halaman awal Antrean Tiket | PRD hanya memiliki dua role, dan dashboard tidak dipakai sebagai halaman awal |
| Tag "Reset akun", "VPN", "Masalah Cetak", "Sambungan WiFi" | WiFi putus, Printer macet, Reset password email, Aplikasi error | Setiap tag harus memetakan ke kategori master |
| Modal pembuatan tiket | Halaman penuh | Form panjang (lampiran, departemen, lokasi) |
| Ikon 3D glossy | Ikon SVG (mis. lucide-react) pada tile gradien | Mudah dipelihara, ringan, dan tidak bergantung pada aset gambar hasil generator |

---

## 8. Responsivitas, Interaksi, dan Aksesibilitas

### 8.1 Responsivitas

* **Desktop (`>= 1280px`):** tiga zona penuh (sidebar 250px, area utama, kolom
  kanan 330px).
* **Tablet (`768px`–`1279px`):** kolom kanan pindah ke bawah grid kategori
  menjadi dua kolom bersebelahan; sidebar dapat diciutkan menjadi ikon.
* **Mobile (`< 768px`):** sidebar menjadi *floating bottom navigation* (User:
  Beranda, Buat Tiket, Tiket Saya; Admin: Antrean, Buat Tiket, Laporan, Lainnya);
  grid kategori satu atau dua kolom; kolom kanan menjadi bagian vertikal.
* Tabel Admin pada layar kecil dapat digulir horizontal di dalam kartu.

### 8.2 Interaksi

* Transisi `cubic-bezier(0.16, 1, 0.3, 1)` berdurasi `250ms` untuk hover kartu,
  tombol, dan perpindahan tab.
* Tombol dan kartu memiliki keadaan *loading* dan *disabled*; form menampilkan
  toast sukses atau gagal (PRD FR-21).
* Seluruh waktu ditampilkan dalam **WITA**.

### 8.3 Aksesibilitas

* Kontras teks minimal 4,5:1 (lihat bagian 2.2 dan 2.3).
* Seluruh kartu dan tombol dapat dioperasikan dengan keyboard; indikator fokus
  terlihat (cincin indigo 2px).
* `prefers-reduced-motion`: matikan efek `translateY` dan animasi halo.
* Status tidak hanya dibedakan dengan warna; setiap pill memiliki label teks.
* Bahasa antarmuka: Indonesia.

### 8.4 Performa dan Kompatibilitas

* Batasi `backdrop-filter` pada panel besar (sidebar, bilah atas, hero, tiga
  widget). Jangan dipakai pada setiap baris daftar.
* Sediakan fallback bila `backdrop-filter` tidak didukung atau
  `prefers-reduced-transparency` aktif: latar solid `rgba(255, 255, 255, 0.95)`.
* Latar gradien memakai CSS, bukan gambar.
* Font dan ikon dimuat dari paket lokal, tanpa permintaan ke domain eksternal.

---

## 9. Prompt Siap Pakai untuk AI Code Generator

> *"Buatkan halaman Beranda User untuk aplikasi IT Support Hub memakai React 19,
> Inertia v3, TypeScript, dan Tailwind CSS v4, berdasarkan `design_spec_v2.md`
> dan PRD v3.4. Tema light glassmorphism (`backdrop-blur-xl`, `bg-white/70`,
> border putih transparan, `rounded-[28px]`) dengan layout 3 zona melayang:
> sidebar kiri (Beranda, Buat Tiket, Tiket Saya dengan badge jumlah tiket aktif,
> footer profil dengan inisial dan departemen), area tengah (bilah atas dengan
> pencarian 'Cari tiket saya...' dan menu profil; hero 'Ada kendala teknis? Kami
> siap bantu.' dengan kolom kendala cepat dan tag WiFi putus, Printer macet,
> Reset password email, Aplikasi error; grid 3x2 kartu kategori dari master
> kategori: Network, Hardware, Software, Aplikasi, Email, User Error), serta
> kolom kanan (Ringkasan Tiket Saya, Tiket Aktif Saya dengan stepper 4 tahap
> Dibuat/Sedang Ditangani/Selesai/Ditutup dengan Pending sebagai varian amber,
> dan Selesai Terbaru). Jangan menampilkan nama teknisi, estimasi waktu, SLA,
> status layanan palsu, lonceng notifikasi, atau knowledge base. Data hanya
> milik User yang login. Gunakan Plus Jakarta Sans dari paket lokal, ikon
> lucide-react pada tile gradien, fallback tanpa backdrop-filter, dukungan
> `prefers-reduced-motion`, dan seluruh waktu dalam WITA."*
