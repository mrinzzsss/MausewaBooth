# Catatan Perancangan Database — MAUSEWABOOTH

Pelengkap [db-schema.md](db-schema.md). Berisi keputusan, asumsi, dan perbedaan antara file diagram `UML` dengan skema database. Bagian 5 sampai 7 juga memuat catatan penyusunan dokumen proyek. Diperbarui 11 Desember 2026.

## 1. Keputusan yang Sudah Diambil

| ID | Keputusan | Tanggal | Alasan |
| --- | --- | --- | --- |
| OI-01 | Akun penyewa dan Admin/Owner disatukan di tabel `users` dengan kolom `role` (`tenant`, `admin`). Tabel `admins` dari UML dihapus | 3 Des 2026 | Mengikuti dokumen referensi. Login dan autentikasi cukup satu alur |
| OI-02 | Stack: Laravel (starter kit React resmi) + MySQL 8 | 3 Des 2026 | Lihat bagian 3 |
| G-01 | Alur pembayaran mengikuti Activity 2: bayar lunas saat checkout, batas konfirmasi 1x24 jam, status `expired` | 2 Des 2026 | Dipilih pengguna |
| G-02 | Tabel `payments` menambah `sender_name` dan `sender_bank` untuk "data transfer" | 3 Des 2026 | Dikonfirmasi pengguna |
| OI-03 | Stok terkunci dari `setup_date` sampai `teardown_date` (pilihan B), bukan hanya tanggal sewa. Harga tetap dihitung dari `start_date`–`end_date` | 3 Des 2026 | Mencegah *double booking* dan bentrok di lapangan (NFQ03). Lihat bagian 3 |
| G-05 | Format nomor dokumen: `MSB-YYMMDD-NNN` (pesanan), `INV-YYMMDD-NNN` (invoice), `SJ-YYMMDD-NNN` (surat jalan) | 3 Des 2026 | Dipilih pengguna. `NNN` adalah nomor urut per hari |

## 2. Keputusan yang Masih Terbuka

### OI-03: Rentang tanggal yang dikunci di kalender stok (SELESAI: pilihan B)

Saat Admin/Owner menyetujui pesanan, sistem mengunci stok per tanggal di `stock_locks`. Pertanyaannya: tanggal mana saja yang dikunci?

Contoh: booth disewa untuk event 10–11 Desember. Logistik memasang booth tanggal 9 Desember dan membongkarnya tanggal 12 Desember.

| Pilihan | Tanggal terkunci | Akibat |
| --- | --- | --- |
| A. Tanggal sewa saja (UML Sequence) | 10–11 Des | Penyewa lain bisa memesan unit yang sama untuk event 9 atau 12 Des. Unit masih terpasang di lokasi pertama, sehingga **bentrok di lapangan** |
| B. Setup sampai teardown | 9–12 Des | Unit benar-benar tidak bisa dipesan selama masih terpakai. Stok lebih aman, tetapi unit terlihat "penuh" lebih lama |

**Saran: pilih B**, karena tujuan utama sistem adalah mencegah *double booking* (NFQ03). Perubahan yang dibutuhkan kecil: yang dikunci menjadi `setup_date` sampai `teardown_date`, dan kolom `rental_days` serta harga tetap dihitung dari `start_date` sampai `end_date`. **Diputuskan 3 Des 2026: pilihan B.** Skema sudah disesuaikan.

### OI-04: Penugasan logistik di surat jalan

ERD UML mewajibkan setiap surat jalan punya tim logistik. Padahal surat jalan dibuat otomatis saat pesanan disetujui, saat belum ada yang ditugaskan, dan tim logistik tidak punya akses sistem.

| Pilihan | Akibat |
| --- | --- |
| A. `logistics_crew_id` boleh kosong, diisi admin saat menyerahkan surat jalan | Sesuai alur nyata. Surat jalan tetap bisa terbit otomatis |
| B. Hapus tabel `logistics_crews`; admin cukup mencetak dan menyerahkan dokumen | Skema lebih sederhana, tetapi data tim tidak tercatat |

**Saran: pilih A.** Skema saat ini memakai A.

### Tambahan `order_items.item_name` (G-04)

UML hanya menyimpan harga satuan, bukan nama barang. Bila admin mengganti nama barang di katalog, invoice dan surat jalan lama ikut berubah. Menyimpan salinan nama di `order_items` mencegah hal itu, dengan biaya satu kolom.

