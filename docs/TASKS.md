# Tasks — MAUSEWABOOTH

Versi 1.4 · 12 Desember 2026

Reference: [PRD.md](PRD.md). Setiap task merujuk ID requirement di sana (FR/NFR/BR). Kalau ID di PRD berubah, update juga di sini. Task yang bergantung pada Open Issue yang masih "Open" di PRD mencantumkan ID-nya (misal "OI-02") di kolom Depends on; bagian yang terdampak dikerjakan setelah isu itu diputuskan. Keputusan teknis ada di [ADR-001](adr/ADR-001-arsitektur.md), keputusan dan asumsi skema di [catatan.md](catatan.md), dan kebutuhan awal di [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md).

**Dokumen ini adalah rencana, bukan pelacak status.** Status setiap task (siapa mengerjakan, sedang di tahap apa) ada di GitHub Issues dan papan Project; checkbox di sini hanya diperbarui PM di setiap milestone. Rencana teknis per task ditulis di issue-nya, bukan di sini, agar dokumen ini tetap ringkas. Issue dibuat dari file ini lewat `scripts/create-issues.mjs`. Alur kerja per task ada di [CONTRIBUTING.md](CONTRIBUTING.md) dan aturan menulis kode di [AGENTS.md](AGENTS.md).

## Ringkasan pembagian

Nama penanggung jawab tidak dicantumkan di dokumen ini. Isi di GitHub Issues/Projects. Pekerjaan dibagi ke dua workstream yang masing-masing dipegang satu kelompok, ditambah W0 yang dikerjakan bersama di awal.

| Workstream | Isi | Task |
| --- | --- | --- |
| W0 Setup | Repo, starter kit, skema database, seeder, auth dan peran, staging, dokumen | SETUP-01 sampai SETUP-10, FR-01–03, NFR-06, NFR-09 |
| W1 Portal penyewa, pemesanan & laporan | Katalog, pemesanan, harga, bukti transfer, Pesanan Saya, pembatalan, dashboard, laporan | FR-04–05, FR-07–11, FR-21–22 |
| W2 Kalender stok, validasi & dokumen | Kalender dan kunci stok, kedaluwarsa, validasi pesanan, penomoran, invoice, surat jalan, tim logistik | FR-06, FR-12–20 |
| Semua | Concurrency stok, isolasi data, mobile-first, pengujian, laporan akhir | NFR-01, NFR-02, NFR-07, NFR-08, NFR-11, QA-01 sampai QA-05 |

Pembagian mengikuti kesulitan teknis di PRD bagian 11: W2 memegang bagian paling berisiko (penguncian stok dan dokumen PDF), sedangkan W1 memegang sebagian besar layar penyewa. NFR-03 (hosting) dan NFR-04 (backup) dipenuhi lewat SETUP-07.

## Target waktu

Mengikuti timeline PRD bagian 11 (1–30 Desember 2026). Proposal menyebut 4 bulan, tetapi PRD dan dokumen ini memakai jadwal Desember (OI-12).

| Tanggal | Target |
| --- | --- |
| 1–3 Des | Analisis dan perancangan selesai: PRD, skema database, ADR, UML, mockup |
| 4–5 Des | W0 selesai: repo, starter kit terpangkas, skema, seeder, auth, peran (FR-01–03) |
| 6–7 Des | Manajemen barang dan katalog publik (FR-04, FR-05) |
| 8–14 Des | Kalender stok, cek ketersediaan, `StockLockService` dengan concurrency test (FR-06, NFR-07) |
| 15–17 Des | Pemesanan, harga, bukti transfer, Pesanan Saya (FR-07–10, FR-19) |
| 18–22 Des | Validasi pesanan, kedaluwarsa, invoice, surat jalan. Semua task P0 selesai dan sudah di-merge |
| 23–25 Des | Dashboard dan laporan (FR-21, FR-22). Semua task P1 selesai |
| 26–28 Des | Pengujian: black-box, concurrency, UAT |
| 29–30 Des | Perbaikan temuan, laporan akhir, manual operasional. Code freeze 30 Des; rilis pertama `dev` → `main` (v0.1.0) |

## Urutan dan blocking

