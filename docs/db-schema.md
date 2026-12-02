# Database Schema — MAUSEWABOOTH

Versi 0.1 (draf) · 2 Desember 2026 · Acuan: [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) (F01–F06, NFT01–NFT04, NFQ01–NFQ04), file diagram `UML` (ERD, Use Case UC01–UC15, Activity 2, Sequence, Class). Riwayat perubahan ada di bagian 6.

> [!IMPORTANT]
> Draf ini masih punya dua keputusan terbuka yang memengaruhi struktur: pemisahan tabel akun (OI-01) dan stack teknologi (OI-02). Lihat bagian 5. Sampai diputuskan, skema memakai pilihan sementara yang paling dekat dengan UML.

## 1. Deskripsi Singkat Project

MAUSEWABOOTH adalah sistem informasi penyewaan *booth* dan *backdrop* berbasis web dengan konsep *self-service* (B2C) untuk usaha MAU SEWA BOOTH. Penyewa melihat katalog, mengecek ketersediaan unit per tanggal, membuat pesanan, lalu membayar lunas lewat transfer manual dan mengunggah bukti transfer. Admin/Owner memvalidasi pesanan dan pembayaran; saat disetujui, sistem mengunci stok per tanggal, lalu menerbitkan invoice dan surat jalan otomatis. Pesanan yang tidak dikonfirmasi dalam 1x24 jam kedaluwarsa otomatis. Tim logistik tidak punya akses sistem dan hanya menerima surat jalan. Skema ini mendukung MVP: akun, katalog, kalender stok, pesanan, pembayaran, invoice, surat jalan, dan laporan keuangan.

## 2. Konvensi Tabel

Stack belum ditentukan (OI-02), jadi tipe data di bawah ditulis dalam SQL generik yang tersedia di MySQL 8 maupun PostgreSQL.

- **Nama tabel:** bahasa Inggris, `snake_case`, jamak (`orders`, `order_items`).
- **Primary key:** `id` BIGINT auto-increment.
- **Foreign key:** `<tabel_tunggal>_id`. Untuk FK ke `admins` dengan peran khusus, namanya menjelaskan perannya (`validated_by`).
- **Timestamp:** `created_at` dan `updated_at` (TIMESTAMP) di semua tabel. Zona waktu aplikasi `Asia/Jakarta`.
- **Soft delete:** tidak dipakai di MVP. Barang dinonaktifkan lewat `is_active` (F03). Pesanan dan pembayaran tidak pernah dihapus; pembatalan, penolakan, dan kedaluwarsa dicatat sebagai status.

**Aturan tipe data**

| Jenis | Tipe | Catatan |
| --- | --- | --- |
| Uang | BIGINT | Rupiah utuh, tanpa desimal. Tidak pernah negatif, divalidasi di aplikasi |
| Status dan format | VARCHAR(20) | Dipetakan ke enum di aplikasi. Tidak memakai tipe ENUM database agar menambah nilai tidak butuh migrasi |
| Boolean | BOOLEAN | Prefiks `is_` |
| Tanggal sewa | DATE | `start_date`, `end_date`, `setup_date`, `teardown_date`, `lock_date` dalam WIB |
| Path file | VARCHAR(255) | Path relatif di storage (foto barang, bukti transfer, PDF) |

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

Akun penyewa. Akun Admin/Owner ada di tabel terpisah `admins` (OI-01).

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| name | VARCHAR(100) | NOT NULL | |
| email | VARCHAR(255) | NOT NULL, UNIQUE | Dipakai untuk login (UC02) |
| phone | VARCHAR(20) | NOT NULL | No. HP penyewa, tampil di surat jalan |
| password | VARCHAR(255) | NOT NULL | Hash bcrypt/argon2 (NFQ02) |
| remember_token | VARCHAR(100) | NULL | Untuk sesi "ingat saya" |
| created_at, updated_at | TIMESTAMP | | |

