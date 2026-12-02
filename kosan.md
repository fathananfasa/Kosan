# PRD: Platform Kos & Kontrakan dengan Sewa Subscription Bulanan

> File ini adalah sumber kebenaran (source of truth) project. AI agent WAJIB membaca seluruh file ini sebelum menulis kode. Kalau ada konflik antara permintaan ad-hoc dan file ini, tanyakan dulu ke pemilik project.

- **Versi:** 1.1 (MVP)
- **Stack:** Laravel (versi terbaru yang stabil, versi pastinya dibaca agent lewat Laravel Boost) + PostgreSQL + Midtrans Snap
- **Login:** email-password (Laravel Breeze) dan Google OAuth (Laravel Socialite)
- **Tooling agent:** Laravel Boost (dev dependency)
- **Bahasa UI:** Indonesia
- **Zona waktu:** Asia/Jakarta (`APP_TIMEZONE=Asia/Jakarta`)
- **Mata uang:** IDR, disimpan sebagai integer rupiah (tanpa desimal)

### Riwayat perubahan
- **1.1:** tambah login Google OAuth (§6.6), Laravel Boost untuk agent (§16), dan dukungan satu properti dengan kamar berbeda harga/fasilitas (§6.1, §6.2, §7.1).
- **1.0:** versi awal.

---

## 1. Ringkasan

Website marketplace kos dan kontrakan, konsepnya mirip Airbnb. Pengunjung mencari kos, melihat kamar yang tersedia, lalu booking dengan skema sewa berlangganan per 1 bulan. Pemilik mendaftarkan properti, jumlah kamar, dan fasilitas tiap kamar. Tagihan bulanan dibuat otomatis dan dibayar manual lewat Midtrans (VA, QRIS, e-wallet, minimarket).

## 2. Masalah

- Pencari kos susah membandingkan harga, lokasi, dan fasilitas di satu tempat, dan info ketersediaan kamar sering tidak update.
- Pemilik kos menagih sewa manual lewat chat, rawan lupa, telat, dan tidak tercatat rapi.
- Tidak ada bukti pembayaran dan riwayat sewa yang jelas untuk kedua pihak.

## 3. Tujuan dan Non-Tujuan

### Tujuan MVP
- Pencari kos bisa menemukan, memfilter, dan mem-booking kamar sampai bayar bulan pertama dalam satu alur.
- Pemilik bisa mendaftarkan kos dan mengelola kamar tanpa bantuan admin.
- Penagihan bulanan berjalan otomatis: invoice, reminder, deteksi pembayaran, penutupan booking.

### Non-Tujuan (JANGAN dibangun di MVP)
- Auto-debit kartu atau e-wallet (recurring payment Midtrans).
- Pembayaran harian, mingguan, atau tahunan.
- Chat in-app, review dan rating, aplikasi mobile native.
- Payout otomatis ke pemilik (split payment). Dana masuk ke satu akun Midtrans platform dan disalurkan manual.
- Login provider selain Google (Facebook, Apple, GitHub, dll.).
- Tabel master tipe kamar (`room_types`). Tiap kamar berdiri sendiri, lihat §6.2 dan §7.1.

## 4. Persona

| Persona | Kebutuhan utama |
|---|---|
| **Penyewa** (`tenant`) | Cari kos sesuai budget dan lokasi, lihat foto dan fasilitas, booking cepat, bayar mudah, bisa berhenti kapan saja |
| **Pemilik** (`owner`) | Daftarkan properti dan kamar, kelola status dan harga, pantau pembayaran, kamar kosong terisi lagi |
| **Admin** (`admin`) | Moderasi listing, pantau transaksi, tangani kasus pembayaran bermasalah |

## 5. User Stories

### Penyewa
1. Sebagai pengunjung, bisa melihat daftar kos dan kontrakan beserta harga sewa tanpa login.
2. Bisa memfilter berdasarkan lokasi (kota/kecamatan), rentang harga, tipe (kos/kontrakan), jenis penghuni (putra/putri/campur), dan fasilitas.
3. Bisa melihat galeri foto, detail kamar, fasilitas per kamar, dan lokasi di peta.
4. Bisa menghubungi pemilik lewat tombol WhatsApp.
5. Setelah login, bisa memilih kamar tersedia, menentukan tanggal mulai, dan membayar bulan pertama.
6. Menerima reminder tagihan (H-7, H-3, H-1) dan bisa membayar lewat link invoice.
7. Bisa menekan "Berhenti sewa" kapan saja, dan sewa berakhir di akhir periode yang sudah dibayar.
8. Bisa melihat riwayat invoice dan status booking.
9. Bisa daftar dan masuk dengan akun Google tanpa membuat password.