```mermaid
flowchart LR
  S[W0 Setup<br/>SETUP-01..10<br/>FR-01..03] --> W1a[W1 Barang & katalog<br/>FR-04..05]
  W1a --> W2a[W2 Kalender stok<br/>FR-06]
  S --> W2n[W2 Penomoran<br/>FR-19]
  W2a -->|ketersediaan| W1b[W1 Pemesanan<br/>FR-07..10]
  W2n -->|kode pesanan| W1b
  W1b --> W2b[W2 Validasi & kunci stok<br/>FR-12..15]
  W2a --> W2b
  W2b --> W2c[W2 Invoice & surat jalan<br/>FR-17..18]
  W2b --> W1c[W1 Dashboard & laporan<br/>FR-21..22]
  W2c --> W1c
  W2c --> QA[QA & UAT]
  W1c --> QA
```

Jalur kritis: **SETUP-05 → FR-04 → FR-06 → FR-07 → FR-14 → FR-17 dan FR-18**. Penguncian stok sengaja dikerjakan lebih awal (tahap 8–14 Des) karena menjadi risiko teknis terbesar (ADR-001). Bila FR-06 atau FR-14 mundur, FR-20 (P2) dan ekspor PDF di FR-22 menjadi kandidat untuk ditunda.

## Kontrak antar workstream

Disepakati di hari pertama agar dua workstream bisa bekerja paralel dengan data contoh dari seeder.

- **Ketersediaan dan kunci stok (W2):** `StockLockService` menyediakan hitung sisa stok per tanggal untuk rentang `setup_date` sampai `teardown_date`, dan penguncian atomik saat persetujuan. W1 memanggil method ketersediaan dari checkout (FR-07) dan tidak menulis ke tabel `stock_locks` secara langsung.
- **Pesanan (W1):** `OrderService` membuat pesanan dan item dari keranjang, menghitung harga (FR-08), serta membatalkan pesanan (FR-11). W1 pemilik model `Order` dan `OrderItem`. W2 hanya mengubah status lewat aksi validasi (setujui, tolak, kedaluwarsa, selesai) di service milik W2.
- **Penomoran dokumen (W2):** satu service menerbitkan `MSB-`, `INV-`, dan `SJ-` berurutan per hari (WIB) dan aman untuk permintaan bersamaan. W1 memanggilnya saat membuat pesanan. Karena itu FR-19 dikerjakan di awal tahap pemesanan (15 Des), bukan di akhir tahap dokumen.
- **Dokumen (W2):** `DocumentService` membuat PDF invoice dan surat jalan. Kegagalan PDF tidak membatalkan persetujuan; dokumen dibuat ulang saat diunduh (PRD bagian 8). W1 hanya menautkan unduhan invoice di Pesanan Saya.
- **Laporan (W1):** angka pendapatan dihitung dari pembayaran berstatus `valid`. Perubahan definisi angka dibahas dulu dan dicatat sebagai ADR.
- **Skema tabel:** mengikuti `db-schema.md`. Perubahan skema lintas workstream dibahas di stand-up sebelum dibuat migrasinya.

---

## W0 — Setup (4–5 Des)

Semua task W0 memblokir tim. Prioritas P0.

- [ ] **SETUP-01** — Buat repo GitHub dan aturan dasar (Module: Repo)
  - Acceptance: (a) repo dengan branch `main` dan `dev`; `dev` menjadi default branch; kedua branch dilindungi (wajib PR + 1 review, merge ke `main` hanya PM); semua anggota sudah diundang; (b) isi `.github/` sesuai proyek ini: template issue dan PR tersedia tanpa isi contoh proyek lain, workflow `tests` hijau setelah SETUP-02, dan workflow `deploy` disesuaikan setelah hosting diputuskan (OI-02) atau dinonaktifkan sementara. Task selesai bila (a) dan (b) terpenuhi.
  - Depends on: —

- [ ] **SETUP-02** — Install Laravel dengan starter kit React (Module: Setup)
  - Acceptance: project berjalan lokal dengan MySQL 8; Pest terpasang dan `php artisan test` lulus; zona waktu `Asia/Jakarta`; locale `id`; `.env.example` lengkap tanpa secret.
  - Depends on: SETUP-01

- [ ] **SETUP-03** — Pangkas starter kit (Module: Auth) · NFR-06
  - Acceptance: verifikasi email, 2FA, dan Teams tidak aktif; registrasi publik hanya membuat peran `tenant`; halaman welcome dan dashboard contoh terhapus beserta referensi route-nya; halaman ganti password tetap ada; `npm run build` dan `php artisan test` lulus.
  - Depends on: SETUP-02

