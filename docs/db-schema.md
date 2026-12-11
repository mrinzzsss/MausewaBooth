# Database Schema — MAUSEWABOOTH

Versi 1.0 · 11 Desember 2026 · Acuan: [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) (F01–F06, NFT01–NFT04, NFQ01–NFQ04), [PRD.md](PRD.md) v1.1, file diagram `UML` (ERD, Use Case UC01–UC15, Activity 2, Sequence, Class). Dokumen ini telah disetujui tim sebagai baseline migrasi (SETUP-05, SETUP-09). Temuan dan asumsi yang perlu dibahas ada di [catatan.md](catatan.md). Riwayat perubahan ada di bagian 6.

## 1. Deskripsi Singkat Project

MAUSEWABOOTH adalah sistem informasi penyewaan *booth* dan *backdrop* berbasis web dengan konsep *self-service* (B2C) untuk usaha MAU SEWA BOOTH. Penyewa melihat katalog, mengecek ketersediaan unit per tanggal, membuat pesanan, lalu membayar lunas lewat transfer manual dan mengunggah bukti transfer. Admin/Owner memvalidasi pesanan dan pembayaran; saat disetujui, sistem mengunci stok per tanggal, lalu menerbitkan invoice dan surat jalan otomatis. Pesanan yang tidak dikonfirmasi dalam 1x24 jam kedaluwarsa otomatis. Tim logistik tidak punya akses sistem dan hanya menerima surat jalan. Skema ini mendukung MVP: akun, katalog, kalender stok, pesanan, pembayaran, invoice, surat jalan, dan laporan keuangan.

## 2. Konvensi Tabel

Stack: Laravel (starter kit React resmi) + MySQL 8, InnoDB, utf8mb4. Lihat `DB-OI-02` di [catatan.md](catatan.md) (setara `OI-01` di [PRD.md](PRD.md)).

- **Nama tabel:** bahasa Inggris, `snake_case`, jamak (`orders`, `order_items`).
- **Primary key:** `id` BIGINT UNSIGNED auto-increment.
- **Foreign key:** `<tabel_tunggal>_id`. Untuk FK ke `users` dengan peran khusus, namanya menjelaskan perannya (`validated_by`, `created_by`).
- **Timestamp:** `created_at` dan `updated_at` (TIMESTAMP) di semua tabel. Zona waktu aplikasi `Asia/Jakarta`.
- **Soft delete:** tidak dipakai di MVP. Barang dinonaktifkan lewat `is_active` (F03). Pesanan dan pembayaran tidak pernah dihapus; pembatalan, penolakan, dan kedaluwarsa dicatat sebagai status.

**Aturan tipe data**

| Jenis | Tipe | Catatan |
| --- | --- | --- |
| Uang | BIGINT UNSIGNED | Rupiah utuh, tanpa desimal |
| Jumlah dan stok | INT UNSIGNED | Jumlah barang, hari, dan unit terkunci |
| Status, peran, dan format | VARCHAR(20) | Dipetakan ke PHP backed enum di `app/Enums/`. Tidak memakai tipe ENUM MySQL agar menambah nilai tidak butuh migrasi |
| Boolean | BOOLEAN (TINYINT(1)) | Prefiks `is_` |
| Tanggal sewa | DATE | `start_date`, `end_date`, `setup_date`, `teardown_date`, `lock_date` dalam WIB |
| Path file | VARCHAR(255) | Path relatif di storage (foto barang, bukti transfer, PDF) |

**Peran pengguna (`users.role`)**

| Nilai | Arti |
| --- | --- |
| `tenant` | Penyewa (B2C). Memakai portal penyewa |
| `admin` | Admin/Owner. Memakai *dashboard back-end* |

Peran disimpan sebagai satu kolom; tidak ada tabel roles/permissions terpisah. Pengecekan lewat Gate/Policy Laravel, bukan membandingkan string peran langsung.

**Status pesanan (`orders.status`)**

| Nilai | Arti | Diubah oleh |
| --- | --- | --- |
| `pending_confirmation` | Menunggu Konfirmasi, status awal saat checkout | Sistem (checkout) |
| `approved` | Disetujui, stok terkunci, invoice dan surat jalan terbit | Admin/Owner |
| `rejected` | Ditolak, alasan wajib diisi | Admin/Owner |
| `cancelled` | Dibatalkan penyewa, hanya dari `pending_confirmation` | Penyewa |
| `expired` | Kedaluwarsa, lewat `expires_at` tanpa konfirmasi | Scheduler |
| `completed` | Selesai, teardown sudah dilaporkan logistik | Admin/Owner |