### Pemilik
1. Mendaftarkan kos: nama, tipe, alamat, titik peta, deskripsi, kontak WhatsApp.
2. Menambah kamar: nama, harga bulanan, ukuran, foto, dan fasilitas masing-masing kamar.
3. Mengubah status kamar (tersedia, terisi, perawatan) dan menerbitkan atau menyembunyikan listing.
4. Melihat daftar penyewa aktif, tanggal tagihan berikutnya, dan status pembayaran tiap kamar.
5. Menambah banyak kamar sekaligus dalam satu form (misalnya 5 kamar dengan harga dan fasilitas yang sama), lalu mengubah tiap kamar secara individual bila perlu.
6. Dalam satu properti bisa punya kamar dengan harga dan fasilitas berbeda-beda (contoh di §7.1).

### Admin
1. Melihat dan menonaktifkan listing atau akun yang melanggar.
2. Melihat semua booking dan invoice, serta menandai penanganan manual (misalnya refund).

## 6. Kebutuhan Fungsional

### 6.1 Katalog dan Pencarian
- Halaman daftar dengan pagination. Kartu berisi foto utama, nama, lokasi, harga mulai dari, jumlah kamar tersedia.
- **Harga mulai dari** = `MIN(price_monthly)` dari kamar `available` di properti itu. Kalau ada filter harga/fasilitas aktif, nilainya dihitung hanya dari kamar yang cocok filter. Jumlah kamar tersedia mengikuti aturan yang sama.
- Filter: lokasi, harga min-maks, tipe, jenis penghuni, fasilitas (multi-pilih). Sorting: harga dan terbaru.
- Halaman detail properti: galeri, deskripsi, daftar kamar dengan status, fasilitas per kamar, peta (latitude/longitude), tombol hubungi pemilik (link `https://wa.me/<nomor>`).
- Hanya properti dengan `is_published = true` yang tampil publik.
- **Filter dinilai per kamar, bukan per properti.** Properti lolos filter harga dan/atau fasilitas hanya jika ada minimal satu kamar `available` yang memenuhi SEMUA kriteria itu sekaligus (fasilitas multi-pilih = AND pada kamar yang sama). Implementasi: satu `whereHas('rooms', ...)` di scope model, jangan dipecah per kriteria. Tanpa filter harga/fasilitas, properti yang kamarnya penuh tetap tampil dengan label "Penuh".
- **Pengelompokan kamar di halaman detail:** kamar dikelompokkan berdasarkan kombinasi harga + himpunan fasilitas, ditampilkan seperti "Kamar mandi dalam + AC · Rp 1.500.000/bulan · 3 dari 5 tersedia". Kelompok bisa dibuka untuk memilih kamar tertentu. Pengelompokan dihitung saat query/presenter, tidak ada tabel baru. Booking tetap per kamar.
- Fasilitas "kamar mandi luar" tidak ada di master data. Kamar tanpa fasilitas "Kamar mandi dalam" ditampilkan dengan label "Kamar mandi luar".
- Peta: Leaflet + OpenStreetMap (tanpa API key).

### 6.2 Manajemen Properti (Pemilik)
- CRUD properti, kamar, dan foto kamar. Fasilitas dipilih dari master data (AC, kamar mandi dalam, WiFi, dll.).
- **Tambah kamar massal:** form berisi prefix nama, nomor awal, jumlah (maks 50), harga bulanan, ukuran, deskripsi, dan fasilitas. Sistem membuat N kamar independen (nama `{prefix} {nomor}`, contoh "A 1" sampai "A 5") berstatus `available` dalam satu `DB::transaction`. Gagal satu, gagal semua. Pemilik mengulang form untuk tiap kelompok kamar.
- Setelah dibuat, tiap kamar bisa diedit sendiri (harga, fasilitas, foto, status). Tidak ada relasi "tipe kamar" di database.
- **Ubah massal:** pilih beberapa kamar lalu ubah harga atau tambah/hapus fasilitas sekaligus. Berlaku untuk booking baru saja.
- Nama kamar unik per properti.
- Kamar yang punya booking `pending` atau `active` tidak boleh dihapus.
- Perubahan harga kamar hanya berlaku untuk booking baru (booking lama memakai `price_monthly` snapshot).