- [ ] **SETUP-04** — Token desain dan kerangka layout dasar (Module: UI) · NFR-01
  - Acceptance: seluruh token warna Light & Dark Mode (monokrom netral), token semantik status (`success`, `warning`, `destructive`, `info`), font (`Plus Jakarta Sans` + `--font-mono`), skala `--text-2xs`, dan radius (`sm`–`2xl`) mengikuti `DESIGN.md` di satu file (`resources/css/app.css`); komponen `Badge` menyediakan 7 varian resmi (`default`, `secondary`, `outline`, `destructive`, `success`, `warning`, `info`); tiga layout resmi tersedia dan adaptif Light/Dark Mode: `tenant-layout.tsx` (publik & penyewa, pola sidebar `variant="inset"` tanpa footer, mobile-first 360 px tanpa scroll horizontal, menu terpisah dari Admin + slot akun/logout & Masuk/Daftar), `app-layout.tsx` (dashboard Admin/Owner dengan `overflow-x-clip` dan `min-w-0`), dan `auth-layout.tsx`. Palet merek "Bold Event" di `docs/DESIGN-landing-page.md` bersifat opsional pasca-MVP.
  - Depends on: SETUP-03

- [ ] **SETUP-05** — Migrasi skema inti, model, dan enum (Module: Database) · NFR-09, NFR-10
  - Acceptance: 11 tabel aplikasi di `db-schema.md` termigrasi lengkap dengan index, foreign key, dan unique constraint (termasuk `payments.order_id` UNIQUE); model dengan relasi dan cast; enum `Role` dan `OrderStatus` (PHP backed enum); nilai uang BIGINT rupiah tanpa desimal; tanggal bisnis memakai WIB.
  - Depends on: SETUP-03, SETUP-09
  - Catatan: memblokir semua workstream.

- [ ] **SETUP-06** — Seeder data contoh (Module: Database) · FR-03
  - Acceptance: satu perintah menghasilkan 1 akun Admin/Owner, 2 akun penyewa, kategori, beberapa barang booth dan backdrop dengan stok berbeda, serta beberapa pesanan contoh dalam status berbeda. Dua penyewa dipakai untuk menguji isolasi data (NFR-11).
  - Depends on: SETUP-05

- [ ] **SETUP-07** — Deploy staging (Module: Infra) · NFR-03, NFR-04
  - Acceptance: staging men-deploy branch `dev` dan bisa diakses lewat HTTPS dari HP; scheduler (cron) berjalan; storage privat untuk bukti transfer; deploy ulang terdokumentasi; backup harian database dan berkas bukti transfer aktif dan terbukti bisa dipulihkan.
  - Depends on: SETUP-02, OI-02, OI-03
  - Catatan: target paling lambat 8 Des agar FR-12 dan unggah bukti transfer bisa dites di server nyata. Bila OI-02 belum diputuskan, mulai dengan staging sementara.

- [ ] **SETUP-08** — Dokumen di repo (Module: Docs)
  - Acceptance: `DESIGN.md` (root repo), `docs/PRD.md`, `docs/TASKS.md`, `docs/db-schema.md`, `docs/catatan.md`, `docs/adr/`, `docs/DESIGN-landing-page.md`, `docs/README.md`, `docs/CONTRIBUTING.md`, `docs/AGENTS.md`, dan `docs/LARAVEL-UNTUK-NEXTJS.md` ada di repo; setiap task di file ini sudah menjadi GitHub Issue lewat `scripts/create-issues.mjs`.
  - Depends on: SETUP-01

- [ ] **SETUP-09** — Finalisasi db-schema.md (Module: Database)
  - Acceptance: semua tabel MVP terdefinisi beserta kolom, tipe, index, dan relasi; keputusan di `catatan.md` (`DB-OI-03`, `DB-OI-04`, G-01 sampai G-10) sudah tercermin; versi dokumen naik ke 1.0 dan disepakati tim sebelum migrasi dibuat.
  - Depends on: PRD.md bagian 7