## 3. Daftar Tabel

### Tabel: `users` (mendukung UC01, UC02, NFQ02)

Semua akun: Penyewa dan Admin/Owner. Peran disimpan sebagai satu kolom.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| name | VARCHAR(100) | NOT NULL | |
| email | VARCHAR(255) | NOT NULL, UNIQUE | Dipakai untuk login (UC02) |
| phone | VARCHAR(20) | NULL | No. HP. Wajib untuk `tenant` (tampil di surat jalan), divalidasi di aplikasi |
| password | VARCHAR(255) | NOT NULL | Hash bcrypt/argon2 (NFQ02) |
| role | VARCHAR(20) | NOT NULL, default `tenant` | `tenant`, `admin` |
| remember_token | VARCHAR(100) | NULL | Bawaan Laravel |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`role`).
- Registrasi publik (UC01) selalu membuat `role = tenant`. Akun `admin` dibuat lewat seeder atau registrasi yang dilindungi kode otorisasi (catatan di Sequence "Registrasi Admin/Owner"), dan `role` tidak pernah diterima dari input form.

### Tabel: `categories` (mendukung UC03, UC09)

Kategori barang, misalnya *Booth* dan *Backdrop*.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| name | VARCHAR(50) | NOT NULL, UNIQUE | |
| created_at, updated_at | TIMESTAMP | | |

### Tabel: `items` (mendukung F01, F03, UC03, UC04, UC09)

Barang yang disewakan (*booth*, *backdrop*).

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| category_id | BIGINT UNSIGNED | FK → categories.id, NOT NULL, restrict on delete | Kategori berisi barang tidak bisa dihapus |
| name | VARCHAR(100) | NOT NULL, UNIQUE | |
| description | TEXT | NULL | |
| price_per_day | BIGINT UNSIGNED | NOT NULL | Harga sewa per hari |
| total_stock | INT UNSIGNED | NOT NULL, default 0 | Jumlah unit fisik yang dimiliki |
| photo_path | VARCHAR(255) | NULL | Foto barang di storage |
| is_active | BOOLEAN | NOT NULL, default true | Nonaktif = hilang dari katalog publik (F03) |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`category_id`, `is_active`) untuk katalog publik.
- Katalog publik membaca tabel yang sama, jadi perubahan harga, stok, atau foto langsung tampil (F03).

### Tabel: `orders` (mendukung F02, F04, UC05, UC06, UC08, UC10, UC11, NFQ03)

Pesanan sewa untuk satu event. Satu pesanan bisa berisi beberapa barang dengan rentang tanggal sewa yang sama.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL, restrict on delete | Penyewa pembuat pesanan (`role = tenant`) |
| validated_by | BIGINT UNSIGNED | FK → users.id, NULL | Admin yang menyetujui, menolak, atau menandai selesai (`role = admin`) |
| code | VARCHAR(20) | NOT NULL, UNIQUE | Kode pesanan, format `MSB-YYMMDD-NNN` (misal `MSB-261203-007`) |
| event_name | VARCHAR(150) | NOT NULL | |
| start_date | DATE | NOT NULL | Tanggal mulai sewa |
| end_date | DATE | NOT NULL | Tanggal selesai sewa, ≥ `start_date` |
| setup_date | DATE | NOT NULL | Tanggal pemasangan oleh logistik |
| teardown_date | DATE | NOT NULL | Tanggal pembongkaran oleh logistik |
| location_address | TEXT | NOT NULL | Alamat lokasi event |
| total_price | BIGINT UNSIGNED | NOT NULL | Jumlah `order_items.subtotal` |
| status | VARCHAR(20) | NOT NULL, default `pending_confirmation` | Lihat tabel status di bagian 2 |
| rejection_reason | TEXT | NULL | Wajib saat `rejected` (UC11) |
| expires_at | TIMESTAMP | NOT NULL | `created_at` + 24 jam. Batas konfirmasi Admin/Owner |
| validated_at | TIMESTAMP | NULL | Waktu disetujui atau ditolak |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`status`, `expires_at`) untuk scheduler kedaluwarsa; (`user_id`, `created_at`) untuk halaman "Pesanan Saya"; (`status`, `start_date`) untuk daftar pesanan admin dan laporan.
- Aturan urutan tanggal (divalidasi di aplikasi): `setup_date` ≤ `start_date` ≤ `end_date` ≤ `teardown_date`, dan `start_date` tidak boleh di masa lalu.
- Aturan peran (divalidasi di service, bukan constraint database): `user_id` harus `role = tenant`, `validated_by` harus `role = admin`.
- Stok **tidak** dikunci saat checkout. Penguncian terjadi saat Admin/Owner menyetujui pesanan (F04), lewat `stock_locks`.
- Konfirmasi hanya boleh dilakukan bila `status = pending_confirmation` dan `expires_at` belum lewat. Pemeriksaan ini dilakukan ulang di dalam transaksi persetujuan.

