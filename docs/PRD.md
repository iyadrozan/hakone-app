# Hakone

## Project Overview

Hakone adalah aplikasi web manajemen properti sewa berbasis Laravel 13 dan Vue 3 yang ditujukan untuk pemilik kos, kontrakan, dan apartemen di Indonesia.

Masalah yang diselesaikan: owner properti sering kelola penyewa, tagihan, dan pembayaran secara manual via Whatsapp dan spreadsheet — tidak efisien dan rawan human error.

Hakone menyediakan sistem terpusat untuk kelola properti, unit, penyewa, tagihan, dan pembayaran online via Midtrans, dilengkapi notifikasi Whatsapp otomatis via Fonnte.

## User Persona

### Owner (Admin)

Pemilik properti yang menyewakan kos atau apartemen.

- Tujuan: kelola semua properti, unit, dan penyewa dari satu dashboard
- Pain Point: selama ini pakai WhatsApp + spreadsheet, sering lupa tagihan
- Kebutuhan utama: lihat status semua unit sekaligus, buat tagihan dengan cepat, tahu siapa yang sudah bayar dan belum

### Penyewa (Renter)

Penghuni unit yang menyewa.

- Tujuan: lihat tagihan bulanan dan bayar secara online
- Pain Point: transfer manual dan harus konfirmasi pembayaran lewat chat
- Kebutuhan utama: notifikasi tagihan otomatis, bayar langsung dari link, dapat bukti pembayaran digital

## Tech Stack

**Backend**

- Laravel 13 (PHP 8.5.5)
- MySQL 8.4
- Redis (qeue dan cache)
- Laravel Sanctum (auth)
- Pest (testing)

**Frontend**

- Vue 3 (Composition API)
- Inertia.js 2
- Tailwind CSS
- shadcn-vue (component library)

**Infrastructure**

- DigitalOcean Droplet (Ubuntu 24.04)
- Nginx
- GitHub Actions (CI/CD)

**Third-party Services**

- Midtrans (payment gateway, Snap mode)
- Fonnte (WhatsApp notification API)

**Development Tools**

- Laravel Debugbar (dev only)
- Larastan level 5 (static analysis)
- k6 (load testing)

## Data Models

### users

- id, name, email, password
- role: enum('owner', 'renter')
- timestamps

### properties

- id, owner_id (FK: users)
- name, slug, address, city
- description, photo
- timestamps

### units

- id, property_id (FK: properties)
- name, floor, type
- price (decimal, per bulan)
- status: enum('available', 'occupied')
- photo
- timestamps

### renters

- id, unit_id (FK: units), user_id (FK: users)
- start_date, end_date (nullable)
- status: enum('active', 'inactive')
- emergency_contact, notes
- timestamps

### transactions

- id, renter_id (FK: renters)
- invoice_number (unique)
- amount (decimal)
- due_date
- status: enum('pending', 'paid', 'overdue', 'cancelled')
- midtrans_order_id (nullable)
- midtrans_payment_type (nullable)
- paid_at (nullable, timestamp)
- timestamps

**Relasi:**

- User (owner) → has many Properties
- Property → has many Units
- Unit → has many Renters (historical), has one active Renter
- Renter → has many Transactions
- User (renter) → has one active Renter record

## Core Features

### Authentication & Multi-Role

- Login dengan email dan password
- Dua role: owner dan renter
- Setelah login, owner diarahkan ke dashboard owner
- Setelah login, renter diarahkan ke dashboard renter
- Semua route dilindungi middleware auth + role

### Dashboard Owner

- Tampilkan ringkasan: total properti, total unit, unit terisi,
  unit kosong, total penyewa aktif
- Tampilkan transaksi terbaru yang perlu perhatian (overdue atau pending)

### Manajemen Properties (Owner only)

- CRUD properti: nama, alamat, kota, deskripsi, foto
- Slug auto-generate dari nama properti
- Properti hanya bisa dilihat dan dikelola oleh owner yang membuatnya

### Manajemen Units (Owner only)

- CRUD unit: nama, lantai, tipe, harga per bulan, foto, status
- Status unit otomatis berubah menjadi 'occupied' saat ada renter aktif
- Status unit otomatis kembali ke 'available' saat renter di-nonaktifkan