### 6.3 Booking
- Hanya kamar berstatus `available` yang bisa dibooking.
- Satu kamar hanya boleh punya satu booking `pending`/`active`. Dijaga dua lapis: `lockForUpdate()` pada row kamar di dalam transaksi, dan partial unique index PostgreSQL.
- `start_date` minimal hari ini, maksimal 30 hari ke depan.
- Booking dibuat berstatus `pending` bersama invoice bulan pertama. Pembayaran sukses mengubah booking menjadi `active` dan kamar menjadi `occupied`.
- Booking `pending` yang tidak dibayar lebih dari 1 hari otomatis `cancelled`.

### 6.4 Subscription dan Penagihan Bulanan

Model: invoice bulanan, bayar manual tiap bulan lewat Midtrans Snap. Bukan auto-debit.

| Aturan | Detail |
|---|---|
| `next_billing_date` | Tanggal akhir periode yang sudah dibayar sekaligus jatuh tempo invoice berikutnya |
| Generate invoice | Scheduler harian membuat invoice untuk booking `active` tanpa `cancel_requested_at` yang `next_billing_date <= hari ini + 7 hari` |
| Reminder | Email pada H-7, H-3, H-1 sebelum `due_date` (channel WA menyusul) |
| Pembayaran | Webhook Midtrans memverifikasi signature, set invoice `paid`, geser `next_billing_date` ke `period_end` invoice (+1 bulan) |
| Masa tenggang | 3 hari setelah `due_date`. Lewat itu booking `ended`, kamar `available`, invoice `expired` |
| Berhenti sewa | Tombol mencatat `cancel_requested_at`. Tidak ada invoice baru. Booking `ended` saat `next_billing_date <= hari ini` |
| Idempotensi | Satu invoice per booking per periode (unique `booking_id + period_start`). Webhook aman dipanggil berulang |

Aturan tanggal: gunakan `addMonthNoOverflow()` agar tanggal 31 tidak loncat bulan.

### 6.5 Notifikasi
- Email transaksional: konfirmasi booking, invoice baru, reminder, pembayaran diterima, booking berakhir.
- Pengiriman lewat queue (driver `database`).
- Channel WhatsApp (Fonnte/Wablas) disiapkan sebagai custom notification channel, belum aktif di MVP.

### 6.6 Autentikasi dan Peran

- Dua cara masuk, menghasilkan `User` dan sesi yang sama (session guard biasa):
  1. Email + password lewat Laravel Breeze (stack Blade).
  2. "Masuk dengan Google" lewat Laravel Socialite (driver `google`).
- Peran: `tenant`, `owner`, `admin` (kolom `users.role`). Saat registrasi pengguna memilih `tenant` atau `owner`. `admin` TIDAK PERNAH bisa dibuat lewat registrasi atau Google, hanya lewat seeder/artisan.
- Pemilik hanya bisa mengakses properti dan booking miliknya. Penyewa hanya bisa mengakses booking dan invoice miliknya. Gunakan Policy Laravel.

**Alur Google OAuth**
1. `GET /auth/google/redirect` menerima opsional `?role=tenant|owner`. Nilai disimpan di session setelah divalidasi whitelist (nilai lain, termasuk `admin`, diabaikan dan jatuh ke `tenant`). Lalu `Socialite::driver('google')->redirect()`.
2. `GET /auth/google/callback`:
   - User dengan `google_id` itu ada: login.
   - Belum ada `google_id`, tapi email sudah terdaftar: tautkan `google_id` ke user tersebut **hanya jika Google melaporkan email terverifikasi**. Kalau tidak, tolak dengan pesan error. Role user lama tidak berubah.
   - Belum ada sama sekali: buat user baru (name, email, `google_id`, `avatar_url`, `email_verified_at = now()`, `password = null`, role dari session, default `tenant`).
   - Setelah login: regenerate session, redirect ke halaman tujuan atau dashboard sesuai peran.
   - Pengguna membatalkan di layar Google atau terjadi error: kembali ke halaman login dengan pesan Indonesia.