- [ ] **SETUP-10** — Fitur contoh sebagai pola acuan: Kelola Kategori (Module: Katalog) · FR-04
  - Acceptance: kategori bisa dibuat, diurutkan, diganti nama, dan dihapus (kategori berisi barang tidak bisa dihapus), selesai dari ujung ke ujung dengan seluruh lapisan yang menjadi pola tim: migrasi, model, Form Request, controller tipis, service, Policy, route per modul, halaman Inertia di layout dashboard, dan test Pest (alur utama + akses ditolak). Setiap file punya komentar singkat (bahasa Inggris) yang menjelaskan perannya dalam pola. Dirujuk dari `docs/LARAVEL-UNTUK-NEXTJS.md`.
  - Depends on: SETUP-04, SETUP-05, SETUP-06, FR-02
  - Catatan: bagian kategori dari FR-04. Fitur CRUD lain (barang, tim logistik) meniru struktur ini.

- [ ] **FR-01** — Registrasi penyewa (Module: Auth)
  - Acceptance: pengunjung mengisi nama, email, nomor HP, dan password lalu akun `tenant` terbentuk; email duplikat ditolak; nomor HP wajib; `role` tidak pernah diterima dari input form (ada test); setelah mendaftar, pengguna tidak otomatis login melainkan diarahkan kembali ke halaman login dengan pesan status berhasil.
  - Depends on: SETUP-03, SETUP-05

- [ ] **FR-02** — Login dan akses berbasis peran (Module: Auth) · NFR-06
  - Acceptance: setelah login, penyewa diarahkan ke portal penyewa dan Admin/Owner ke dashboard; penyewa yang membuka halaman dashboard mendapat 403 (diuji dengan test); katalog publik tidak ikut dilindungi middleware autentikasi; pengguna yang login memiliki tombol keluar (logout) termasuk di halaman katalog.
  - Depends on: FR-01
  - Catatan: reset password (OI-09) belum masuk lingkup sampai diputuskan. Sebelum FR-05 (katalog publik) selesai, route `/` untuk tamu sementara diarahkan ke `/login` (route `/katalog` tetap publik).

- [ ] **FR-03** — Akun Admin/Owner lewat seeder (Module: Auth) · OI-08
  - Acceptance: setelah seeder dijalankan, akun Admin/Owner tersedia dan bisa login; tidak ada jalur registrasi publik yang menghasilkan peran `admin` (ada test).
  - Depends on: SETUP-06, FR-02

- [ ] **NFR-06** — Keamanan (Module: Keamanan)
  - Acceptance: password tersimpan sebagai hash (bcrypt atau argon2); dashboard dilindungi autentikasi dan Policy; bukti transfer disimpan di storage privat dan hanya bisa diakses Admin/Owner dan pemilik pesanan lewat route berotorisasi; `.env` dan kredensial tidak ter-commit.
  - Depends on: SETUP-03, SETUP-07
  - Catatan: akses bukti transfer diuji lengkap setelah FR-09.

- [ ] **NFR-09** — Akurasi nilai uang dan waktu (Module: Database)
  - Acceptance: nilai uang BIGINT rupiah tanpa float; seluruh tanggal sewa dan batas 24 jam memakai `Asia/Jakarta`; ada unit test untuk pembulatan dan batas tengah malam WIB.
  - Depends on: SETUP-05

---

## P0 — Must Have (target 22 Des)

### W1 — Portal penyewa & pemesanan

- [ ] **FR-04** — Kelola barang dan kategori (Module: Katalog)
  - Acceptance: Admin/Owner menambah, mengubah, dan menonaktifkan barang (nama, kategori, deskripsi, harga per hari, total stok, foto); perubahan langsung tampil di katalog publik; barang nonaktif hilang dari katalog tanpa menghapus riwayat pesanan; kategori berisi barang tidak bisa dihapus.
  - Depends on: SETUP-10, SETUP-04

- [ ] **FR-05** — Katalog publik (Module: Katalog)
  - Acceptance: tanpa login, barang aktif tampil per kategori dengan foto, deskripsi, dan harga per hari; halaman nyaman di lebar 360 px.
  - Depends on: FR-04

- [ ] **FR-08** — Perhitungan harga (Module: Pesanan) · NFR-10
  - Acceptance: `subtotal = harga satuan × jumlah × rental_days` per barang dengan `rental_days = end_date − start_date + 1`; `total_price` adalah jumlah semua subtotal; tanggal setup dan teardown tidak menambah biaya; dihitung di backend; ada unit test; nama dan harga barang disalin ke `order_items`.
  - Depends on: SETUP-05