### Tabel: `admins` (mendukung UC02, UC09–UC15, NFQ02)

Akun Admin/Owner untuk *dashboard back-end*.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| name | VARCHAR(100) | NOT NULL | |
| email | VARCHAR(255) | NOT NULL, UNIQUE | Dipakai untuk login admin |
| password | VARCHAR(255) | NOT NULL | Hash bcrypt/argon2 (NFQ02) |
| remember_token | VARCHAR(100) | NULL | |
| created_at, updated_at | TIMESTAMP | | |

- Akun admin dibuat lewat seeder atau registrasi yang dilindungi kode otorisasi (catatan di Sequence "Registrasi Admin/Owner").

### Tabel: `categories` (mendukung UC03, UC09)

Kategori barang, misalnya *Booth* dan *Backdrop*.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| name | VARCHAR(50) | NOT NULL, UNIQUE | |
| created_at, updated_at | TIMESTAMP | | |

### Tabel: `items` (mendukung F01, F03, UC03, UC04, UC09)

Barang yang disewakan (*booth*, *backdrop*).

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| category_id | BIGINT | FK → categories.id, NOT NULL, restrict on delete | Kategori berisi barang tidak bisa dihapus |
| name | VARCHAR(100) | NOT NULL, UNIQUE | |
| description | TEXT | NULL | |
| price_per_day | BIGINT | NOT NULL | Harga sewa per hari |
| total_stock | INT | NOT NULL, default 0 | Jumlah unit fisik yang dimiliki. Minimal 0 |
| photo_path | VARCHAR(255) | NULL | Foto barang di storage |
| is_active | BOOLEAN | NOT NULL, default true | Nonaktif = hilang dari katalog publik (F03) |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`category_id`, `is_active`) untuk katalog publik.
- Katalog publik membaca tabel yang sama, jadi perubahan harga, stok, atau foto langsung tampil (F03).

### Tabel: `orders` (mendukung F02, F04, UC05, UC06, UC08, UC10, UC11, NFQ03)

Pesanan sewa untuk satu event. Satu pesanan bisa berisi beberapa barang dengan rentang tanggal sewa yang sama.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| user_id | BIGINT | FK → users.id, NOT NULL, restrict on delete | Penyewa pembuat pesanan |
| validated_by | BIGINT | FK → admins.id, NULL | Admin yang menyetujui, menolak, atau menandai selesai |
| code | VARCHAR(20) | NOT NULL, UNIQUE | Kode pesanan yang tampil ke penyewa (G-05) |
| event_name | VARCHAR(150) | NOT NULL | |
| start_date | DATE | NOT NULL | Tanggal mulai sewa |
| end_date | DATE | NOT NULL | Tanggal selesai sewa, ≥ `start_date` |
| setup_date | DATE | NOT NULL | Tanggal pemasangan oleh logistik |
| teardown_date | DATE | NOT NULL | Tanggal pembongkaran oleh logistik |
| location_address | TEXT | NOT NULL | Alamat lokasi event |
| total_price | BIGINT | NOT NULL | Jumlah `order_items.subtotal` |
| status | VARCHAR(20) | NOT NULL, default `pending_confirmation` | Lihat tabel status di bagian 2 |
| rejection_reason | TEXT | NULL | Wajib saat `rejected` (UC11) |
| expires_at | TIMESTAMP | NOT NULL | `created_at` + 24 jam. Batas konfirmasi Admin/Owner |
| validated_at | TIMESTAMP | NULL | Waktu disetujui atau ditolak |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`status`, `expires_at`) untuk scheduler kedaluwarsa; (`user_id`, `created_at`) untuk halaman "Pesanan Saya"; (`status`, `start_date`) untuk daftar pesanan admin dan laporan.
- Aturan urutan tanggal (divalidasi di aplikasi): `setup_date` ≤ `start_date` ≤ `end_date` ≤ `teardown_date`, dan `start_date` tidak boleh di masa lalu.
- Stok **tidak** dikunci saat checkout. Penguncian terjadi saat Admin/Owner menyetujui pesanan (F04), lewat `stock_locks`.
- Konfirmasi hanya boleh dilakukan bila `status = pending_confirmation` dan `expires_at` belum lewat. Pemeriksaan ini dilakukan ulang di dalam transaksi persetujuan.