3. Token Google tidak disimpan. Yang disimpan hanya `google_id` dan `avatar_url`.

**Aturan tambahan**
- Akun yang daftar lewat Google tidak punya password. Halaman ubah password Breeze untuk akun seperti ini menjadi "Buat password" (tanpa field password lama). Fitur "Lupa password" tetap bisa dipakai untuk membuat password.
- Google tidak memberi nomor telepon, jadi `phone` boleh kosong saat akun dibuat. Middleware `EnsureProfileComplete` mengarahkan user ke halaman "Lengkapi profil" sebelum membooking kamar (penyewa) atau menerbitkan properti (pemilik). Pendaftar email-password mengisi `phone` saat registrasi.
- Rate limiting dipasang di login, callback Google, dan booking.

## 7. Model Data

### Tabel
| Tabel | Kolom penting |
|---|---|
| `users` | name, email, password (nullable, kosong untuk akun yang hanya pakai Google), `role` (tenant/owner/admin), phone (nullable sampai profil dilengkapi), `google_id` (nullable, unique), `avatar_url` (nullable), email_verified_at |
| `properties` | owner_id, name, slug (unique), type (kos/kontrakan), gender_type (putra/putri/campur), description, address, city, district, latitude, longitude, contact_whatsapp, is_published |
| `rooms` | property_id, name, price_monthly (bigint), size_m2, description, status (available/occupied/maintenance) |
| `facilities` | name (unique), icon |
| `facility_room` | pivot facility_id + room_id |
| `room_photos` | room_id, path, sort |
| `bookings` | room_id, tenant_id, status, price_monthly (snapshot), start_date, next_billing_date, cancel_requested_at, ended_at |
| `invoices` | booking_id, order_id (unique, dikirim ke Midtrans), amount, period_start, period_end, due_date, status, snap_token, payment_type, paid_at |

### Enum status
- **Booking:** `pending`, `active`, `ended`, `cancelled`
- **Invoice:** `unpaid`, `paid`, `expired`
- **Kamar:** `available`, `occupied`, `maintenance`

### Constraint wajib
```sql
-- 1 kamar hanya boleh punya 1 booking pending/active
CREATE UNIQUE INDEX bookings_one_live_per_room
  ON bookings (room_id) WHERE status IN ('pending','active');
```
Plus `UNIQUE (booking_id, period_start)` pada `invoices`, `UNIQUE (property_id, name)` pada `rooms`, dan primary key komposit `(room_id, facility_id)` pada `facility_room` (plus index di `facility_id`).

Index tambahan: `properties.city`, `rooms.price_monthly`, `rooms.status`, `bookings.status`, `bookings.next_billing_date`, `invoices.due_date`, `invoices.status`.

### 7.1 Contoh kasus: satu kos, 15 kamar, 3 kombinasi harga

Harga di bawah hanya ilustrasi untuk seeder demo. Kolom "Kelompok" cuma penamaan di UI, bukan tabel.

| Kelompok | Kamar | Jumlah | Kamar mandi | AC | Harga/bulan |
|---|---|---|---|---|---|
| Ekonomi | A 1 - A 5 | 5 | Luar (tanpa fasilitas "Kamar mandi dalam") | Tidak | Rp 800.000 |
| Standar | B 1 - B 5 | 5 | Dalam | Tidak | Rp 1.100.000 |
| Premium | C 1 - C 5 | 5 | Dalam | Ya | Rp 1.500.000 |

