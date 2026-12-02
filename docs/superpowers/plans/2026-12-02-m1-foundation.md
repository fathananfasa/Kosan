# M1 Fondasi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans. Steps use checkbox (`- [ ]`) syntax.

**Goal:** Fondasi platform kos: skema DB lengkap, auth email + Google, profil, CRUD properti/kamar/foto/fasilitas, tambah & ubah kamar massal, seeder demo §7.1.

**Architecture:** Monolith Laravel 13 + Blade/Tailwind (Breeze). Status sebagai string + PHP backed enum. Partial unique index ditulis raw SQL agar valid di PostgreSQL dan SQLite test. Logika bisnis di Form Request + controller tipis; otorisasi via Policy.

**Tech Stack:** PHP 8.5, Laravel 13.17, PostgreSQL 18, Breeze Blade, Socialite, PHPUnit, Pint.

**Spec:** `kosan.md` (PRD v1.1, khusus §5–§7, §12 M1, §13 #12–#20, §16)

## Global Constraints
- UI & pesan error Bahasa Indonesia; nama tabel/kolom/kode Inggris.
- Uang: integer rupiah. Tanggal: `date`/`timestamp`, tampil `translatedFormat()`.
- `APP_TIMEZONE=Asia/Jakarta` (sudah di `.env`, JANGAN diubah).
- `.env` JANGAN disentuh. DB dev: pgsql `kosan`. Test: sqlite `:memory:`.
- Dependency disetujui: `laravel/socialite` (M1). Jangan tambah lain.
- Jangan buat user `admin` lewat registrasi/OAuth.
- Semua ubah status booking/invoice/kamar dalam `DB::transaction`.
- Validasi Form Request, otorisasi Policy, Pint sebelum commit.
- `password` nullable; akun Google tanpa password.
- Rate limit login & callback Google.

## Review Focus
- Nama kamar bentrok di tengah proses massal → tidak boleh ada kamar tersimpan (atomik).
- Pemilik lain mengirim `room_id`/`property_id` orang lain → harus 403/404, bukan sukses.
- Upload file selain jpg/png/webp atau > 4 MB → ditolak, tidak tersimpan.
- Google callback tanpa email terverifikasi → tidak menautkan, tidak membuat user.
- `?role=admin` / nilai asing → user baru jadi `tenant`.

---

### Task 1: Skema users + role enum
**Files:** Create `app/Enums/UserRole.php`, migration `add_profile_fields_to_users`, modify `app/Models/User.php`, `database/factories/UserFactory.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`. Test `tests/Feature/Auth/RegistrationTest.php` + `tests/Unit/UserRoleTest.php`.
**Produces:** `UserRole::Tenant|Owner|Admin` (`: string`), User fillable `role, phone, google_id, avatar_url`, casts `role => UserRole::class`, method `hasCompletedProfile(): bool` (phone tidak null).
**Steps:** tulis test role/registrasi → RED → migration + enum + model → GREEN → commit.

### Task 2: Skema properti & kamar
**Files:** migrations `create_properties_table`, `create_rooms_table`, `create_facilities_table`, `create_facility_room_table`, `create_room_photos_table`; models `Property, Room, Facility, RoomPhoto`; enums `PropertyType, GenderType, RoomStatus`; factories. Test `tests/Feature/Schema/RoomSchemaTest.php`.
**Produces:** relasi `Property->rooms()`, `Room->property()/facilities()/photos()`, `Room->price_monthly:int`, unique `(property_id,name)`, pivot PK komposit, index kota/harga/status.

### Task 3: Skema booking & invoice
**Files:** migrations `create_bookings_table`, `create_invoices_table`; models `Booking, Invoice`; enums `BookingStatus, InvoiceStatus`. Test `tests/Feature/Schema/BookingSchemaTest.php`.
**Produces:** partial unique index `bookings_one_live_per_room`; unique `(booking_id, period_start)`; relasi + casts.
**Test inti:** dua booking `pending` untuk satu kamar → query kedua melempar `QueryException`; booking `ended` kedua boleh.

### Task 4: Seeder fasilitas
**Files:** `database/seeders/FacilitySeeder.php`, update `DatabaseSeeder`. Test `tests/Feature/FacilitySeederTest.php`.
**Produces:** 10 fasilitas §12 (AC, Kamar mandi dalam, WiFi, Kasur, Lemari, Meja, Dapur, Parkir motor, Parkir mobil, Listrik termasuk), idempotent (`updateOrCreate`).

### Task 5: Registrasi dengan peran & telepon
**Files:** `RegisteredUserController`, `app/Http/Requests/Auth/RegisterRequest.php`, `resources/views/auth/register.blade.php`. Test `tests/Feature/Auth/RegistrationTest.php`.
**Produces:** pilih `tenant|owner` + `phone` wajib; `admin` ditolak.

### Task 6: Google OAuth
**Files:** `composer require laravel/socialite`; `config/services.php` (+google); `app/Http/Controllers/Auth/GoogleAuthController.php`; routes; `resources/views/auth/login.blade.php` tombol Google; test `tests/Feature/Auth/GoogleAuthTest.php`.
**Produces:** `GET /auth/google/redirect?role=`, `GET /auth/google/callback`. Aturan §6.6 persis: whitelist role, link hanya email_verified, user baru `password=null`, `google_id` unik, token tidak disimpan, throttle.

### Task 7: EnsureProfileComplete + lengkapi profil
**Files:** `app/Http/Middleware/EnsureProfileComplete.php`, `app/Http/Controllers/ProfileCompletionController.php`, view `profile/complete.blade.php`, `bootstrap/app.php` alias, route. Test `tests/Feature/ProfileCompletionTest.php`.
**Produces:** middleware alias `profile.complete`; user tanpa phone diarahkan ke `profile.complete.show`; update menyimpan phone lalu kembali.

### Task 8: Password akun Google
**Files:** `app/Http/Controllers/Auth/PasswordController.php`, `resources/views/profile/partials/update-password-form.blade.php`, `app/Http/Requests/ProfileUpdateRequest.php` (phone/google). Test `tests/Feature/Auth/PasswordUpdateTest.php`.
**Produces:** bila `password === null`, form "Buat password" tanpa field password lama; bila ada password, perilaku Breeze tetap.

### Task 9: CRUD properti pemilik
**Files:** `app/Http/Controllers/Owner/PropertyController.php`, `app/Http/Requests/Owner/{Store,Update}PropertyRequest.php`, `app/Policies/PropertyPolicy.php`, views `owner/properties/*`, routes `/owner/properties`. Test `tests/Feature/Owner/PropertyTest.php`.
**Produces:** CRUD + `publish`/`unpublish`; slug unik; policy kepemilikan; route `owner.properties.*`.

### Task 10: CRUD kamar + fasilitas + foto
**Files:** `Owner/RoomController`, `StoreRoomRequest`/`UpdateRoomRequest`, `RoomPolicy`, views, `app/Services/RoomPhotoService.php` (simpan/hapus). Test `tests/Feature/Owner/RoomTest.php`.
**Produces:** nama unik per properti, sync fasilitas, multi-upload foto (jpg/png/webp ≤4MB, disk public, `sort`), guard hapus bila ada booking live.

### Task 11: Tambah kamar massal
**Files:** `Owner/RoomBulkController`, `StoreBulkRoomsRequest`, view form massal, route. Test `tests/Feature/Owner/BulkRoomTest.php` (#19).
**Produces:** `{prefix} {nomor}` × N (maks 50) dalam satu transaksi; bentrok nama → 0 tersimpan.

### Task 12: Ubah kamar massal
**Files:** `RoomBulkController@update`, `UpdateBulkRoomsRequest`, view bulk-edit. Test `tests/Feature/Owner/BulkRoomTest.php` (#20).
**Produces:** ubah harga dan/atau tambah/hapus fasilitas untuk kamar terpilih; hanya kamar milik pemilik; tidak menyentuh `bookings.price_monthly`.

### Task 13: Seeder demo §7.1
**Files:** `database/seeders/DemoPropertySeeder.php`, update `DatabaseSeeder`. Test `tests/Feature/DemoPropertySeederTest.php`.
**Produces:** 1 kos + 15 kamar A1–A5/B1–B5/C1–C5 + fasilitas + harga 800k/1,1jt/1,5jt + owner demo.

### Task 14: UI Indonesia, dashboard peran, gerbang akhir
**Files:** `resources/views/layouts/navigation.blade.php`, `dashboard.blade.php`, auth views, `app/Http/Controllers/DashboardController.php`, routes. Test `tests/Feature/DashboardTest.php`.
**Produces:** teks UI Indonesia, dashboard owner menampilkan tautan properti, tenant placeholder. Lalu `pint --dirty` + full suite.

## Acceptance (PRD M1)
- Pemilik bisa daftar kos dengan kamar lengkap fasilitas & foto.
- Kos 15 kamar 3 kelompok harga lewat form massal.
- Login email maupun Google berhasil.
- Test #12–#20 yang relevan M1 lulus; suite hijau.