### Tabel: `order_items` (mendukung F02, UC05)

Barang dalam satu pesanan, dengan salinan nama dan harga saat checkout.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, cascade on delete | |
| item_id | BIGINT UNSIGNED | FK → items.id, NOT NULL, restrict on delete | |
| item_name | VARCHAR(100) | NOT NULL | Salinan nama barang untuk invoice dan surat jalan |
| qty | INT UNSIGNED | NOT NULL | Minimal 1 |
| unit_price | BIGINT UNSIGNED | NOT NULL | Salinan `items.price_per_day` saat checkout |
| rental_days | INT UNSIGNED | NOT NULL | `end_date − start_date + 1` |
| subtotal | BIGINT UNSIGNED | NOT NULL | `unit_price × qty × rental_days` |
| created_at, updated_at | TIMESTAMP | | |

- Unique: (`order_id`, `item_id`). Barang yang sama dalam satu pesanan digabung menjadi satu baris dengan `qty` lebih besar.

### Tabel: `stock_locks` (mendukung F01, F04, UC04, UC10, NFQ01, NFQ03)

Kalender stok. Satu baris = jumlah unit satu barang yang terkunci oleh satu pesanan pada satu tanggal. Diisi hanya saat pesanan disetujui.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| item_id | BIGINT UNSIGNED | FK → items.id, NOT NULL, restrict on delete | |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, cascade on delete | |
| lock_date | DATE | NOT NULL | Satu baris per tanggal dalam rentang terkunci |
| locked_qty | INT UNSIGNED | NOT NULL | Minimal 1 |
| created_at, updated_at | TIMESTAMP | | |

- Unique: (`order_id`, `item_id`, `lock_date`).
- Index: (`item_id`, `lock_date`) untuk cek ketersediaan (NFQ01).
- Rumus ketersediaan: `sisa = items.total_stock − SUM(locked_qty)` per tanggal; barang tersedia bila `sisa ≥ qty` untuk **setiap** tanggal dalam rentang.
- Mekanisme anti *double booking* (NFQ03): di dalam `DB::transaction()`, baris `items` yang dipesan dikunci dengan `lockForUpdate()` (diurutkan berdasarkan `id` agar tidak *deadlock*), lalu sisa stok dihitung ulang dan baris `stock_locks` disisipkan. Mengunci baris `items` dipakai karena tanggal yang belum punya baris `stock_locks` tidak bisa dikunci.
- Rentang tanggal yang dikunci: `setup_date` sampai `teardown_date` (keputusan `DB-OI-03` pilihan B di [catatan.md](catatan.md)), agar unit tidak bisa dipesan selama masih terpasang di lokasi. Harga tetap dihitung dari `start_date` sampai `end_date` (`rental_days`). Cek ketersediaan saat checkout juga memakai rentang `setup_date`–`teardown_date`.

### Tabel: `payments` (mendukung F02, F04, UC05, UC10)

Bukti transfer pelunasan. Dibayar lunas saat checkout, satu pembayaran per pesanan.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, UNIQUE, restrict on delete | Satu pesanan satu pembayaran |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL | Penyewa yang membayar |
| amount | BIGINT UNSIGNED | NOT NULL | Nominal yang ditransfer; harus sama dengan `orders.total_price` |
| sender_name | VARCHAR(100) | NOT NULL | Nama pemilik rekening pengirim |
| sender_bank | VARCHAR(50) | NOT NULL | Bank pengirim |
| transferred_at | DATE | NOT NULL | Tanggal transfer menurut penyewa |
| proof_path | VARCHAR(255) | NOT NULL | Foto bukti transfer. Hanya gambar, ukuran dibatasi di aplikasi |
| status | VARCHAR(20) | NOT NULL, default `pending` | `pending` (Menunggu Validasi), `valid`, `rejected` |
| note | TEXT | NULL | Catatan admin saat menolak |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`status`, `created_at`) untuk daftar pembayaran menunggu validasi dan laporan.
- Status pembayaran berubah bersama status pesanan dalam satu transaksi: pesanan `approved` → pembayaran `valid`; pesanan `rejected` → pembayaran `rejected`.