Perilaku yang diharapkan:
- Data: 15 baris `rooms`, masing-masing punya `price_monthly` sendiri. Pemilik membuatnya dengan 3 kali pakai form tambah massal (§6.2).
- Kartu katalog tanpa filter: "Mulai dari Rp 800.000", 15 kamar tersedia.
- Halaman detail: 3 kelompok sesuai tabel, masing-masing menunjukkan sisa kamar tersedia.
- Filter AC: properti tampil, harga mulai dari Rp 1.500.000, 5 kamar tersedia.
- Filter AC + harga maks Rp 1.200.000: properti TIDAK tampil (tidak ada satu kamar pun yang memenuhi keduanya, walaupun ada kamar murah dan ada kamar ber-AC).
- Penyewa membooking kamar tertentu (misalnya C 3). Snapshot `bookings.price_monthly` = Rp 1.500.000 dan semua invoice booking itu memakai angka tersebut.
- Pemilik menaikkan harga kelompok Premium: hanya booking baru yang terkena, booking aktif tidak berubah.

## 8. Alur Utama

### 8.1 Booking pertama
1. Penyewa pilih kamar `available` dan isi `start_date`.
2. Dalam satu transaksi: lock row kamar, validasi `available`, buat booking `pending` (snapshot harga).
3. Buat invoice periode pertama: `period_start = start_date`, `period_end = start_date + 1 bulan`, `due_date = start_date`, generate Snap token.
4. Redirect ke halaman bayar (Snap.js).
5. Webhook `settlement` -> `markPaid`: invoice `paid`, booking `active`, `next_billing_date = period_end`, kamar `occupied`.

### 8.2 Siklus bulanan (command `billing:run`, jalan harian 01:00 WIB)
Urutan langkah HARUS seperti ini:
1. Generate invoice untuk booking aktif yang jatuh tempo <= H+7 (skip yang minta berhenti).
2. Kirim reminder untuk invoice `unpaid` dengan `due_date` = H+7, H+3, H+1.
3. Akhiri booking yang minta berhenti dan `next_billing_date <= hari ini`.
4. Akhiri booking yang punya invoice `unpaid` dengan `due_date < hari ini - 3 hari`.
5. Batalkan booking `pending` yang dibuat lebih dari 1 hari lalu.

### 8.3 Webhook Midtrans (`POST /api/midtrans/webhook`)
1. Validasi signature: `sha512(order_id + status_code + gross_amount + server_key)`. Pakai `gross_amount` mentah (string) dari payload. Bandingkan dengan `hash_equals`. Gagal -> 403.
2. `capture`/`settlement` (dan `fraud_status != challenge`) -> `markPaid`.
3. `expire`/`cancel`/`deny` -> invoice `expired` (hanya kalau masih `unpaid`).
4. Selalu balas JSON 200 setelah diproses. Handler harus idempotent.

### 8.4 Berhenti sewa
- Set `cancel_requested_at = now()`, expire invoice `unpaid` periode berikutnya.
- Booking tetap `active` sampai `next_billing_date`, lalu `ended`.

## 9. Kebutuhan Non-Fungsional

- **Keamanan:** verifikasi signature webhook, otorisasi per peran dan per kepemilikan (Policy), validasi upload (hanya jpg/png/webp, maks 4 MB), CSRF aktif (webhook ditaruh di `routes/api.php`), rate limiting di login, callback Google, dan booking.
- **Keandalan:** semua operasi yang mengubah status booking, kamar, dan invoice berjalan di dalam `DB::transaction`. Log setiap webhook dan hasil `billing:run`.
- **Performa:** katalog dimuat < 2 detik pada 1.000 listing. Eager load relasi (hindari N+1).
- **Responsif:** mobile-first.
- **Secret:** server key Midtrans hanya dari `.env`, tidak pernah di-commit.

## 10. Arsitektur

- Laravel monolith. Frontend: Blade + Tailwind (boleh Livewire untuk filter interaktif). Jangan tambah SPA terpisah.
- PostgreSQL. Foto di `storage` disk `public` (bisa pindah ke S3-compatible nanti).
- Midtrans PHP SDK (`midtrans/midtrans-php`).
- Auth: Laravel Breeze (stack Blade) + `laravel/socialite` untuk Google OAuth.
- Tooling: `laravel/boost` sebagai dev dependency (tidak ikut produksi).
- Struktur kode:

```
app/
  Console/Commands/RunBilling.php        # command billing:run
  Http/Controllers/
    BookingController.php                # store, stop
    MidtransWebhookController.php
    InvoiceController.php                # halaman bayar (Snap)
    Owner/PropertyController.php         # CRUD pemilik
    Owner/RoomController.php
    Owner/RoomBulkController.php         # store (tambah massal), update (ubah massal)
    Auth/GoogleAuthController.php        # redirect, callback
  Models/                                # Property, Room, Facility, RoomPhoto, Booking, Invoice
  Notifications/InvoiceReminder.php
  Http/Middleware/EnsureProfileComplete.php
  Http/Requests/Owner/StoreBulkRoomsRequest.php
  Policies/                              # PropertyPolicy, BookingPolicy, InvoicePolicy
  Services/
    BillingService.php                   # createInvoice, markPaid, endBooking, cancelPending
    MidtransService.php                  # snapToken, validSignature
routes/
  web.php
  api.php                                # webhook
  console.php                            # Schedule::command('billing:run')->dailyAt('01:00')
```

Logika billing HANYA boleh ada di `BillingService`. Controller dan command cuma memanggilnya.

## 11. Metrik Keberhasilan

| Metrik | Target awal |
|---|---|
| Konversi dari detail kamar ke booking dibayar | >= 3% |
| Invoice terbayar sebelum jatuh tempo | >= 80% |
| Booking berakhir karena telat bayar | <= 10% |
| Waktu pemilik mendaftarkan 1 kos dengan 5 kamar | < 15 menit |

## 12. Rencana Implementasi (urutan kerja agent)

Kerjakan per milestone, jangan loncat. Setiap milestone selesai kalau acceptance criteria terpenuhi dan test lulus.

### M1: Fondasi
- Setup Laravel dan koneksi PostgreSQL.
- Pasang Laravel Boost (`composer require laravel/boost --dev`, lalu `php artisan boost:install`) sebelum menulis kode lain.
- Auth: Breeze (stack Blade) + Google OAuth lewat Socialite sesuai §6.6. Kolom `role`, `phone`, `google_id`, `avatar_url`, `password` nullable. Middleware `EnsureProfileComplete`.
- Migration semua tabel (termasuk partial unique index), model, relasi, seeder `facilities` (AC, Kamar mandi dalam, WiFi, Kasur, Lemari, Meja, Dapur, Parkir motor, Parkir mobil, Listrik termasuk).
- CRUD properti, kamar, upload foto, pilih fasilitas, tambah kamar massal dan ubah massal (area pemilik).
- Seeder demo `DemoPropertySeeder` untuk kasus §7.1 (1 kos, 15 kamar, 3 kelompok harga).
- **Selesai kalau:** pemilik bisa daftar kos dengan 5 kamar lengkap fasilitas dan foto, bisa membuat kos 15 kamar 3 kelompok harga lewat form massal, dan user bisa masuk lewat email maupun Google.

### M2: Katalog publik
- Daftar, filter, sorting, pagination, halaman detail, peta Leaflet, tombol WhatsApp.
- **Selesai kalau:** semua kombinasi filter bekerja (dinilai per kamar, §6.1), contoh §7.1 berperilaku persis seperti tertulis, dan hanya properti terbit yang tampil.

### M3: Booking dan pembayaran
- `MidtransService`, `BillingService`, `BookingController@store`, halaman bayar Snap, webhook.
- **Selesai kalau:** booking sandbox sampai `active`, kamar jadi `occupied`, dan dua penyewa tidak bisa membooking kamar yang sama bersamaan.

### M4: Penagihan otomatis
- Command `billing:run`, `InvoiceReminder`, tombol "Berhenti sewa", schedule harian.
- **Selesai kalau:** semua skenario di bagian 13 lulus.

### M5: Dashboard, QA, rilis
- Dashboard pemilik (penyewa aktif, tagihan berikutnya, status bayar), panel admin sederhana, polishing, deploy, UAT.

## 13. Skenario Test Wajib (Pest/PHPUnit)

Gunakan `Carbon::setTestNow()` untuk memanipulasi waktu.