**Saran: pertahankan.** Skema saat ini memakainya.

## 3. Soal Stack (OI-02)

Pada pesan pengguna tertulis "laravel rust". Tidak ada produk Laravel bernama Rust, jadi diasumsikan yang dimaksud **starter kit React resmi Laravel** (Inertia + React), seperti yang dipakai dokumen referensi. Mohon dikoreksi bila maksudnya lain.

Rekomendasi: **pakai starter kit React, bukan memisah API dan frontend.**

- Cocok dengan kebutuhan proposal: web responsif, satu server, tanpa aplikasi mobile.
- Login, session, hash password, dan validasi sudah tersedia (NFQ02).
- Kunci stok dengan transaksi database (`lockForUpdate()`) dan Scheduler untuk pesanan kedaluwarsa tersedia di Laravel (NFQ03, G-07).
- MySQL 8 InnoDB mendukung transaksi dan penguncian baris yang dibutuhkan.
- Satu repo dan satu deployment lebih mudah bagi tim kecil.

Catatan: portal penyewa yang bersifat publik (katalog) tidak membutuhkan login. Pastikan halaman katalog tidak ikut dilindungi middleware autentikasi.

## 4. Perbedaan UML dan Skema

Bagian ini menjadi daftar perbaikan untuk file `UML`.

| ID | Perbedaan | Penanganan di skema | Perbaikan di UML |
| --- | --- | --- | --- |
| G-01 | ERD, Class, Sequence memakai DP + pelunasan (`tagihan.jenis`, `invoice.status_bayar`, `total_dibayar`) | Lunas saat checkout. `payments.order_id` UNIQUE, `invoices` tanpa status bayar | Ubah ERD, Class, Sequence, dan Activity awal |
| G-03 | Rentang kunci stok tidak jelas (lihat OI-03) | `setup_date`–`teardown_date` (OI-03, pilihan B) | Ubah Sequence agar mengunci setup sampai teardown |
| G-04 | Class `DetailPesanan` tanpa nama barang | `order_items.item_name` | Tambahkan atribut |
| G-06 | ERD mewajibkan surat jalan punya logistik | `logistics_crew_id` nullable (lihat OI-04) | Ubah relasi menjadi 0..1 |
| G-07 | `expires_at` dan status kedaluwarsa hanya ada di Activity 2 | `orders.expires_at`, status `expired` | Tambahkan ke Class dan ERD |
| G-08 | `detail_pesanan` dan `kalender_stok` tidak ada di ERD | `order_items` dan `stock_locks` | Tambahkan ke ERD |
| G-09 | ERD menghubungkan `users` ke `tagihan` tanpa `pesanan` ke `tagihan` | `payments` punya `order_id` dan `user_id` | Tambahkan relasi |
| G-10 | UML memakai bahasa Indonesia (`pesanan`, `barang`, `tagihan`) dan tabel `admin` terpisah | Bahasa Inggris dan satu tabel `users` | Ubah penamaan atau tambahkan tabel padanan |

Padanan nama UML ke skema:

| UML | Skema |
| --- | --- |
| `users`, `admin/owner` | `users` (kolom `role`) |
| `kategori` | `categories` |
| `barang` | `items` |
| `pesanan` | `orders` |
| `detail_pesanan` | `order_items` |
| `kalender_stok` | `stock_locks` |
| `tagihan` | `payments` |
| `invoice` | `invoices` |
| `surat_jalan` | `delivery_notes` |
| `lapangan/logistik` | `logistics_crews` |
| `laporan_keuangan` | `financial_reports` |

## 5. Catatan dari TASKS.md dan CONTRIBUTING.md

Hal-hal yang diputuskan sementara saat menyusun [TASKS.md](TASKS.md) dan [CONTRIBUTING.md](CONTRIBUTING.md). Kolom Status menunjukkan posisi per 9 Desember 2026.