### Tabel: `invoices` (mendukung F05, UC07, UC12)

Invoice digital. Dibuat otomatis saat pesanan disetujui, sudah berstatus lunas.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, UNIQUE, restrict on delete | Satu pesanan maksimal satu invoice |
| invoice_number | VARCHAR(30) | NOT NULL, UNIQUE | Format `INV-YYMMDD-NNN` |
| issued_date | DATE | NOT NULL | Tanggal terbit |
| total_amount | BIGINT UNSIGNED | NOT NULL | Salinan `orders.total_price` |
| file_path | VARCHAR(255) | NULL | PDF invoice. NULL bila belum di-generate |
| created_at, updated_at | TIMESTAMP | | |

- Tidak ada kolom status bayar atau total dibayar karena pembayaran selalu lunas sebelum invoice terbit.
- Penyewa hanya boleh mengunduh invoice pesanan miliknya; dicek lewat `orders.user_id` (UC07).

### Tabel: `logistics_crews` (mendukung F05, UC13)

Master data tim lapangan/logistik. Tidak punya akun dan tidak bisa login; hanya dipakai sebagai penerima surat jalan.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| name | VARCHAR(100) | NOT NULL | Nama petugas atau tim |
| phone | VARCHAR(20) | NOT NULL | Kontak |
| created_at, updated_at | TIMESTAMP | | |

### Tabel: `delivery_notes` (mendukung F05, UC12, UC13)

Surat jalan / surat tugas untuk tim logistik. Dibuat otomatis saat pesanan disetujui.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, UNIQUE, restrict on delete | Satu pesanan maksimal satu surat jalan |
| logistics_crew_id | BIGINT UNSIGNED | FK → logistics_crews.id, NULL, restrict on delete | Tim penerima. NULL sampai ditugaskan (`DB-OI-04` / `PRD OI-04`) |
| note_number | VARCHAR(30) | NOT NULL, UNIQUE | Format `SJ-YYMMDD-NNN` |
| setup_date | DATE | NOT NULL | Salinan `orders.setup_date` |
| teardown_date | DATE | NOT NULL | Salinan `orders.teardown_date` |
| destination_address | TEXT | NOT NULL | Salinan `orders.location_address` |
| file_path | VARCHAR(255) | NULL | PDF surat jalan. Di-generate ulang bila belum ada saat diunduh |
| created_at, updated_at | TIMESTAMP | | |

- Daftar barang, nama penyewa, dan no. HP penyewa di dokumen diambil dari `order_items` dan `users` lewat `order_id`.

### Tabel: `financial_reports` (mendukung F06, UC14, UC15)

Log laporan keuangan yang diunduh Admin/Owner.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, auto-increment | |
| created_by | BIGINT UNSIGNED | FK → users.id, NOT NULL | Admin yang mengunduh (`role = admin`) |
| period_start | DATE | NOT NULL | |
| period_end | DATE | NOT NULL | ≥ `period_start` |
| total_revenue | BIGINT UNSIGNED | NOT NULL | Jumlah `payments.amount` berstatus `valid` pada periode |
| transaction_count | INT UNSIGNED | NOT NULL | Jumlah pesanan pada periode |
| format | VARCHAR(10) | NOT NULL | `pdf`, `xlsx` |
| file_path | VARCHAR(255) | NOT NULL | File laporan di storage |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`created_by`, `created_at`).
- Dashboard (UC14) menghitung ringkasan langsung dari `orders` dan `payments`; tabel ini hanya mencatat laporan yang diunduh (UC15).

### Tabel bawaan framework

Dibuat oleh migrasi bawaan Laravel dan tidak dirinci di sini: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. Tabel `jobs` dipakai untuk pembuatan PDF; scheduler kedaluwarsa memakai Laravel Scheduler.

## 4. Ringkasan Relasi