- [ ] **FR-07** — Buat pesanan (Module: Pesanan)
  - Acceptance: penyewa yang login mengisi nama acara, `start_date`, `end_date`, `setup_date`, `teardown_date`, dan alamat lalu checkout; pesanan tersimpan `pending_confirmation` dengan `expires_at` = waktu dibuat + 24 jam dan kode `MSB-YYMMDD-NNN`; urutan tanggal `setup_date ≤ start_date ≤ end_date ≤ teardown_date` dan `start_date` bukan masa lalu divalidasi; barang yang sama digabung; checkout ditolak bila stok tidak cukup pada salah satu tanggal; stok belum dikunci.
  - Depends on: FR-06, FR-08, FR-19, FR-05, FR-02

- [ ] **FR-09** — Unggah bukti transfer (Module: Pembayaran)
  - Acceptance: penyewa mengisi nominal, nama pengirim, bank pengirim, tanggal transfer, dan foto bukti; pembayaran tersimpan `pending`; nominal harus sama dengan `total_price`; berkas harus gambar dengan ukuran dibatasi; satu pesanan hanya punya satu pembayaran.
  - Depends on: FR-07, NFR-06

- [ ] **FR-10** — Pesanan Saya dan pelacakan status (Module: Pesanan)
  - Acceptance: penyewa melihat daftar pesanannya dengan status, alasan penolakan bila ada, dan tautan unduh invoice untuk pesanan `approved`; pesanan penyewa lain tidak terlihat.
  - Depends on: FR-09

### W2 — Kalender stok, validasi & dokumen

- [ ] **FR-06** — Cek ketersediaan lewat kalender (Module: Stok) · NFR-05
  - Acceptance: kalender menampilkan sisa unit per tanggal (`total_stock` dikurangi unit terkunci); barang tersedia bila sisa ≥ jumlah diminta pada setiap tanggal `setup_date` sampai `teardown_date`; respons maksimal 2–3 detik; menampilkan skeleton loading saat memuat.
  - Depends on: FR-04, SETUP-06
  - Catatan: bagian ketersediaan dari `StockLockService`. Mulai paling awal karena paling berisiko.

- [ ] **FR-19** — Penomoran dokumen (Module: Dokumen)
  - Acceptance: nomor berformat `MSB-YYMMDD-NNN`, `INV-YYMMDD-NNN`, dan `SJ-YYMMDD-NNN` dengan `NNN` berurutan per hari (WIB) dan unik; dua permintaan bersamaan tidak menghasilkan nomor sama (ada test).
  - Depends on: SETUP-05, NFR-09
  - Catatan: dikerjakan di awal tahap pemesanan (15 Des) karena kode pesanan dipakai FR-07.

- [ ] **FR-12** — Kedaluwarsa otomatis (Module: Pesanan)
  - Acceptance: scheduler mengubah pesanan `pending_confirmation` yang `expires_at`-nya lewat menjadi `expired`; pesanan `expired` tidak bisa disetujui; tersedia perintah manual untuk menandai kedaluwarsa bila cron mati.
  - Depends on: FR-07, SETUP-07

- [ ] **FR-13** — Daftar dan detail pesanan Admin/Owner (Module: Validasi)
  - Acceptance: daftar semua pesanan bisa difilter menurut status; detail menampilkan penyewa, barang, tanggal, alamat, dan bukti transfer.
  - Depends on: FR-09

- [ ] **FR-14** — Setujui pesanan dan kunci stok (Module: Validasi) · NFR-07
  - Acceptance: dalam satu transaksi database: ketersediaan dihitung ulang, stok terkunci per tanggal `setup_date` sampai `teardown_date`, status pesanan menjadi `approved`, pembayaran `valid`, serta invoice dan surat jalan dibuat; bila stok tidak lagi cukup atau pesanan sudah lewat `expires_at`, persetujuan ditolak tanpa perubahan tersimpan.
  - Depends on: FR-13, FR-06, FR-19

- [ ] **FR-15** — Tolak pesanan (Module: Validasi)
  - Acceptance: Admin/Owner menolak dengan alasan wajib; status pesanan `rejected`, pembayaran `rejected`, alasan tersimpan dan tampil ke penyewa; penolakan tanpa alasan ditolak.
  - Depends on: FR-13

- [ ] **FR-17** — Invoice digital (Module: Dokumen)
  - Acceptance: saat persetujuan, invoice `INV-YYMMDD-NNN` terbit otomatis berisi data penyewa, barang, rincian harga, dan total berstatus lunas dalam PDF yang bisa diunduh dan dicetak; penyewa hanya bisa mengunduh invoice pesanannya sendiri; PDF yang gagal dibuat dibuat ulang saat diunduh.
  - Depends on: FR-14, FR-19, OI-10