| ID | Hal | Posisi saat ini | Status |
| --- | --- | --- | --- |
| T-01 | Fitur contoh pola acuan (SETUP-10) memakai **Kelola Kategori**, bagian dari FR-04 | Kategori dikerjakan di W0 sebagai SETUP-10; barang dan katalog publik tetap di FR-04 (W1). Acuan Colab POS memakai fitur CRUD pertama yang sama jenisnya | Dibiarkan, dicek ulang tim |
| T-02 | FR-19 (penomoran dokumen) ada di W2 tetapi dijadwalkan 15 Des, lebih awal dari tahap dokumen (18–22 Des) | Dikerjakan di awal tahap pemesanan karena kode `MSB-YYMMDD-NNN` dipakai FR-07 (W1). Tertulis di Catatan task FR-19 | Dibiarkan, dicek ulang tim |
| T-03 | NFR-03 (hosting) dan NFR-04 (backup) bukan task sendiri | Dipenuhi lewat SETUP-07. Bergantung pada keputusan K-01 dan K-02 (bagian 7) yang saat ini dibiarkan menggantung (memakai localhost jaringan); tidak perlu dibuat di SETUP-02 (opsional) | Ditangguhkan / opsional (K-01, K-02) |
| T-04 | Label NFR-07 dan NFR-11 | Berlabel `P0` dan `qa` tanpa `W1`/`W2` karena melintasi dua workstream. NFR-01, NFR-02, NFR-08, dan QA-01 sampai QA-05 hanya berlabel `qa` dan masuk milestone QA | Dibiarkan (label tidak diubah), dicek ulang tim |
| T-05 | Status checkbox TASKS.md dan acceptance SETUP-01 | Acceptance SETUP-01 dipecah menjadi (a) repo dan branch serta (b) penyesuaian `.github/`. Semua checkbox tetap kosong sampai issue dibuat dan PM memperbarui di milestone | **Selesai** (diterapkan 9 Des, TASKS v1.2) |
| T-06 | Istilah **PM** di CONTRIBUTING.md dan AGENTS.md | Peran PM ditetapkan kepada **Joel** (11 Des 2026) dan dicatat di `CONTRIBUTING.md` | **Selesai** (K-13) |
| T-07 | Aturan "file bersama per modul" (`routes/<modul>.php`, `resources/js/navigation/<modul>.ts`, seeder, Policy, `lang/id/<modul>.php`) di CONTRIBUTING bagian 6a, AGENTS, dan LARAVEL-UNTUK-NEXTJS | Disetujui (11 Des 2026); `docs/adr/ADR-002-file-bersama-per-modul.md` telah dibuat dan dirujuk dari CONTRIBUTING, AGENTS, LARAVEL-UNTUK-NEXTJS, serta README | **Selesai** (K-14) |
| T-08 | `.github/` belum sesuai proyek | Template PR sudah disesuaikan (9 Des). `tests.yml` memanggil `composer ci:check` yang baru ada setelah SETUP-02. `deploy.yml` masih menunjuk `~/apps/pos` dengan Docker dan runner self-hosted (opsional selama memakai localhost jaringan, lihat K-01) | **Sebagian selesai**; `tests.yml` menunggu SETUP-02, `deploy.yml` opsional |
| T-09 | Versi `db-schema.md` | Naik ke v1.0 (11 Des 2026) setelah disetujui tim (SETUP-09) | **Selesai** (K-03) |
| T-10 | Status ADR-001 | Disetujui menjadi **Accepted** (11 Des 2026) bersama ADR-002 | **Selesai** (K-04) |

## 6. Log pembaruan dokumen