### Tabel: `order_items` (mendukung F02, UC05)

Barang dalam satu pesanan, dengan salinan nama dan harga saat checkout.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| order_id | BIGINT | FK → orders.id, NOT NULL, cascade on delete | |
| item_id | BIGINT | FK → items.id, NOT NULL, restrict on delete | |
| item_name | VARCHAR(100) | NOT NULL | Salinan nama barang untuk invoice dan surat jalan (G-04) |
| qty | INT | NOT NULL | Minimal 1 |
| unit_price | BIGINT | NOT NULL | Salinan `items.price_per_day` saat checkout |
| rental_days | INT | NOT NULL | `end_date − start_date + 1` |
| subtotal | BIGINT | NOT NULL | `unit_price × qty × rental_days` |
| created_at, updated_at | TIMESTAMP | | |

- Unique: (`order_id`, `item_id`). Barang yang sama dalam satu pesanan digabung menjadi satu baris dengan `qty` lebih besar.

### Tabel: `stock_locks` (mendukung F01, F04, UC04, UC10, NFQ01, NFQ03)

Kalender stok. Satu baris = jumlah unit satu barang yang terkunci oleh satu pesanan pada satu tanggal. Diisi hanya saat pesanan disetujui.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| item_id | BIGINT | FK → items.id, NOT NULL, restrict on delete | |
| order_id | BIGINT | FK → orders.id, NOT NULL, cascade on delete | |
| lock_date | DATE | NOT NULL | Satu baris per tanggal dalam rentang terkunci (G-03) |
| locked_qty | INT | NOT NULL | Minimal 1 |
| created_at, updated_at | TIMESTAMP | | |

- Unique: (`order_id`, `item_id`, `lock_date`).
- Index: (`item_id`, `lock_date`) untuk cek ketersediaan (NFQ01).
- Rumus ketersediaan: `sisa = items.total_stock − SUM(locked_qty)` per tanggal; barang tersedia bila `sisa ≥ qty` untuk **setiap** tanggal dalam rentang.
- Mekanisme anti *double booking* (NFQ03): di dalam satu transaksi, baris `items` yang dipesan dikunci dengan `SELECT ... FOR UPDATE` (diurutkan berdasarkan `id` agar tidak *deadlock*), lalu sisa stok dihitung ulang dan baris `stock_locks` disisipkan. Mengunci baris `items` dipakai karena tanggal yang belum punya baris `stock_locks` tidak bisa dikunci.
- Status `completed` tidak menghapus baris kunci; penguncian berbasis tanggal sehingga tanggal yang sudah lewat tidak memengaruhi ketersediaan berikutnya.

### Tabel: `payments` (mendukung F02, F04, UC05, UC10)

Bukti transfer pelunasan. Dibayar lunas saat checkout, satu pembayaran per pesanan.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| order_id | BIGINT | FK → orders.id, NOT NULL, UNIQUE, restrict on delete | Satu pesanan satu pembayaran (G-01) |
| user_id | BIGINT | FK → users.id, NOT NULL | Penyewa yang membayar |
| amount | BIGINT | NOT NULL | Nominal yang ditransfer; harus sama dengan `orders.total_price` |
| sender_name | VARCHAR(100) | NOT NULL | Nama pemilik rekening pengirim (G-02) |
| sender_bank | VARCHAR(50) | NOT NULL | Bank pengirim (G-02) |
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
| id | BIGINT | PK, auto-increment | |
| order_id | BIGINT | FK → orders.id, NOT NULL, UNIQUE, restrict on delete | Satu pesanan maksimal satu invoice |
| invoice_number | VARCHAR(30) | NOT NULL, UNIQUE | Nomor invoice |
| issued_date | DATE | NOT NULL | Tanggal terbit |
| total_amount | BIGINT | NOT NULL | Salinan `orders.total_price` |
| file_path | VARCHAR(255) | NULL | PDF invoice. NULL bila belum di-generate |
| created_at, updated_at | TIMESTAMP | | |