- [ ] **FR-18** — Surat jalan (Module: Dokumen)
  - Acceptance: saat persetujuan, surat jalan `SJ-YYMMDD-NNN` terbit otomatis berisi daftar barang, nama dan nomor HP penyewa, alamat lokasi, serta tanggal setup dan teardown dalam PDF yang bisa diunduh dan dicetak Admin/Owner; terbit walau belum ada tim logistik yang ditugaskan.
  - Depends on: FR-14, FR-19, OI-10

### Semua workstream

- [ ] **NFR-07** — Keandalan penguncian stok (Module: Stok)
  - Acceptance: penguncian berjalan di dalam `DB::transaction()` dengan `lockForUpdate()` pada baris barang (diurutkan menurut `id`) lalu sisa stok dihitung ulang sebelum baris kunci disisipkan; logika berada di satu service; ada concurrency test yang membuktikan dua persetujuan bersamaan untuk unit dan tanggal yang sama tidak menghasilkan kelebihan unit terkunci.
  - Depends on: FR-14

- [ ] **NFR-11** — Isolasi data penyewa (Module: Keamanan)
  - Acceptance: setiap modul yang menyimpan data penyewa (pesanan, pembayaran, invoice) punya minimal satu test Pest yang membuktikan akses ke data penyewa lain lewat manipulasi ID menghasilkan 404/403; dicek ulang lintas modul sebelum 22 Des.
  - Depends on: FR-10, FR-17

---

## P1 — Should Have (target 25 Des)

- [ ] **FR-11** — Batalkan pesanan (Module: Pesanan) · W1 · BR-06
  - Acceptance: penyewa membatalkan pesanannya sendiri hanya saat `pending_confirmation` dan status menjadi `cancelled`; pembatalan pada status lain ditolak.
  - Depends on: FR-10

- [ ] **FR-16** — Tandai pesanan selesai (Module: Validasi) · W2
  - Acceptance: Admin/Owner menandai pesanan `approved` menjadi `completed`; status lain tidak bisa ditandai selesai.
  - Depends on: FR-14, OI-11

- [ ] **FR-21** — Dashboard (Module: Laporan) · W1
  - Acceptance: ringkasan jumlah pesanan per status, pendapatan, dan grafik transaksi dihitung dari data pesanan dan pembayaran; angka sama dengan data di database.
  - Depends on: FR-14, FR-15

- [ ] **FR-22** — Laporan keuangan dan ekspor (Module: Laporan) · W1
  - Acceptance: untuk rentang tanggal terpilih, laporan menampilkan jumlah transaksi, total pendapatan (pembayaran `valid`), dan daftar transaksi; bisa diunduh sebagai PDF atau Excel; setiap unduhan tercatat di `financial_reports`.
  - Depends on: FR-21, OI-10
  - Catatan: ekspor PDF menjadi kandidat ditunda bila FR-06 atau FR-14 mundur.

---

## P2 — Nice to Have (dikerjakan bila waktu tersisa, digeser duluan bila terlambat)

- [ ] **FR-20** — Data tim logistik dan penugasan (Module: Logistik) · W2
  - Acceptance: Admin/Owner mengelola data tim logistik (nama, nomor HP) dan menugaskannya ke surat jalan; tim tercatat di surat jalan; surat jalan tetap terbit otomatis tanpa tim; tim logistik tidak mendapat akun.
  - Depends on: FR-18, OI-04

---

## Lintas modul dan QA

- [ ] **NFR-01** — Responsif dan mobile-first (Module: UI) · semua workstream
  - Acceptance: bagian dari definisi selesai setiap PR: halaman penyewa dites di Chrome Android lebar 360 px tanpa scroll horizontal; dashboard nyaman di PC/laptop.

- [ ] **NFR-02** — Kompatibilitas browser (Module: QA) · 26–28 Des
  - Acceptance: alur penyewa dan Admin/Owner berjalan di Chrome, Safari, Firefox, dan Edge versi terbaru tanpa error.
  - Depends on: semua task P0

- [ ] **NFR-08** — Kemudahan penggunaan (Module: UI) · 26–28 Des
  - Acceptance: alur dari memilih booth sampai mengunggah bukti bayar selesai dalam maksimal 5 langkah; pengecekan stok memakai skeleton loading; diukur saat UAT.
  - Depends on: FR-09, FR-06