| Tanggal | Dokumen | Perubahan | Sumber |
| --- | --- | --- | --- |
| 8 Des 2026 | `TASKS.md` v1.0 dan `scripts/create-issues.mjs` | 44 task, dua workstream (W1, W2) di samping W0; script disesuaikan (label W0–W2, milestone 5, 22, 25, 28 Des) | PRD bagian 11 |
| 8 Des 2026 | `CONTRIBUTING.md`, `AGENTS.md` | Dibuat dari acuan, disesuaikan ke penguncian stok dan akses data penyewa | `docrefrenceori`, PRD, ADR-001 |
| 8 Des 2026 | `PANDUAN-AGENT-DOKUMEN.md` | Panduan agent untuk meneruskan penyusunan dokumen | Permintaan pengguna |
| 9 Des 2026 | `README.md`, `PRD.md` v1.1 | Tabel dokumentasi, jadwal Desember, Kontribusi; OI-12 Resolved; Riwayat Versi (bagian 12) | Keputusan pengguna |
| 9 Des 2026 | `db-schema.md` v0.4, `ADR-001` | Rujukan acuan dibersihkan, konteks 4 bulan menjadi satu bulan, "Belum diputuskan" diselaraskan dengan PRD | PRD bagian 9 dan 11 |
| 9 Des 2026 | `TASKS.md` v1.2 | SETUP-01 dipecah (T-05); SETUP-08 dan SETUP-10 merujuk dokumen baru | Keputusan pengguna |
| 9 Des 2026 | `.github/pull_request_template.md` | Isi contoh proyek lain dihapus; checklist disesuaikan | T-08 |
| 9 Des 2026 | `LARAVEL-UNTUK-NEXTJS.md` | Dibuat dari acuan, contoh barang, pesanan, dan penguncian stok | `docrefrenceori`, PRD, ADR-001 |
| 11 Des 2026 | `AGENTS.md` | Menambah bagian "Git, issue, dan PR lewat GitHub CLI" setelah "Cara kerja AI agent": branch dari `dev`, PR ke `dev`, judul PR mengikuti format commit, agent tidak merge dan tidak mengubah `.github/` atau pengaturan repo tanpa izin PM, tanpa force push, tanpa token di commit. Pola nama branch `<tipe>/<id-task>-<deskripsi-singkat>` masih perlu dicocokkan dengan CONTRIBUTING (K-17) | Permintaan pengguna (analisis `test.github`, bagian "Agar agent bisa buat issue dan PR") |
| 11 Des 2026 | `PANDUAN-ISSUE-DAN-PR.md`, `README.md` | Panduan baru: peta folder `docs/`, alur issue sampai PR, contoh memakai dokumen untuk satu task. Baris ditambahkan ke tabel Dokumentasi README. Pola branch di `AGENTS.md` ternyata sudah setara dengan CONTRIBUTING bagian 3 (`<jenis>/<ID-task>-<deskripsi>`), jadi K-17 praktis selesai | Permintaan pengguna |
| 11 Des 2026 | `catatan.md` | Log di atas dan bagian 8 (audit kelengkapan dokumen) ditambahkan | Permintaan pengguna |
| 11 Des 2026 | `db-schema.md` v1.0, `CONTRIBUTING.md`, `PANDUAN-AGENT-DOKUMEN.md`, `catatan.md` | PM ditetapkan kepada Joel (K-13 selesai); `db-schema.md` disetujui naik ke v1.0 (K-03 selesai, K-22 selaras); hosting & backup (K-01, K-02) dibiarkan menggantung karena memakai localhost jaringan dan dicatat tidak perlu dibuat di SETUP-02 (opsional) | Keputusan pengguna |
| 11 Des 2026 | `adr/ADR-002-file-bersama-per-modul.md`, `CONTRIBUTING.md`, `AGENTS.md`, `LARAVEL-UNTUK-NEXTJS.md`, `README.md`, `PANDUAN-ISSUE-DAN-PR.md`, `PANDUAN-AGENT-DOKUMEN.md`, `catatan.md` | Aturan file bersama per modul disetujui (K-14 selesai, T-07 & K-20 selesai); `ADR-002` dibuat dan dirujuk lintas dokumen | Keputusan pengguna |
| 11 Des 2026 | `adr/ADR-001-arsitektur.md`, `adr/ADR-002-file-bersama-per-modul.md`, `PANDUAN-AGENT-DOKUMEN.md`, `catatan.md` | Status `ADR-001` dan `ADR-002` diubah dari `Proposed` menjadi `Accepted` (K-04 dan T-10 selesai) | Keputusan pengguna |
| 11 Des 2026 | `SETUP-02` (kode proyek), `catatan.md` | Proyek diinisialisasi memakai starter kit React terbaru (Opsi B: Laravel 13.46, Inertia 3.8, React 19.2, Fortify 1.45, Wayfinder 0.1.23, Larastan 3.16, Pest 4.7, Vite+) agar selaras penuh dengan ADR-001, AGENTS.md, dan acuan `E:\pos`. Keputusan reset password (`OI-09` / K-11) dicatat **di-hold** dulu sebelum diputuskan di SETUP-03/FR-02 | Keputusan pengguna |

Belum dibuat: `DESIGN.md` (tidak dibuat, keputusan pengguna), `CLAUDE.md` (opsional, K-16).

## 7. Keputusan yang perlu diambil

Urut menurut dampaknya ke jadwal. "PRD OI-xx" merujuk ke Open Issue di [PRD.md](PRD.md) bagian 9. Penomoran OI di bagian 1 dan 2 catatan ini berbeda dengan PRD; selalu sebut sumbernya.

