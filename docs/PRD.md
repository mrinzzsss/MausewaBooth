# MAUSEWABOOTH

Versi 1.3 · 12 Desember 2026 · Perubahan terakhir: sinkronisasi rujukan sistem desain ke [DESIGN.md](../DESIGN.md) (root repo) sebagai acuan visual MVP (monokrom netral Light & Dark Mode) dengan [DESIGN-landing-page.md](DESIGN-landing-page.md) sebagai acuan struktur halaman penyewa dan opsi palet merek pasca-MVP. Isi bersumber dari [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md), [db-schema.md](db-schema.md), [catatan.md](catatan.md), [ADR-001](adr/ADR-001-arsitektur.md), [ADR-002](adr/ADR-002-file-bersama-per-modul.md), [DESIGN.md](../DESIGN.md), dan [DESIGN-landing-page.md](DESIGN-landing-page.md). Pemecahan task ada di [TASKS.md](TASKS.md). Riwayat versi ada di [bagian 12](#12-riwayat-versi).

> **Ringkasan Eksekutif**
> MAUSEWABOOTH adalah sistem informasi penyewaan *booth* dan *backdrop* berbasis web dengan konsep *self-service* (B2C) untuk usaha MAU SEWA BOOTH. Penyewa melihat katalog, mengecek ketersediaan unit lewat kalender, memesan, membayar lunas lewat transfer bank manual, dan mengunggah bukti transfer tanpa chat WhatsApp. Admin/Owner memvalidasi pesanan dan pembayaran. Saat pesanan disetujui, sistem mengunci stok per tanggal lalu menerbitkan invoice dan surat jalan (PDF) secara otomatis. Tim logistik tidak punya akun dan hanya menerima surat jalan.
>
> Versi pertama (MVP) mencakup akun dan peran, manajemen barang dan katalog, kalender stok anti *double booking*, pemesanan dan unggah bukti transfer, validasi pesanan, invoice, surat jalan, serta dashboard dan laporan keuangan yang dapat diekspor. Pengembangan berjalan 1–30 Desember 2026 oleh 4 anggota tim PPL.

**Target user:** Penyewa (panitia event kampus/sekolah, EO/WO, UMKM/tenant bazar, instansi swasta dan pemerintah) dan Admin/Owner MAU SEWA BOOTH.

**Key features:**
- Katalog dan kalender ketersediaan *real-time* (F01)
- Pemesanan mandiri dan unggah bukti transfer (F02)
- Manajemen inventaris barang (F03)
- Validasi pesanan dan pembayaran, kunci stok saat disetujui (F04)
- Invoice dan surat jalan otomatis (F05)
- Dashboard dan laporan keuangan PDF/Excel (F06)

**Success metrics** (dari indikator keberhasilan di proposal):
- 100% proses cek stok dan *checkout* selesai tanpa chat dengan Owner, diukur lewat UAT pada sampel calon penyewa.
- 0 insiden *double booking*, diukur lewat *black-box* dan *concurrency testing*.
- Invoice dan surat jalan terbit seketika setelah Admin/Owner menyetujui pesanan.
- 100% kesesuaian angka dashboard dengan data transaksi di database.
- Seluruh FR berprioritas P0 dan P1 lolos acceptance criteria per 30 Desember 2026.

**Timeline/scope:** 1–30 Desember 2026, 4 anggota tim. Rincian di bagian 11.

**Tech stack:** Laravel monolith, Inertia + React (TypeScript), Tailwind, shadcn/ui, MySQL 8, Pest. Detail dan alasan di [ADR-001](adr/ADR-001-arsitektur.md).

---

## 1. Background & Problem Statement

Pada MAU SEWA BOOTH, seluruh operasional ditangani Owner sendirian lewat WhatsApp: tanya stok, pemesanan, pembuatan invoice, sampai penugasan tim logistik. Pola ini menimbulkan lima kendala.

| No | Kendala | Dampak |
| --- | --- | --- |
| 1 | Beban kerja terpusat di Owner, respons lambat | Calon penyewa pindah ke vendor lain |
| 2 | Pengecekan tanggal manual rawan *double booking* | Jadwal bentrok, reputasi usaha turun |
| 3 | Data pelanggan, bukti transfer, dan tagihan tercecer di chat | Sulit dilacak, waktu habis untuk administrasi |
| 4 | Invoice dan surat jalan manual rawan salah ketik | Selisih pencatatan pembayaran dengan mutasi rekening |
| 5 | Rekap laporan dikumpulkan satu per satu | Evaluasi bisnis bias dan tidak berbasis data |

MAUSEWABOOTH dibuat untuk mengatasi kelima kendala itu lewat pemesanan mandiri, kalender stok yang mengunci unit, dokumen otomatis, dan dashboard terpusat. Uraian lengkap ada di [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md).

## 2. Goals & Non-Goals

### Goals
- Penyewa dapat mengecek stok dan menyelesaikan pemesanan sampai unggah bukti transfer tanpa chat dengan Owner, maksimal 5 langkah (NFQ04).
- Tidak ada *double booking* pada satu unit dan tanggal yang sama, termasuk saat dua pesanan diproses bersamaan (NFQ03).
- Invoice dan surat jalan terbit otomatis saat pesanan disetujui, tanpa pengetikan manual.
- Admin/Owner dapat memantau pesanan dan mengekspor laporan pendapatan per periode.

### Non-Goals
Hal berikut eksplisit TIDAK dikerjakan di versi ini:
- *Payment gateway* otomatis. Pembayaran lewat transfer bank manual dan diverifikasi Owner.
- Akun atau akses sistem untuk tim logistik.
- Pelacakan pengiriman langsung (*live GPS tracking*).
- Produk selain *booth* dan *backdrop*.
- Aplikasi mobile native.
- Multi-usaha (multi-tenant). Sistem melayani satu usaha dan satu pemilik.
- Pembayaran DP atau cicilan. Pembayaran selalu lunas saat checkout (G-01).
- Verifikasi email dan *two-factor authentication* (dimatikan untuk MVP, lihat ADR-001).

## 3. Business Rules

> Status: mengikuti keputusan di [catatan.md](catatan.md). BR-04 sampai BR-08 perlu dikonfirmasi dengan Owner (lihat OI-05).

### BR-01 — Pembayaran lunas manual
Pembayaran dilakukan lunas saat checkout lewat transfer bank. Penyewa mengunggah bukti transfer. Owner mencocokkan mutasi rekening sebelum menyetujui pesanan.

### BR-02 — Stok dikunci saat disetujui
Stok tidak dikunci saat checkout. Penguncian terjadi saat Admin/Owner menyetujui pesanan, untuk rentang `setup_date` sampai `teardown_date` (keputusan `DB-OI-03` pilihan B di [catatan.md](catatan.md)).

### BR-03 — Harga dihitung dari tanggal sewa
Harga dihitung dari `start_date` sampai `end_date` (`rental_days = end_date − start_date + 1`). Tanggal setup dan teardown tidak menambah biaya.

### BR-04 — Pesanan dan pembayaran tidak dihapus
Pesanan dan pembayaran tidak pernah dihapus. Pembatalan, penolakan, dan kedaluwarsa dicatat sebagai status.

### BR-05 — Batas konfirmasi 1×24 jam
Pesanan yang tidak disetujui atau ditolak dalam 24 jam sejak dibuat berstatus `expired` secara otomatis.

### BR-06 — Pembatalan oleh penyewa
Penyewa hanya dapat membatalkan pesanannya sendiri selama berstatus `pending_confirmation`.

### BR-07 — Tolak wajib beralasan
Penolakan pesanan wajib disertai alasan yang tersimpan dan dapat dilihat penyewa.

### BR-08 — Batas wewenang tim logistik
Tim logistik adalah pihak eksternal tanpa akun. Mereka hanya menerima surat jalan (cetak atau PDF) dari Admin/Owner.

## 4. User Roles & User Flow

Admin dan Owner adalah **satu peran** (`admin`). Proposal menyebut "Admin / Owner" sebagai satu pengguna karena Owner merangkap Admin. Sistem hanya punya dua peran login: `tenant` dan `admin`. Tim logistik bukan peran.

### Role: Penyewa (`tenant`)
- Bisa: melihat katalog dan kalender tanpa login. Setelah login: membuat pesanan, mengunggah bukti transfer, melihat dan melacak pesanan sendiri, mengunduh invoice pesanan sendiri, dan membatalkan pesanan yang belum dikonfirmasi.
- Flow:
  1. Membuka katalog, memilih booth atau backdrop, dan mengecek tanggal di kalender.
  2. Mendaftar atau login, lalu mengisi data acara (nama acara, tanggal sewa, tanggal setup dan teardown, alamat lokasi).
  3. Mentransfer total tagihan dan mengunggah bukti transfer. Pesanan berstatus `pending_confirmation`.
  4. Menunggu keputusan Admin/Owner dalam 24 jam. Bila disetujui, penyewa mengunduh invoice.

### Role: Admin / Owner (`admin`)
- Bisa: mengelola barang dan kategori, melihat semua pesanan, menyetujui atau menolak pesanan dan pembayaran, menandai pesanan selesai, mengunduh dan mencetak invoice dan surat jalan, mengelola data tim logistik, serta melihat dashboard dan mengekspor laporan.
- Flow:
  1. Login ke dashboard. Akun dibuat lewat seeder, bukan registrasi publik.
  2. Mengisi data barang (nama, kategori, harga per hari, stok, foto).
  3. Membuka pesanan `pending_confirmation`, memeriksa bukti transfer, dan mencocokkan mutasi rekening.
  4. Menyetujui (stok terkunci, invoice dan surat jalan terbit) atau menolak dengan alasan.
  5. Menyerahkan surat jalan ke tim logistik. Setelah teardown dilaporkan, menandai pesanan `completed`.
  6. Melihat dashboard dan mengekspor laporan per periode.

### Pihak eksternal: Tim Logistik
- Tidak punya akun. Menerima surat jalan berisi daftar item, kontak penyewa, alamat, dan jadwal setup dan teardown.

## 5. Functional Requirements

Kode F01–F06 merujuk ke proposal PPL.

### Akun & Akses

### FR-01 — Registrasi penyewa
**Given** pengunjung belum punya akun, **When** mengisi nama, email, nomor HP, dan password lalu menyimpan, **Then** akun berperan `tenant` terbentuk. Email unik, nomor HP wajib, dan `role` tidak pernah diterima dari input form.
Priority: P0

### FR-02 — Login dan akses berbasis peran
**Given** pengguna terdaftar, **When** login dengan email dan password yang benar, **Then** penyewa diarahkan ke portal penyewa dan Admin/Owner ke dashboard. Penyewa yang membuka halaman dashboard ditolak dengan 403.
Priority: P0

### FR-03 — Akun Admin/Owner lewat seeder
**Given** sistem baru dipasang, **When** seeder dijalankan, **Then** akun Admin/Owner tersedia dan dapat login. Tidak ada registrasi publik yang membuat akun `admin`.
Priority: P0

### Katalog & Inventaris

### FR-04 — Kelola barang dan kategori (F03)
**Given** Admin/Owner sudah login, **When** menambah, mengubah, atau menonaktifkan barang (nama, kategori, deskripsi, harga per hari, total stok, foto) dan mengelola kategori, **Then** perubahan langsung tampil di katalog publik. Barang nonaktif hilang dari katalog tanpa menghapus riwayat pesanan. Kategori yang masih berisi barang tidak dapat dihapus.
Priority: P0

### FR-05 — Katalog publik (F01)
**Given** pengunjung membuka katalog, **When** halaman dimuat, **Then** barang aktif tampil per kategori dengan foto, deskripsi, dan harga per hari tanpa perlu login.
Priority: P0

### FR-06 — Cek ketersediaan lewat kalender (F01)
**Given** pengunjung memilih barang dan rentang tanggal, **When** ketersediaan dicek, **Then** kalender menampilkan sisa unit per tanggal (`total_stock` dikurangi unit terkunci). Barang tersedia bila sisa ≥ jumlah yang diminta pada **setiap** tanggal dalam rentang `setup_date` sampai `teardown_date`. Respons maksimal 2–3 detik (NFR-05).
Priority: P0

### Pemesanan

### FR-07 — Buat pesanan (F02)
**Given** penyewa sudah login dan memilih satu atau lebih barang, **When** mengisi nama acara, `start_date`, `end_date`, `setup_date`, `teardown_date`, dan alamat lokasi lalu checkout, **Then** pesanan tersimpan berstatus `pending_confirmation` dengan `expires_at` = waktu dibuat + 24 jam. Urutan tanggal harus `setup_date ≤ start_date ≤ end_date ≤ teardown_date` dan `start_date` tidak boleh di masa lalu. Barang yang sama digabung menjadi satu baris dengan jumlah lebih besar. Stok belum dikunci pada tahap ini (BR-02).
Priority: P0

### FR-08 — Perhitungan harga
**Given** pesanan berisi barang dengan jumlah dan rentang sewa, **When** total dihitung, **Then** `subtotal = harga satuan × jumlah × rental_days` per barang dan `total_price` adalah jumlah seluruh subtotal. Nama dan harga barang disalin ke item pesanan saat checkout (NFR-10).
Priority: P0

### FR-09 — Unggah bukti transfer (F02)
**Given** penyewa membuat pesanan, **When** mengisi nominal, nama pengirim, bank pengirim, tanggal transfer, dan mengunggah foto bukti, **Then** pembayaran tersimpan berstatus `pending`. Nominal harus sama dengan `total_price`, berkas harus berupa gambar dengan ukuran dibatasi, dan satu pesanan hanya punya satu pembayaran.
Priority: P0

### FR-10 — Pesanan Saya dan pelacakan status
**Given** penyewa sudah login, **When** membuka "Pesanan Saya", **Then** terlihat daftar pesanan miliknya beserta status (`pending_confirmation`, `approved`, `rejected`, `cancelled`, `expired`, `completed`), alasan penolakan bila ada, dan tautan unduh invoice untuk pesanan `approved`.
Priority: P0

### FR-11 — Batalkan pesanan
**Given** pesanan penyewa berstatus `pending_confirmation`, **When** penyewa membatalkannya, **Then** status menjadi `cancelled`. Pembatalan pada status lain ditolak (BR-06).
Priority: P1

### FR-12 — Kedaluwarsa otomatis
**Given** pesanan `pending_confirmation` yang `expires_at`-nya sudah lewat, **When** scheduler berjalan, **Then** status menjadi `expired` dan pesanan tidak dapat disetujui lagi.
Priority: P0

### Validasi Pesanan

### FR-13 — Daftar dan detail pesanan Admin/Owner
**Given** Admin/Owner sudah login, **When** membuka daftar pesanan, **Then** terlihat semua pesanan yang dapat difilter menurut status, dengan detail penyewa, barang, tanggal, alamat, dan bukti transfer.
Priority: P0

### FR-14 — Setujui pesanan dan kunci stok (F04)
**Given** pesanan berstatus `pending_confirmation` dan belum lewat `expires_at`, **When** Admin/Owner menyetujui, **Then** dalam satu transaksi database: ketersediaan dihitung ulang, stok terkunci per tanggal dari `setup_date` sampai `teardown_date`, status pesanan menjadi `approved`, status pembayaran menjadi `valid`, serta invoice dan surat jalan dibuat. Bila stok tidak lagi mencukupi, persetujuan ditolak dan tidak ada perubahan yang tersimpan.
Priority: P0

### FR-15 — Tolak pesanan (F04)
**Given** pesanan berstatus `pending_confirmation`, **When** Admin/Owner menolak dengan mengisi alasan, **Then** status pesanan menjadi `rejected`, pembayaran menjadi `rejected`, dan alasan tercatat. Penolakan tanpa alasan ditolak sistem.
Priority: P0

### FR-16 — Tandai pesanan selesai
**Given** pesanan berstatus `approved` dan teardown sudah dilaporkan tim logistik, **When** Admin/Owner menandainya selesai, **Then** status menjadi `completed`.
Priority: P1

### Dokumen

### FR-17 — Invoice digital (F05)
**Given** pesanan disetujui, **When** invoice dibuat, **Then** invoice bernomor `INV-YYMMDD-NNN` terbit otomatis berisi data penyewa, barang, rincian harga, dan total berstatus lunas, dalam bentuk PDF yang dapat diunduh dan dicetak. Penyewa hanya dapat mengunduh invoice pesanannya sendiri.
Priority: P0

### FR-18 — Surat jalan (F05)
**Given** pesanan disetujui, **When** surat jalan dibuat, **Then** surat bernomor `SJ-YYMMDD-NNN` terbit otomatis berisi daftar barang, nama dan nomor HP penyewa, alamat lokasi, serta tanggal setup dan teardown, dalam bentuk PDF yang dapat diunduh dan dicetak oleh Admin/Owner.
Priority: P0

### FR-19 — Penomoran dokumen
**Given** pesanan, invoice, atau surat jalan baru dibuat, **When** nomor diterbitkan, **Then** formatnya `MSB-YYMMDD-NNN`, `INV-YYMMDD-NNN`, atau `SJ-YYMMDD-NNN`, dengan `NNN` berurutan per hari (WIB) dan unik. Dua permintaan bersamaan tidak boleh menghasilkan nomor yang sama.
Priority: P0

### FR-20 — Data tim logistik dan penugasan
**Given** Admin/Owner sudah login, **When** mengelola data tim logistik (nama, nomor HP) dan menugaskannya ke surat jalan, **Then** tim tercatat di surat jalan. Surat jalan tetap terbit otomatis walau belum ada tim yang ditugaskan. Tim logistik tidak mendapat akun.
*Assumption: kolom tim dikosongkan sampai ditugaskan, sesuai OI-04 pilihan A.*
Priority: P2

### Laporan

### FR-21 — Dashboard (F06)
**Given** Admin/Owner sudah login, **When** membuka dashboard, **Then** terlihat ringkasan pesanan per status, pendapatan, dan grafik transaksi yang dihitung dari data pesanan dan pembayaran.
Priority: P1

### FR-22 — Laporan keuangan dan ekspor (F06)
**Given** Admin/Owner memilih rentang tanggal, **When** laporan ditampilkan lalu diekspor, **Then** terunduh file PDF atau Excel berisi jumlah transaksi, total pendapatan (pembayaran berstatus `valid`), dan daftar transaksi pada periode itu. Setiap unduhan tercatat.
Priority: P1

## 6. Non-Functional Requirements

### NFR-01 — Responsif (NFT01)
Halaman penyewa nyaman di smartphone (tanpa scroll horizontal pada lebar 360 px) dan dashboard nyaman di PC/laptop.

### NFR-02 — Kompatibilitas browser (NFT02)
Aplikasi berjalan di Chrome, Safari, Firefox, dan Edge versi terbaru.

### NFR-03 — Hosting (NFT03)
Aplikasi di-host pada server yang dapat diakses publik 24/7 dan mendukung cron untuk scheduler. Lokasi hosting belum diputuskan (OI-02; per 11 Desember 2026 ditangguhkan/opsional selama aplikasi dijalankan di localhost jaringan/LAN, lihat [catatan.md](catatan.md) K-01).

### NFR-04 — Backup (NFT04)
Database dan berkas bukti transfer dicadangkan berkala dan dapat dipulihkan. Kebijakan frekuensi dan retensi belum diputuskan (OI-03; per 11 Desember 2026 ditangguhkan/opsional bersamaan OI-02 selama memakai localhost jaringan/LAN, lihat [catatan.md](catatan.md) K-02).

### NFR-05 — Performa ketersediaan (NFQ01)
Pengecekan ketersediaan stok pada tanggal tertentu merespons maksimal 2–3 detik.

### NFR-06 — Keamanan (NFQ02)
Password disimpan sebagai hash (bcrypt atau argon2). Dashboard dilindungi autentikasi dan Policy. Bukti transfer disimpan di storage privat dan hanya dapat diakses Admin/Owner dan pemilik pesanan lewat route berotorisasi.

### NFR-07 — Keandalan penguncian (NFQ03)
Penguncian stok bersifat atomik: di dalam `DB::transaction()`, baris barang dikunci dengan `lockForUpdate()` (diurutkan menurut `id`), lalu sisa stok dihitung ulang sebelum baris kunci disisipkan. Logika berada di satu service dan wajib punya *concurrency test* sebelum rilis.

### NFR-08 — Kemudahan penggunaan (NFQ04)
Proses dari memilih booth sampai mengunggah bukti bayar selesai dalam maksimal 5 langkah. Cek stok memakai *skeleton loading*. Kebutuhan sistem desain dan token visual mengikuti [DESIGN.md](../DESIGN.md) (monokrom netral Light & Dark Mode untuk MVP), sedangkan struktur halaman penyewa dan opsi palet merek pasca-MVP mengacu ke [DESIGN-landing-page.md](DESIGN-landing-page.md).

### NFR-09 — Akurasi nilai uang dan waktu
Nilai uang disimpan sebagai bilangan bulat rupiah (BIGINT), bukan float. Seluruh tanggal sewa dan batas 24 jam memakai zona waktu Asia/Jakarta (WIB).

### NFR-10 — Jejak data transaksi
Nama dan harga barang disalin ke `order_items` saat checkout, sehingga perubahan katalog tidak mengubah invoice, surat jalan, dan laporan lama.

### NFR-11 — Isolasi data penyewa
Penyewa hanya dapat melihat dan mengunduh data miliknya (pesanan, pembayaran, invoice). Akses ke data penyewa lain dengan memanipulasi ID menghasilkan 404/403. Setiap modul memiliki minimal satu test Pest untuk kasus ini.

## 7. Data Model

Ringkasan entitas utama. Kolom, tipe, constraint, dan indeks lengkap ada di [db-schema.md](db-schema.md) (11 tabel aplikasi).

```
Entitas: users           - id, name, email (unik), phone, password, role (tenant|admin)
Entitas: categories      - id, name (unik)
Entitas: items           - id, category_id, name, description, price_per_day, total_stock, photo_path, is_active
Entitas: orders          - id, user_id, validated_by, code, event_name, start_date, end_date, setup_date, teardown_date,
                           location_address, total_price, status (pending_confirmation|approved|rejected|cancelled|expired|completed),
                           rejection_reason, expires_at, validated_at
Entitas: order_items     - id, order_id, item_id, item_name, qty, unit_price, rental_days, subtotal
Entitas: stock_locks     - id, item_id, order_id, lock_date, locked_qty
Entitas: payments        - id, order_id, user_id, amount, sender_name, sender_bank, transferred_at, proof_path, status (pending|valid|rejected), note
Entitas: invoices        - id, order_id, invoice_number, issued_date, total_amount, file_path
Entitas: logistics_crews - id, name, phone
Entitas: delivery_notes  - id, order_id, logistics_crew_id (nullable), note_number, setup_date, teardown_date, destination_address, file_path
Entitas: financial_reports - id, created_by, period_start, period_end, total_revenue, transaction_count, format (pdf|xlsx), file_path

Relasi:
users 1—N orders (penyewa); users 0..1—N orders (admin pemvalidasi)
categories 1—N items
orders 1—N order_items; items 1—N order_items
orders 1—N stock_locks; items 1—N stock_locks
orders 1—0..1 payments, invoices, delivery_notes
logistics_crews 0..1—N delivery_notes
users (admin) 1—N financial_reports
```

## 8. Edge Cases & Error Handling

- Dua penyewa memesan unit terakhir yang sama → kedua pesanan boleh `pending_confirmation` karena stok dikunci saat persetujuan. Pesanan yang disetujui lebih dulu mengunci stok. Persetujuan berikutnya gagal karena sisa stok dihitung ulang di dalam transaksi, dan Admin/Owner diminta menolak pesanan itu dengan alasan.
- Dua Admin/Owner menyetujui pesanan berbeda untuk unit dan tanggal yang sama bersamaan → `lockForUpdate()` membuat prosesnya berurutan, tidak ada kelebihan unit terkunci.
- Pesanan disetujui setelah `expires_at` → ditolak. Status `expired` tidak dapat disetujui.
- Scheduler (cron) mati → pesanan tidak otomatis `expired`. Pemeriksaan `expires_at` tetap dilakukan saat persetujuan, dan tersedia perintah manual untuk menandai kedaluwarsa.
- Rentang tanggal tidak valid (setup setelah mulai, selesai sebelum mulai, mulai di masa lalu) → input ditolak dengan pesan validasi.
- Stok tidak mencukupi pada salah satu tanggal dalam rentang → barang ditandai tidak tersedia dan checkout ditolak.
- Nominal transfer tidak sama dengan total → unggahan ditolak dengan pesan validasi.
- Berkas bukti transfer bukan gambar atau melebihi batas ukuran → ditolak.
- Penyewa membatalkan pesanan yang sudah `approved`, `rejected`, atau `expired` → ditolak (BR-06).
- Admin/Owner menolak tanpa alasan → ditolak.
- Admin/Owner menonaktifkan barang yang sedang ada di pesanan `approved` → pesanan dan kunci stok tetap utuh, barang hanya hilang dari katalog.
- Admin/Owner mengubah nama atau harga barang → pesanan, invoice, dan surat jalan lama tidak berubah (NFR-10).
- Pembuatan PDF lambat atau gagal → persetujuan tetap tersimpan. Dokumen dibuat ulang saat diunduh bila `file_path` kosong.
- Penyewa mengakses pesanan, invoice, atau bukti transfer milik penyewa lain → 404/403.
- Penyewa membuka halaman dashboard → 403. Halaman katalog publik tidak ikut dilindungi middleware autentikasi.
- Dua permintaan bersamaan menghasilkan nomor dokumen sama → nomor harus tetap unik dan berurutan per hari (FR-19).

## 9. Open Issues

| ID | Pertanyaan/Isu | Status | Catatan |
| --- | --- | --- | --- |
| OI-01 | Tech stack dan arsitektur | Resolved (3 Des) | Laravel + Inertia React + MySQL 8. Lihat [ADR-001](adr/ADR-001-arsitektur.md) (Accepted, 11 Des 2026) dan [ADR-002](adr/ADR-002-file-bersama-per-modul.md) (Accepted, 11 Des 2026). |
| OI-02 | Lokasi hosting staging dan produksi (VPS atau hosting PHP dengan cron) | Open (Ditangguhkan / Opsional, 11 Des) | Proposal menyebut Vercel/Railway, padahal Vercel kurang cocok untuk Laravel. Per 11 Des 2026 dibiarkan menggantung/opsional selama memakai localhost jaringan (LAN); tidak menahan `SETUP-02` (`SETUP-07` dan `deploy.yml` ikut opsional). Lihat [catatan.md](catatan.md) (K-01). |
| OI-03 | Kebijakan backup database dan bukti transfer | Open (Ditangguhkan / Opsional, 11 Des) | Menentukan cara memenuhi NFR-04. Per 11 Des 2026 dibiarkan menggantung/opsional bersamaan OI-02 selama memakai localhost jaringan (LAN); tidak menahan `SETUP-02` (`SETUP-07` ikut opsional). Lihat [catatan.md](catatan.md) (K-02). |
| OI-04 | Penugasan logistik di surat jalan | Open | Asumsi pilihan A: `logistics_crew_id` boleh kosong ([catatan.md](catatan.md) `DB-OI-04`). Menentukan FR-20. |
| OI-05 | Finalisasi business rule BR-04 sampai BR-08 | Open | Perlu konfirmasi Owner MAU SEWA BOOTH. |
| OI-06 | Kebijakan pengembalian dana bila pesanan ditolak atau kedaluwarsa setelah penyewa sudah transfer | Open | Di luar sistem (dilakukan manual oleh Owner), perlu dipastikan dan dicantumkan di SOP. |
| OI-07 | Pembatalan atau perubahan pesanan yang sudah `approved` (stok sudah terkunci) | Open | Belum ada di proposal, UML, maupun skema. Saat ini tidak didukung. |
| OI-08 | Cara pembuatan akun Admin/Owner: seeder (README) atau registrasi dilindungi kode otorisasi (catatan Sequence di db-schema.md) | Open | FR-03 memakai seeder sebagai asumsi. |
| OI-09 | Reset password yang lupa | Open (On Hold, 11 Des) | Fitur bawaan Fortify belum ada di proposal. Per 11 Des 2026 dicatat **di-hold** dulu sebelum diputuskan apakah dipertahankan atau dipangkas saat `SETUP-03`/`FR-02`. Lihat [catatan.md](catatan.md) (K-11). |
| OI-10 | Paket PDF dan Excel final dan kompatibilitasnya dengan versi Laravel | Open | Kandidat: `barryvdh/laravel-dompdf` dan `maatwebsite/excel` (alternatif `phpoffice/phpspreadsheet` bila `maatwebsite/excel` belum mendukung Laravel 13). Lihat [catatan.md](catatan.md) (K-05). |
| OI-11 | Siapa yang menandai `completed` dan bagaimana teardown dilaporkan logistik | Open | Asumsi FR-16: Admin/Owner menandai manual setelah laporan dari logistik. |
| OI-12 | Jadwal proposal (4 bulan) berbeda dengan timeline pengembangan MVP 1–30 Desember | Resolved (8 Des) | Diputuskan pengguna: jadwal mengikuti PRD (1–30 Desember 2026). `TASKS.md` memakai jadwal ini. Proposal tidak diubah dan perbedaannya dicatat di sini. |

## 10. Out of Scope / Future Work

Ditunda ke versi berikutnya, bukan dilarang:
- *Payment gateway* otomatis (Midtrans, Xendit, dll.).
- Akses sistem untuk tim logistik, misalnya laporan teardown langsung dari lapangan.
- Pelacakan pengiriman langsung (*live GPS*).
- Pembayaran DP atau cicilan.
- Pembatalan dan perubahan jadwal pesanan yang sudah disetujui.
- Notifikasi otomatis (email atau WhatsApp).
- Aplikasi mobile atau API terpisah. Service sudah disiapkan agar bisa dipakai API nantinya (ADR-001).
- Produk sewa selain booth dan backdrop.

## 11. Timeline

Periode 1–30 Desember 2026. Hari kerja tiap tahap disesuaikan dengan tingkat kesulitan (mudah 1–2 hari, sedang 3–5 hari, sulit 1 minggu). Pembagian kerja mengikuti proposal: Hafizh dan Reivaldo untuk analisis dan front-end, Tegar dan Joel untuk basis data dan back-end, semua anggota untuk pengujian dan laporan.

| No | Tahap | Tanggal | Tingkat | FR/NFR terkait | Penanggung jawab |
| --- | --- | --- | --- | --- | --- |
| 1 | Analisis dan perancangan: PRD, skema database, ADR, UML, mockup | 1–3 Des | Sedang | Semua | Semua anggota |
| 2 | Setup proyek: starter kit Laravel, pangkas, `.env`, migrasi, seeder, auth, peran | 4–5 Des | Mudah | FR-01 sampai FR-03, NFR-06, NFR-09 | Tegar, Joel |
| 3 | Manajemen barang dan katalog publik | 6–7 Des | Mudah | FR-04, FR-05, NFR-01 | Hafizh, Reivaldo (UI), Tegar (back-end) |
| 4 | Kalender stok, cek ketersediaan, dan `StockLockService` dengan *concurrency test* | 8–14 Des | Sulit | FR-06, FR-14 (bagian kunci), NFR-05, NFR-07 | Tegar, Joel |
| 5 | Pemesanan, perhitungan harga, unggah bukti transfer, Pesanan Saya | 15–17 Des | Sedang | FR-07 sampai FR-11, FR-19, NFR-08, NFR-11 | Hafizh, Reivaldo, Joel |
| 6 | Validasi pesanan, kedaluwarsa otomatis, invoice, dan surat jalan PDF | 18–22 Des | Sulit | FR-12 sampai FR-18, FR-20 | Tegar, Joel |
| 7 | Dashboard dan laporan keuangan (PDF/Excel) | 23–25 Des | Sedang | FR-21, FR-22 | Hafizh, Reivaldo, Joel |
| 8 | Pengujian: *black-box*, *concurrency*, UAT | 26–28 Des | Sedang | Semua P0 dan P1 | Semua anggota |
| 9 | Perbaikan temuan, laporan akhir, dan manual operasional. Code freeze 30 Des | 29–30 Des | Mudah | Semua | Semua anggota |

> **Catatan:** tahap 4 sengaja dikerjakan lebih awal karena penguncian stok adalah risiko teknis terbesar (ADR-001). Bila tahap 4 mundur, FR-20 (P2) dan FR-22 (ekspor PDF) menjadi kandidat untuk ditunda.

Pemecahan tahap ini menjadi task, workstream (W0, W1, W2), dan dependensi ada di [TASKS.md](TASKS.md). Penanggung jawab per task diisi di GitHub Issues/Projects, bukan di dokumen.

## 12. Riwayat Versi

- Versi 1.3 · 12 Desember 2026: sinkronisasi rujukan sistem desain di header dan `NFR-08` ke [DESIGN.md](../DESIGN.md) (root repo) sebagai acuan visual MVP (monokrom netral Light & Dark Mode), sementara [DESIGN-landing-page.md](DESIGN-landing-page.md) tetap menjadi acuan struktur halaman penyewa dan opsi palet merek pasca-MVP.
- Versi 1.2 · 11 Desember 2026: sinkronisasi Open Issues bagian 9 (`OI-01` merujuk [ADR-001](adr/ADR-001-arsitektur.md) & [ADR-002](adr/ADR-002-file-bersama-per-modul.md) berstatus Accepted; `OI-02` & `OI-03` ditangguhkan/opsional untuk pemakaian localhost jaringan/LAN beserta catatan pada NFR-03 & NFR-04; `OI-09` berstatus On Hold sebelum `SETUP-03`/`FR-02`; `OI-10` mencatat alternatif `phpoffice/phpspreadsheet` untuk Laravel 13) mengikuti keputusan 11 Desember 2026 di [catatan.md](catatan.md), serta penyelarasan rujukan `DB-OI-03`/`DB-OI-04` agar tidak bentrok dengan `OI-01`–`OI-12` PRD.
- Versi 1.1 · 8 Desember 2026: OI-12 diputuskan (jadwal pengembangan mengikuti PRD, 1–30 Desember 2026); rujukan ke [TASKS.md](TASKS.md) di header dan bagian 11; header tidak lagi merujuk dokumen acuan proyek lain; bagian Riwayat Versi ditambahkan.
- Versi 1.0 · 3 Desember 2026: draf awal, disusun dari proposal PPL (F01–F06, NFT01–NFT04, NFQ01–NFQ04), [db-schema.md](db-schema.md), [catatan.md](catatan.md), dan [ADR-001](adr/ADR-001-arsitektur.md).