- [ ] **QA-01** — Pengujian black-box (Module: QA) · semua anggota · 26–28 Des
  - Acceptance: seluruh acceptance criteria P0 dan P1 dan edge case di PRD bagian 8 dites manual maupun otomatis; temuan dicatat sebagai issue berlabel `bug`.
  - Depends on: semua task P0 dan P1

- [ ] **QA-02** — Pengujian concurrency menyeluruh (Module: QA) · semua anggota · 26–28 Des
  - Acceptance: skenario dua penyewa memesan unit terakhir, dua Admin/Owner menyetujui bersamaan, dan dua permintaan nomor dokumen bersamaan dijalankan di staging; 0 insiden double booking dan 0 nomor dokumen ganda.
  - Depends on: NFR-07, FR-19

- [ ] **QA-03** — User Acceptance Test (Module: QA) · semua anggota · 26–28 Des
  - Acceptance: sampel calon penyewa menyelesaikan cek stok sampai unggah bukti transfer tanpa chat dengan Owner; Owner memproses pesanan sampai invoice dan surat jalan terbit; hasil dan masukan terdokumentasi.
  - Depends on: QA-01

- [ ] **QA-04** — Rekonsiliasi laporan keuangan (Module: QA) · 26–28 Des
  - Acceptance: angka dashboard dan laporan dicocokkan dengan data transaksi di database; 100% sesuai.
  - Depends on: FR-21, FR-22

- [ ] **QA-05** — Perbaikan temuan, laporan akhir, dan manual operasional (Module: Docs) · semua anggota · 29–30 Des
  - Acceptance: temuan QA-01 sampai QA-04 yang berprioritas tinggi diperbaiki; laporan akhir proyek dan manual operasional (termasuk SOP mencocokkan mutasi rekening dan penanganan pengembalian dana, OI-06) selesai; code freeze 30 Des dan rilis `v0.1.0`.
  - Depends on: QA-01, QA-02, QA-03, QA-04

---
**Cara pakai dengan AI coding agent:** berikan satu task per sesi dan sebut ID-nya langsung, misalnya "implementasikan FR-14 dari docs/TASKS.md, acceptance criteria lengkap ada di docs/PRD.md". Jangan berikan beberapa task yang saling terkait erat dalam satu prompt, supaya agent tidak membuat keputusan desain yang saling bertentangan antar fitur. Untuk task yang lintas workstream, rujuk juga bagian "Kontrak antar workstream" di atas.

## Riwayat versi

- Versi 1.4 · 12 Desember 2026: sinkronisasi W0 dengan `DESIGN.md` (root repo) — acceptance `SETUP-04` diperbarui ke sistem desain monokrom netral Light & Dark Mode, token semantik status, 7 varian `Badge`, dan 3 layout resmi (`tenant-layout.tsx`, `app-layout.tsx`, `auth-layout.tsx`); `SETUP-08` mencantumkan `DESIGN.md`; `SETUP-10` menambahkan ketergantungan pada `SETUP-04`.
- Versi 1.3 · 11 Desember 2026: pembaruan alur auth W0 — registrasi (`FR-01`) diarahkan kembali ke `/login` dengan pesan status (tidak auto-login), tombol logout tersedia di halaman katalog (`FR-02`), dan route `/` untuk tamu sementara ke `/login` sebelum `FR-05` selesai.
- Versi 1.2 · 9 Desember 2026: acceptance SETUP-01 dipecah menjadi (a) repo dan branch serta (b) penyesuaian `.github/` (usulan T-05 di `catatan.md`); SETUP-08 memuat `LARAVEL-UNTUK-NEXTJS.md`; SETUP-10 dirujuk dari dokumen itu. Daftar task tidak berubah (44 task).
- Versi 1.1 · 9 Desember 2026: acceptance SETUP-08 memuat `README.md`, `CONTRIBUTING.md`, dan `AGENTS.md`; paragraf pembuka merujuk ke `CONTRIBUTING.md` dan `AGENTS.md`. Daftar task tidak berubah (44 task).
- Versi 1.0 · 8 Desember 2026: versi awal, disusun dari PRD v1.0 (FR-01–22, NFR-01–11), `db-schema.md` v0.3, dan timeline Desember di PRD bagian 11. Dua workstream (W1, W2) ditambah W0 setup.