- Tidak ada kolom status bayar atau total dibayar karena pembayaran selalu lunas sebelum invoice terbit (lihat G-01).
- Penyewa hanya boleh mengunduh invoice pesanan miliknya; dicek lewat `orders.user_id` (UC07).

### Tabel: `logistics_crews` (mendukung F05, UC13)

Master data tim lapangan/logistik. Tidak punya akun dan tidak bisa login; hanya dipakai sebagai penerima surat jalan.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| name | VARCHAR(100) | NOT NULL | Nama petugas atau tim |
| phone | VARCHAR(20) | NOT NULL | Kontak |
| created_at, updated_at | TIMESTAMP | | |

### Tabel: `delivery_notes` (mendukung F05, UC12, UC13)

Surat jalan / surat tugas untuk tim logistik. Dibuat otomatis saat pesanan disetujui.

| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT | PK, auto-increment | |
| order_id | BIGINT | FK → orders.id, NOT NULL, UNIQUE, restrict on delete | Satu pesanan maksimal satu surat jalan |
| logistics_crew_id | BIGINT | FK → logistics_crews.id, NULL, restrict on delete | Tim penerima. NULL sampai ditugaskan (G-06) |
| note_number | VARCHAR(30) | NOT NULL, UNIQUE | Nomor surat jalan |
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
| id | BIGINT | PK, auto-increment | |
| admin_id | BIGINT | FK → admins.id, NOT NULL | Admin yang mengunduh |
| period_start | DATE | NOT NULL | |
| period_end | DATE | NOT NULL | ≥ `period_start` |
| total_revenue | BIGINT | NOT NULL | Jumlah `payments.amount` berstatus `valid` pada periode |
| transaction_count | INT | NOT NULL | Jumlah pesanan pada periode |
| format | VARCHAR(10) | NOT NULL | `pdf`, `xlsx` |
| file_path | VARCHAR(255) | NOT NULL | File laporan di storage |
| created_at, updated_at | TIMESTAMP | | |

- Index: (`admin_id`, `created_at`).
- Dashboard (UC14) menghitung ringkasan langsung dari `orders` dan `payments`; tabel ini hanya mencatat laporan yang diunduh (UC15).

### Tabel bawaan framework

Tabel sesi, reset password, cache, dan antrian *job* (untuk scheduler kedaluwarsa dan pembuatan PDF) dibuat oleh framework dan tidak dirinci di sini. Daftarnya menyesuaikan stack (OI-02).

## 4. Ringkasan Relasi