### Manajemen Renters (Owner only)

- Tambah renter: pilih unit available, pilih atau buat user baru
- Satu unit hanya boleh punya satu renter aktif di waktu yang sama
- Nonaktifkan renter: set end_date, status ke inactive, unit kembali available
- History renter per unit bisa dilihat

### Invoicing & Payment

- Owner buat invoice manual untuk renter: pilih renter, set amount dan due_date
- Invoice number auto-generate dengan format: INV-[YEAR]-[INCREMENT]
- Renter bisa bayar invoice via Midtrans Snap dari link yang dikirim
- Webhook Midtrans update status transaksi otomatis setelah pembayaran berhasil
- Status transaksi: pending → paid (setelah bayar) atau overdue (lewat due_date)

### Notifikasi WhatsApp

- Kirim notifikasi ke renter saat invoice dibuat (via Fonnte)
- Kirim konfirmasi ke renter saat pembayaran berhasil
- Semua notifikasi dikirim via Laravel Queue (async, tidak block response)

### Dashboard Renter

- Lihat daftar invoice: pending, paid, overdue
- Klik bayar → redirect ke Midtrans Snap
- Lihat history pembayaran

## User Flows

### Flow: Owner Tambah Penyewa Baru

1. Owner buka halaman Units, cari unit dengan status 'available'
2. Klik "Tambah Penyewa" pada unit tersebut
3. Isi form: nama penyewa, email, no HP, tanggal mulai sewa
4. Sistem cek: apakah email sudah ada di database?
    - Jika ada: gunakan user yang ada
    - Jika tidak ada: buat user baru dengan role 'renter', kirim password sementara
5. Buat record renter baru dengan status 'active'
6. Update status unit menjadi 'occupied'
7. Redirect ke halaman detail unit, tampilkan flash success

### Flow: Owner Buat Invoice

1. Owner buka halaman Renters atau detail Renter
2. Klik "Buat Invoice"
3. Isi form: amount, due_date, catatan (opsional)
4. Sistem generate invoice_number otomatis
5. Simpan transaksi dengan status 'pending'
6. Queue: kirim notifikasi WhatsApp ke nomor renter
7. Tampilkan halaman detail transaksi dengan link pembayaran

### Flow: Renter Bayar Invoice

1. Renter terima notifikasi WhatsApp berisi link invoice
2. Renter login ke dashboard
3. Lihat invoice dengan status 'pending', klik "Bayar"
4. Redirect ke Midtrans Snap (popup atau redirect)
5. Selesaikan pembayaran di Midtrans
6. Midtrans kirim webhook ke endpoint Hakone
7. Sistem verifikasi signature webhook
8. Update status transaksi menjadi 'paid', isi paid_at
9. Queue: kirim notifikasi konfirmasi WhatsApp ke renter

## Out of Scope (Versi 1)

Fitur-fitur berikut sengaja tidak dibangun di versi pertama Hakone:

- ❌ Mobile app (Android/iOS) — hanya web responsive
- ❌ Multi-bahasa — hanya Bahasa Indonesia
- ❌ Laporan keuangan lanjutan (grafik, export PDF/Excel)
- ❌ Notifikasi email — hanya WhatsApp
- ❌ Sistem rating atau review dari penyewa
- ❌ Integrasi dengan marketplace properti (Rumah123, OLX)
- ❌ Multi-currency — hanya Rupiah (IDR)
- ❌ Fitur chat antara owner dan renter di dalam app
- ❌ Auto-generate invoice bulanan (invoicing manual di v1)

## Non-functional Requirements

**Security**

- Semua route dilindungi auth middleware
- Authorization: owner hanya bisa akses data miliknya sendiri
- CSRF protection aktif untuk semua form
- Webhook Midtrans diverifikasi dengan SHA512 signature
- Input validation di semua endpoint via Form Request

**Performance**

- Eager loading wajib untuk semua relasi yang ditampilkan di halaman index
- Index database pada kolom: owner_id, property_id, unit_id, renter_id, status
- Queue untuk semua operasi notifikasi WhatsApp

**Code Quality**

- Thin controller — logika bisnis di Service class
- Semua fitur utama punya feature test (Pest)
- Tidak ada kredensial hardcoded di kode (pakai .env)