```mermaid
erDiagram
    users ||--o{ orders : "membuat (tenant)"
    users |o--o{ orders : "memvalidasi (admin)"
    users ||--o{ payments : "membayar"
    users ||--o{ financial_reports : "mengunduh (admin)"
    categories ||--o{ items : "mengelompokkan"
    orders ||--|{ order_items : "berisi"
    items ||--o{ order_items : "disewa sebagai"
    orders ||--o{ stock_locks : "mengunci"
    items ||--o{ stock_locks : "dikunci pada"
    orders ||--o| payments : "dibayar lewat"
    orders ||--o| invoices : "menghasilkan"
    orders ||--o| delivery_notes : "menghasilkan"
    logistics_crews |o--o{ delivery_notes : "menerima"
```

- `users` 1—N `orders` (sebagai penyewa) dan `users` 0..1—N `orders` (sebagai admin pemvalidasi): `validated_by` kosong selama pesanan menunggu konfirmasi, dibatalkan, atau kedaluwarsa.
- `categories` 1—N `items`: setiap barang wajib punya kategori; kategori berisi barang tidak bisa dihapus.
- `orders` N—N `items` lewat `order_items`: item menyimpan salinan nama dan harga.
- `orders` 1—N `stock_locks` dan `items` 1—N `stock_locks`: baris kunci hanya ada untuk pesanan `approved` atau `completed`.
- `orders` 1—0..1 `payments`, `invoices`, `delivery_notes`: pembayaran dibuat saat checkout; invoice dan surat jalan dibuat saat disetujui.
- `logistics_crews` 0..1—N `delivery_notes`.
- `users` 1—N `financial_reports` (hanya `role = admin`).

## 5. Catatan / Gap terhadap UML

Dirinci di [catatan.md](catatan.md). Prefiks `DB-OI-` dipakai untuk isu perancangan database (sebelumnya tertulis `OI-01`–`OI-04`) agar tidak bentrok dengan `OI-01`–`OI-12` di [PRD.md](PRD.md). Ringkasan:

| ID | Status | Topik |
| --- | --- | --- |
| DB-OI-01 | Selesai | Satu tabel `users` dengan kolom `role` |
| DB-OI-02 | Selesai | Laravel (starter kit React) + MySQL 8 *(setara PRD OI-01)* |
| DB-OI-03 | Selesai | Kunci stok memakai rentang `setup_date`–`teardown_date` |
| DB-OI-04 | Terbuka | Penugasan logistik di surat jalan *(setara PRD OI-04)* |
| G-01 – G-10 | Dicatat | Perbedaan antara UML dan skema ini |

## 6. Riwayat Perubahan

Setiap perubahan skema setelah v1.0 wajib menambah satu baris di tabel ini, bersamaan dengan migrasinya.

| Versi | Tanggal | Perubahan | Tabel terdampak | Referensi |
| --- | --- | --- | --- | --- |
| 0.1 | 2 Des 2026 | Draf awal dari UML: 12 tabel aplikasi. Alur pembayaran mengikuti Activity 2 | Semua | File `UML`, [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) |
| 0.2 | 3 Des 2026 | Akun digabung ke `users` dengan kolom `role` (tabel `admins` dihapus). Tipe data disesuaikan ke MySQL 8. Format nomor dokumen ditetapkan. Total 11 tabel aplikasi | `users`, `orders`, `financial_reports`, semua tabel (tipe UNSIGNED) | [catatan.md](catatan.md) |
| 0.3 | 3 Des 2026 | Keputusan `DB-OI-03` (sebelumnya `OI-03`): `stock_locks` mengunci `setup_date` sampai `teardown_date`. Struktur tabel tidak berubah, hanya rentang yang diisi | `stock_locks` | [catatan.md](catatan.md) |
| 0.4 | 9 Des 2026 | Penyelarasan dokumen: struktur 11 tabel tidak berubah dari 0.3. Acuan diselaraskan ke PRD v1.1; format tidak lagi merujuk dokumen acuan proyek lain. Naik ke v1.0 setelah disetujui tim (SETUP-09). Perubahan skema setelah v1.0 wajib menambah baris di tabel ini | Semua (tanpa perubahan struktur) | [PRD.md](PRD.md) v1.1, [TASKS.md](TASKS.md) (SETUP-05, SETUP-09) |
| 1.0 | 11 Des 2026 | Disetujui tim sebagai baseline migrasi (SETUP-09, K-03). Struktur 11 tabel tidak berubah dari 0.4 | Semua (tanpa perubahan struktur) | [catatan.md](catatan.md) (K-03), [TASKS.md](TASKS.md) (SETUP-09) |