| ID | Keputusan | Pilihan atau asumsi saat ini | Menahan | Perlu sebelum |
| --- | --- | --- | --- | --- |
| K-01 | Lokasi hosting staging dan produksi (PRD OI-02) | **Dibiarkan menggantung (11 Des 2026):** aplikasi akan dipakai lewat **localhost jaringan (LAN)**, sehingga **tidak perlu dibuat di SETUP-02 (opsional di SETUP-02)**; SETUP-07 dan `deploy.yml` ikut opsional selama memakai localhost jaringan | Tidak menahan SETUP-02 (opsional untuk SETUP-07, `deploy.yml`, NFR-03) | Opsional (bila nanti pindah ke hosting/VPS) |
| K-02 | Kebijakan backup database dan bukti transfer (PRD OI-03) | **Dibiarkan menggantung bersamaan K-01 (11 Des 2026):** memakai localhost jaringan, **tidak perlu dibuat di SETUP-02 (opsional di SETUP-02)** | Tidak menahan SETUP-02 (opsional untuk SETUP-07, NFR-04) | Opsional (bersamaan K-01) |
| K-03 | Persetujuan tim atas `db-schema.md` untuk naik ke v1.0 (T-09) | **Selesai (11 Des 2026):** disetujui naik ke v1.0 sebagai baseline migrasi (SETUP-09) | — | Selesai |
| K-04 | Status ADR-001: Proposed atau Accepted (T-10) | **Selesai (11 Des 2026):** `ADR-001` dan `ADR-002` diubah ke `Accepted` | — | Selesai |
| K-05 | Paket PDF dan Excel final (PRD OI-10) | `barryvdh/laravel-dompdf` dan `maatwebsite/excel` (alternatif `phpoffice/phpspreadsheet` seperti di `E:\pos` bila `maatwebsite/excel` belum mendukung Laravel 13) | FR-17, FR-18, FR-22 | Sebelum 18 Des |
| K-06 | Penugasan logistik di surat jalan (PRD OI-04) | Pilihan A: `logistics_crew_id` boleh kosong | FR-20 (P2) | Bila FR-20 dikerjakan |
| K-07 | Konfirmasi business rule BR-04 sampai BR-08 dengan Owner (PRD OI-05) | Berstatus sementara | Semua FR terkait | Sebelum UAT |
| K-08 | Pembatalan atau perubahan pesanan yang sudah `approved` (PRD OI-07) | Tidak didukung di MVP | Edge case dan UAT | Sebelum 22 Des |
| K-09 | Kebijakan pengembalian dana bila pesanan ditolak atau kedaluwarsa setelah transfer (PRD OI-06) | Di luar sistem, dilakukan Owner manual | SOP di QA-05 | Sebelum 29 Des |
| K-10 | Cara pembuatan akun Admin/Owner (PRD OI-08) | Seeder | FR-03 | Sebelum SETUP-06 |
| K-11 | Reset password yang lupa (PRD OI-09) | **Di-hold (11 Des 2026):** belum diputuskan apakah fitur bawaan Fortify dipertahankan atau dipangkas saat SETUP-03; sementara ditahan dulu | FR-02, SETUP-03 | Di-hold (sebelum FR-02) |
| K-12 | Siapa yang menandai `completed` dan cara teardown dilaporkan (PRD OI-11) | Admin/Owner menandai manual | FR-16 (P1) | Sebelum 25 Des |
| K-13 | Siapa yang berperan sebagai PM (T-06) | **Selesai (11 Des 2026):** dipegang oleh **Joel** (dicatat di `CONTRIBUTING.md`) | — | Selesai |
| K-14 | ADR untuk aturan file bersama per modul (T-07) | **Selesai (11 Des 2026):** disetujui; `docs/adr/ADR-002-file-bersama-per-modul.md` dibuat | — | Selesai |
| K-15 | Apakah `PPL - Agen Mossad.md` diperbarui (jadwal 4 bulan dan Vercel/Railway) atau cukup dicatat di PRD | Dicatat di PRD (OI-02, OI-12); proposal tidak diubah | Tidak ada | Opsional |
| K-16 | Membuat `CLAUDE.md` (opsional) | Belum dibuat | Tidak ada | Opsional |