1. Booking baru membuat booking `pending` + 1 invoice `unpaid` dengan Snap token (mock Midtrans).
2. Dua booking bersamaan pada kamar yang sama: yang kedua ditolak.
3. Webhook dengan signature salah -> 403 dan tidak ada perubahan data.
4. Webhook `settlement` dikirim dua kali -> hanya satu kali efek (idempotent).
5. Setelah bayar pertama: booking `active`, kamar `occupied`, `next_billing_date = start_date + 1 bulan`.
6. `billing:run` pada H-7 membuat invoice baru, dan dijalankan dua kali tidak membuat invoice dobel.
7. Reminder terkirim tepat pada H-7, H-3, H-1.
8. Invoice telat 3 hari masih aman, hari ke-4 booking `ended` dan kamar `available`.
9. "Berhenti sewa": tidak ada invoice baru, booking `ended` tepat di `next_billing_date`.
10. Booking `pending` tidak dibayar > 1 hari -> `cancelled`.
11. Tanggal 31 Januari + 1 bulan = 28/29 Februari (no overflow).
12. Penyewa A tidak bisa melihat invoice penyewa B. Pemilik A tidak bisa mengedit kos pemilik B.
13. Callback Google (mock Socialite), user baru: dibuat dengan `email_verified_at` terisi, `password` null, role sesuai session (default `tenant`), dan langsung login.
14. Callback Google dengan email yang sudah terdaftar dan terverifikasi oleh Google: `google_id` tertaut ke user lama, tidak ada user duplikat, role tidak berubah.
15. Callback Google dengan email sudah terdaftar tapi email tidak terverifikasi oleh Google: ditolak, tidak ada perubahan data.
16. `?role=admin` (atau nilai asing lain) pada redirect Google diabaikan dan user baru menjadi `tenant`.
17. User tanpa `phone` mencoba booking: diarahkan ke "Lengkapi profil" dan booking tidak dibuat.
18. Kasus §7.1 (seeder): tanpa filter harga mulai dari Rp 800.000. Filter AC memunculkan properti dengan harga mulai dari Rp 1.500.000. Filter AC + harga maks Rp 1.200.000 tidak memunculkan properti. Halaman detail menampilkan 3 kelompok dengan sisa kamar yang benar.
19. Form tambah massal 15 kamar membuat 15 kamar. Kalau satu nama bentrok, tidak ada kamar yang tersimpan (atomik).
20. Pemilik B tidak bisa tambah massal atau ubah massal kamar milik pemilik A. Ubah harga massal tidak mengubah `price_monthly` booking yang sudah ada.

## 14. Risiko dan Mitigasi

| Risiko | Mitigasi |
|---|---|
| Penyewa lupa bayar | Reminder berlapis dan masa tenggang 3 hari |
| Webhook gagal atau terlambat | Handler idempotent, backlog: tombol cek status manual ke API Midtrans |
| Double booking | Row lock + partial unique index |
| Pembayaran masuk setelah booking ditutup | Invoice tetap `paid`, booking tidak dihidupkan lagi, ditandai untuk refund manual admin |
| Listing palsu atau tidak akurat | Moderasi admin |
| Akun diambil alih lewat penautan Google | Auto-link hanya jika email terverifikasi oleh Google, role tidak berubah saat link, `admin` tidak bisa dibuat lewat Google |

## 15. Pertanyaan Terbuka (belum diputuskan, JANGAN diasumsikan oleh agent)

1. Dana sewa masuk ke akun siapa, dan bagaimana penyaluran ke pemilik (manual atau Midtrans Iris)?
2. Apakah ada service fee untuk platform, atau deposit untuk penyewa?
3. Apakah invoice bulan pertama perlu prorata kalau `start_date` bukan awal bulan? (Default MVP: tidak ada prorata, periode penuh 1 bulan dari `start_date`.)
4. Kebijakan refund kalau penyewa berhenti di tengah periode? (Default MVP: tidak ada refund.)
5. Apakah pemilik perlu verifikasi identitas sebelum listing terbit? (Default MVP: tidak, moderasi manual admin.)
6. Apakah satu akun bisa menjadi penyewa sekaligus pemilik? (Default MVP: peran dipilih saat daftar dan hanya admin yang bisa mengubahnya.)

---

## 16. Panduan untuk AI Agent