```mermaid
erDiagram
    users ||--o{ orders : "membuat"
    users ||--o{ payments : "membayar"
    admins |o--o{ orders : "memvalidasi"
    admins ||--o{ financial_reports : "mengunduh"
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

- `users` 1—N `orders`: satu penyewa bisa punya banyak pesanan.
- `admins` 0..1—N `orders`: `validated_by` kosong selama pesanan menunggu konfirmasi, dibatalkan, atau kedaluwarsa.
- `categories` 1—N `items`: setiap barang wajib punya kategori; kategori berisi barang tidak bisa dihapus.
- `orders` N—N `items` lewat `order_items`: item menyimpan salinan nama dan harga.
- `orders` 1—N `stock_locks` dan `items` 1—N `stock_locks`: baris kunci hanya ada untuk pesanan `approved` atau `completed`.
- `orders` 1—0..1 `payments`, `invoices`, `delivery_notes`: pembayaran dibuat saat checkout; invoice dan surat jalan dibuat saat disetujui.
- `logistics_crews` 0..1—N `delivery_notes`.
- `admins` 1—N `financial_reports`.

## 5. Catatan / Gap terhadap UML

### Keputusan terbuka

| ID | Pertanyaan | Pilihan sementara di draf ini |
| --- | --- | --- |
| OI-01 | Akun penyewa dan Admin/Owner: dua tabel terpisah (sesuai ERD/Class) atau satu tabel `users` dengan kolom `role`? | Dua tabel: `users` dan `admins`, mengikuti UML |
| OI-02 | Stack teknologi (framework dan database) belum ditentukan | Tipe data SQL generik; tanpa `UNSIGNED`, tanpa fitur khusus satu database |

### Temuan saat menyusun skema

| ID | Temuan | Penanganan sementara di skema |
| --- | --- | --- |
| G-01 | ERD, Class, dan Sequence memakai DP + pelunasan (`tagihan.jenis`, `invoice.status_bayar`, `total_dibayar`), sedangkan Activity 2 memakai bayar lunas saat checkout | Mengikuti Activity 2 (diputuskan 2 Des 2026). `payments.order_id` UNIQUE, tanpa kolom jenis; `invoices` tanpa status bayar. ERD, Class, dan Sequence perlu disesuaikan |
| G-02 | Activity 2 menyebut penyewa mengisi "data transfer", tetapi kolomnya tidak ada di ERD/Class | Ditambahkan `sender_name` dan `sender_bank` di `payments`. Perlu dikonfirmasi |
| G-03 | UML tidak menjelaskan apakah tanggal setup dan teardown ikut dikunci di kalender stok, padahal unit tidak bisa disewa orang lain selama dipasang | Sementara yang dikunci hanya `start_date` sampai `end_date`, mengikuti Sequence. Perlu dikonfirmasi apakah rentangnya `setup_date` sampai `teardown_date` |
| G-04 | Class `DetailPesanan` hanya menyalin harga, bukan nama barang | Ditambahkan `order_items.item_name` agar invoice dan surat jalan tidak berubah bila nama barang diganti |
| G-05 | Format `kode_pesanan`, `no_invoice`, dan `no_surat` tidak didefinisikan di UML | Kolom VARCHAR UNIQUE. Format belum ditentukan, misal `MSB-YYMMDD-NNN` |
| G-06 | ERD mewajibkan surat jalan punya logistik (`}o--||`), tetapi surat jalan dibuat otomatis saat persetujuan, sebelum ada penugasan | `delivery_notes.logistics_crew_id` nullable, diisi saat diserahkan |
| G-07 | `expires_at` dan status `kedaluwarsa` hanya ada di Activity 2; Class `StatusPesanan` belum memuatnya | Ditambahkan `orders.expires_at` dan status `expired`. Enum di Class perlu disesuaikan |
| G-08 | Tabel `detail_pesanan` dan `kalender_stok` ada di Class dan Sequence, tetapi belum ada di ERD | Dimasukkan sebagai `order_items` dan `stock_locks`. ERD perlu disesuaikan |
| G-09 | ERD menghubungkan `users` ke `tagihan` tanpa relasi `pesanan` ke `tagihan` | Mengikuti Class: `payments` punya `order_id` dan `user_id` |

## 6. Riwayat Perubahan

Setiap perubahan skema setelah v1.0 wajib menambah satu baris di tabel ini, bersamaan dengan migrasinya.

| Versi | Tanggal | Perubahan | Tabel terdampak | Referensi |
| --- | --- | --- | --- | --- |
| 0.1 | 2 Des 2026 | Draf awal dari UML: 12 tabel aplikasi. Alur pembayaran mengikuti Activity 2 | Semua | File `UML`, [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) |