## 8. Audit kelengkapan dokumen (11 Des 2026)

Hasil pemeriksaan semua `.md` di `docs/` dan rujukan silangnya. Yang sudah lengkap: PPL, PRD v1.1, TASKS v1.2, db-schema, ADR-001, CONTRIBUTING, AGENTS, README, LARAVEL-UNTUK-NEXTJS, DESIGN-landing-page, PANDUAN-AGENT-DOKUMEN, dan catatan ini. Tidak ada placeholder `TODO` atau `TBD` tersisa.

### 8.1 Belum dibuat atau belum selesai

| ID | Temuan | Saran | Dampak |
| --- | --- | --- | --- |
| K-17 | Pola nama branch di bagian baru `AGENTS.md` (`<tipe>/<id-task>-<deskripsi-singkat>`) belum dicocokkan dengan CONTRIBUTING | Cocokkan dengan bagian penamaan branch di CONTRIBUTING | Rendah |
| K-18 | `.github/` belum sesuai analisis 11 Des: belum ada pemisahan staging dan produksi, deploy belum menunggu CI, dan workflow deploy belum punya `permissions: contents: read`. `deploy.yml` baru ada di `test.github/`, belum di `.github/` | Opsional selama K-01 dibiarkan menggantung (memakai localhost jaringan); perbaiki bila nanti pindah ke hosting/VPS | Opsional (tidak menahan SETUP-02) |
| K-19 | Folder `test.github` ada di dua tempat (`docs/test.github` dan `test.github` di root) | Tentukan satu sumber, hapus salinan lain | Rendah |
| K-20 | Tidak ada ADR selain ADR-001. ADR untuk aturan file bersama per modul (K-14) belum ada; acuan memakai nomor ADR-003, sedangkan `docs/adr-002-rentang-kunci-stok` di CONTRIBUTING hanya contoh nama branch | **Selesai (11 Des 2026):** `docs/adr/ADR-002-file-bersama-per-modul.md` sudah dibuat setelah K-14 disetujui | Selesai |
| K-21 | Keputusan yang sudah diambil hanya tercatat di `catatan.md` dan PRD, belum jadi ADR: rentang kunci stok setup–teardown (OI-03), bayar lunas saat checkout (G-01), format nomor dokumen (G-05) | Pertimbangkan ADR tambahan | Rendah, opsional |
| K-22 | PANDUAN-AGENT-DOKUMEN bagian 5.1 baris 3 menulis `db-schema.md` "v1.0 selesai", padahal dokumennya sempat v0.4 (draf) | **Selesai (11 Des 2026):** `db-schema.md` sudah resmi naik ke v1.0 (K-03) dan `PANDUAN-AGENT-DOKUMEN.md` sudah diselaraskan | Selesai |
| K-23 | `README.md` masih menyebut "DP/pelunasan" di tabel masalah, padahal alur pembayaran lunas saat checkout (G-01) | Periksa; bila bukan kutipan proposal, selaraskan | Rendah |
| K-24 | `CLAUDE.md` opsional belum dibuat (lihat K-16) | Buat bila diminta | Opsional |
| K-25 | Belum ada dokumen SOP operasional (pengembalian dana, QA-05), panduan UAT, dan runbook deploy/backup | Buat setelah K-01, K-02, dan K-09 diputuskan | Sebelum 29 Des |

### 8.2 Sengaja tidak dibuat

`DESIGN.md`, `podman.md`, `riset/integrasi-pembayaran.md`, dan `design/` (keputusan pengguna dan PANDUAN bagian 5.3). `CONTRIBUTING.md` masih menyebut `DESIGN.md` "bila sudah ada"; tidak perlu diubah, tetapi bisa dihapus agar tidak membingungkan.

### 8.3 Keputusan terbuka yang paling mendesak

K-05 (paket PDF/Excel untuk Laravel 13, sebelum 18 Des) dan K-10 (pembuatan akun Admin/Owner, sebelum SETUP-06). K-11 (reset password / PRD OI-09) **di-hold** per 11 Des 2026. K-03 (`db-schema.md` v1.0), K-04 (`ADR-001` & `ADR-002` Accepted), K-13 (PM: Joel), dan K-14 (`ADR-002`) sudah selesai pada 11 Des 2026; K-01 dan K-02 dibiarkan menggantung/opsional karena memakai localhost jaringan. Daftar lengkap di bagian 7.