### Aturan kerja
- Baca seluruh PRD ini dulu. Kerjakan sesuai urutan milestone di bagian 12.
- Jangan membangun hal di daftar Non-Tujuan (bagian 3).
- Untuk poin di Pertanyaan Terbuka, pakai default MVP yang tertulis dan beri komentar `// TODO(PRD §15)` di kode, jangan mengarang kebijakan sendiri.
- Perubahan skema DB selalu lewat migration baru. Jangan edit migration yang sudah dijalankan kecuali di tahap awal M1.
- Setiap fitur baru disertai test. Jalankan test suite sebelum menyatakan tugas selesai.
- Commit kecil dan bermakna per langkah.

### Laravel Boost
- Boost terpasang sebagai dev dependency. Instalasi: `composer require laravel/boost --dev` lalu `php artisan boost:install`. Jalankan ulang bila stack berubah (upgrade Laravel, tambah package besar).
- JANGAN menebak versi PHP, Laravel, atau package yang terpasang. Ambil dari tool informasi aplikasi Boost sebelum menulis kode.
- Cari API framework lewat tool pencarian dokumentasi Boost supaya sesuai versi yang terpasang, bukan dari ingatan.
- Cek skema database lewat Boost sebelum menulis migration atau query.
- Pembagian peran: PRD ini = aturan produk. Boost = fakta teknis tentang versi dan API framework. Perilaku produk yang bentrok dengan keduanya, ikuti PRD dan tanyakan ke pemilik project.
- Boost hanya untuk development: jangan di-deploy ke produksi (`composer install --no-dev`).

### Konvensi kode
- Ikuti Laravel conventions dan PSR-12. Format dengan `./vendor/bin/pint`.
- Validasi pakai Form Request. Otorisasi pakai Policy.
- Query: eager loading, hindari N+1. Gunakan scope di model untuk filter katalog.
- Nama tabel, kolom, dan kode dalam bahasa Inggris. Teks UI dan pesan error dalam bahasa Indonesia.
- Uang: integer rupiah, format tampilan dengan `number_format($x, 0, ',', '.')`.
- Tanggal: simpan sebagai `date`/`timestamp`, tampilkan dengan `translatedFormat()`.

### Hal yang dilarang
- Jangan menaruh logika billing di controller, view, atau model event. Semua lewat `BillingService`.
- Jangan commit `.env`, server key Midtrans, atau kredensial apa pun.
- Jangan mem-bypass verifikasi signature webhook, bahkan di development.
- Jangan mengubah status booking, invoice, atau kamar di luar `DB::transaction`.
- Jangan menambah dependency besar (SPA framework, package payment lain, provider OAuth lain) tanpa persetujuan. Dependency yang sudah disetujui: `midtrans/midtrans-php`, `laravel/socialite`, `laravel/breeze` (dev), `laravel/boost` (dev).
- Jangan menyimpan token Google dan jangan membuat user `admin` lewat jalur registrasi atau OAuth.

### Environment
```env
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kos_app
DB_USERNAME=postgres
DB_PASSWORD=
QUEUE_CONNECTION=database
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=${APP_URL}/auth/google/callback
```

`config/services.php`:
```php
'midtrans' => [
    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
],

'google' => [
    'client_id'     => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect'      => env('GOOGLE_REDIRECT_URI'),
],
```

Setup Google: buat OAuth Client ID tipe "Web application" di Google Cloud Console, lalu daftarkan redirect URI lokal (`http://localhost:8000/auth/google/callback`) dan produksi. Scope default (`openid`, `profile`, `email`) sudah cukup.

### Perintah berguna
```bash
composer require laravel/socialite
composer require laravel/boost --dev && php artisan boost:install
php artisan migrate --seed
php artisan billing:run          # jalankan siklus billing manual
php artisan schedule:work        # simulasi scheduler di lokal
php artisan queue:work           # proses notifikasi
php artisan test
./vendor/bin/pint
```
Cron produksi: `* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1`

Webhook lokal: expose dengan ngrok atau cloudflared, lalu isi Payment Notification URL di dashboard Midtrans dengan `https://<domain>/api/midtrans/webhook`.

### Definisi selesai (Definition of Done)
- Acceptance criteria milestone terpenuhi.
- Test terkait lulus dan tidak ada test lain yang rusak.
- Tidak ada secret di repo (termasuk Google client secret).
- Kode terformat (Pint) dan tidak ada N+1 di halaman yang disentuh.
