# Panduan Agent: Meneruskan Pekerjaan Dokumentasi MAUSEWABOOTH

Dokumen serah-terima untuk AI agent (atau anggota tim) yang melanjutkan penyusunan dokumen di folder `docs/`. Baca seluruhnya sebelum membuat atau mengubah file `.md`. Dokumen ini hanya mengatur **pekerjaan dokumentasi**. Aturan untuk menulis kode ada di [AGENTS.md](AGENTS.md), dan alur Git ada di [CONTRIBUTING.md](CONTRIBUTING.md).

Terakhir diperbarui: 11 Desember 2026.

## 1. Sumber dan hierarki kebenaran

| Peran                                                   | Sumber                                             | Cara memakainya                                                                                                                                                                 |
| ------------------------------------------------------- | -------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Isi proyek** (apa yang dibangun, untuk siapa, kenapa) | [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) | Sumber utama. Semua fakta bisnis, ruang lingkup, kebutuhan (F01–F06, NFT01–04, NFQ01–04), risiko, dan tim berasal dari sini. Jangan mengubah file ini kecuali pengguna meminta. |
| **Bentuk dokumen** (struktur, urutan bagian, gaya)      | Folder `docrefrenceori/` (proyek Colab POS)        | Hanya dipakai sebagai cetakan struktur dan gaya. **Jangan menyalin isi domainnya** (lihat bagian 2).                                                                            |
| Snapshot lama acuan                                     | Folder `docs reference/`                           | Versi awal (16 Okt) dari acuan yang sama. Jangan dipakai sebagai acuan baru; hanya perlu bila membandingkan.                                                                    |
| Gambar diagram                                          | `umlppl/`, `UML/`, `mockup/`, `wireframe/`         | Bahan tambahan untuk PRD dan `db-schema.md`. Bila berbeda dengan PRD, catat di `catatan.md`.                                                                                    |

Urutan prioritas bila dua dokumen bertentangan: **PPL (proposal) → PRD → db-schema dan catatan → TASKS → ADR → dokumen lain**. Kecuali untuk jadwal: pengguna sudah memutuskan **timeline mengikuti PRD (1–30 Desember 2026)**, bukan 4 bulan di proposal. Jangan menimpa PPL; catat perbedaannya (OI-12 di PRD).

## 2. Aturan memakai `docrefrenceori` sebagai acuan

`docrefrenceori` adalah proyek lain (POS multi-toko untuk coffee shop). Ambil **cara menulisnya**, bukan **isinya**.

| Konsep di acuan                                                  | Padanan di MAUSEWABOOTH                                                                           |
| ---------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Toko, tenant, `store_id`, `BelongsToStore`, isolasi antar toko   | Tidak ada. Sistem melayani satu usaha. Padanannya: isolasi data **penyewa** lewat Policy (NFR-11) |
| Admin Colab, Owner, Kasir                                        | `admin` (Admin dan Owner satu peran) dan `tenant` (penyewa). Tim logistik bukan peran             |
| Pesanan kasir, antrian, open bill, modifier, shift, nota thermal | Tidak ada. Pesanan sewa dengan tanggal (`start_date`, `end_date`, `setup_date`, `teardown_date`)  |
| QRIS dan payment gateway                                         | Transfer bank manual dengan bukti foto; tanpa gateway                                             |
| Stok produk, pengadaan, supplier, laporan penjualan              | Stok unit per tanggal lewat `stock_locks`; laporan keuangan dari pembayaran berstatus `valid`     |
| W0–W4 (lima workstream)                                          | W0 setup, W1 dan W2 (dua workstream)                                                              |
| Jadwal Oktober 2026                                              | 1–30 Desember 2026                                                                                |
| Stack Laravel + Inertia + React + MySQL + Pest                   | Sama                                                                                              |

Yang boleh diadopsi apa adanya: urutan bagian, format tabel, gaya acceptance (Given/When/Then), penomoran ID (FR, NFR, BR, OI, SETUP, QA), format ADR, aturan umum (uang integer, WIB, controller tipis, service, Policy, test).

## 3. Status dokumen saat ini

| File                                       | Status                  | Catatan                                                                                                                                                                          |
| ------------------------------------------ | ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `PPL - Agen Mossad.md`                     | Selesai (sumber)        | Tidak diubah                                                                                                                                                                     |
| `README.md`                                | Diperbarui 11 Des       | Tabel Dokumentasi, jadwal Desember, Kontribusi, status & stack `SETUP-02`, serta K-23 sudah selaras                                                                              |
| `PRD.md`                                   | v1.2 (11 Des)           | Riwayat Versi (bagian 12); OI-12 Resolved; OI-01/02/03/09/10 & NFR-03/04 disinkronkan dengan keputusan 11 Des                                                                    |
| `db-schema.md`                             | v1.0 (disetujui 11 Des) | Disetujui tim sebagai baseline migrasi (SETUP-09, K-03 selesai di `catatan.md`)                                                                                                  |
| `catatan.md`                               | Diperbarui 11 Des       | Bagian 5 (status T-01 sampai T-10), 6 (log pembaruan), 7 (keputusan K-01 sampai K-16), dan 8 (audit kelengkapan). **Perbarui log dan status setiap selesai mengerjakan sesuatu** |
| `TASKS.md`                                 | v1.2 (9 Des)            | 44 task; checkbox masih kosong; SETUP-01 sudah dipecah (a)/(b)                                                                                                                   |
| `CONTRIBUTING.md`                          | Diperbarui 11 Des       | PM ditetapkan: Joel (T-06 selesai); merujuk `ADR-002` (T-07 selesai)                                                                                                             |
| `AGENTS.md`                                | Diperbarui 11 Des       | Merujuk `ADR-001` dan `ADR-002` (T-07 selesai)                                                                                                                                   |
| `adr/ADR-001-arsitektur.md`                | Accepted (11 Des)       | Arsitektur & tech stack disetujui (K-04 selesai)                                                                                                                                 |
| `adr/ADR-002-file-bersama-per-modul.md`    | Accepted (11 Des)       | Isolasi file bersama per modul disetujui (K-14, K-04 selesai)                                                                                                                    |
| `DESIGN-landing-page.md`                   | Ada                     | Desain landing page                                                                                                                                                              |
| `PANDUAN-ISSUE-DAN-PR.md`                  | Ada (11 Des)            | Peta folder `docs/` dan alur issue sampai PR                                                                                                                                     |
| `PANDUAN-BUAT-ISSUE-CLI.md`                | Baru (11 Des)           | Cara membuat label, milestone, Open Issue (`OI-xx`), task, dan bug lewat `gh` CLI                                                                                                |
| `scripts/create-issues.mjs` (di root repo) | Selesai (11 Des)        | Membuat 9 label, 4 milestone, 10 Open Issues (`#1`–`#10`), dan 44 task (`#11`–`#54`) dari `docs/TASKS.md` (idempoten, mendukung `--dry-run`)                                    |
| `LARAVEL-UNTUK-NEXTJS.md`                  | Selesai (9 Des)         | Contoh kode adalah pola; cocokkan dengan kode nyata setelah SETUP-10                                                                                                             |
| `DESIGN.md`                                | **Tidak dibuat**        | Keputusan pengguna. Jangan dibuat                                                                                                                                                |

## 4. Alur membuat atau memperbarui satu dokumen

Ikuti urutan ini untuk setiap file.

1. **Baca sumber isi.** Cari fakta di PPL lebih dulu, lalu PRD dan `db-schema.md`. Catat ID yang relevan (F, FR, NFR, BR, OI).
2. **Baca acuan bentuk.** Buka file padanannya di `docrefrenceori/` dan salin kerangka bagian dan urutannya saja. Terjemahkan konsep memakai tabel di bagian 2.
3. **Tulis di `docs/`.** Bahasa Indonesia. Nama kode (class, tabel, kolom) bahasa Inggris. Tautan antar dokumen memakai path relatif.
4. **Setiap fakta harus punya sumber.** Bila PPL dan PRD diam tentang sesuatu, jangan mengarang. Tulis sebagai asumsi: tandai `*Assumption: ...*` di dokumen, lalu catat di `catatan.md` atau sebagai Open Issue di PRD.
5. **Sinkronkan ID dan versi.** Setiap kali PRD berubah, cek `TASKS.md`, `db-schema.md`, dan `AGENTS.md`. Setiap perubahan skema menambah satu baris di Riwayat Perubahan `db-schema.md`. Versi dan tanggal di header dinaikkan.
6. **Validasi tautan dan ID.** Semua `FR-xx`, `NFR-xx`, `OI-xx` yang disebut harus ada di PRD. Semua tautan relatif harus menunjuk file yang ada.
7. **Jika mengubah `TASKS.md`,** jalankan `node scripts/create-issues.mjs --dry-run` dan pastikan jumlah task yang terbaca masuk akal (saat ini 44) tanpa pesan `Skip` yang tidak diharapkan. Format baris task tidak boleh diubah (lihat komentar di script).
8. **Laporkan** ke pengguna: file yang dibuat atau diubah, sumber yang dipakai, asumsi baru, dan hal yang perlu dikonfirmasi. Jangan mengulang isi dokumen di laporan.

### Resep per jenis dokumen

| Dokumen           | Isi bersumber dari                                    | Acuan bentuk                               | Catatan khusus                                                                 |
| ----------------- | ----------------------------------------------------- | ------------------------------------------ | ------------------------------------------------------------------------------ |
| `README.md`       | PPL, PRD, ADR-001                                     | `docrefrenceori/README.md`                 | Ringkas; tabel Dokumentasi harus memuat semua dokumen di folder ini            |
| `PRD.md`          | PPL (F01–F06, NFT, NFQ), `db-schema.md`, `catatan.md` | `docrefrenceori/PRD.md`                    | Bagian 1–12 (12 = Riwayat Versi); setiap FR punya Given/When/Then dan Priority |
| `db-schema.md`    | PRD bagian 7, ERD di `UML/`, `catatan.md`             | `docrefrenceori/db-schema.md`              | Uang BIGINT, status VARCHAR ke enum, Riwayat Perubahan wajib                   |
| `TASKS.md`        | PRD, timeline PRD bagian 11                           | `docrefrenceori/TASKS.md`                  | Tanpa nama penanggung jawab. Jangan ubah format baris task                     |
| `CONTRIBUTING.md` | Keputusan tim                                         | `docrefrenceori/CONTRIBUTING.md`           | Hanya alur kerja, bukan aturan kode                                            |
| `AGENTS.md`       | PRD, ADR-001, TASKS                                   | `docrefrenceori/AGENTS.md`                 | Hanya aturan untuk menulis kode                                                |
| ADR               | Keputusan yang sudah ada di `catatan.md`/PRD          | `docrefrenceori/adr/ADR-001-arsitektur.md` | Lihat bagian 6                                                                 |

## 5. Pekerjaan yang belum dibuat atau belum selesai

Urut prioritas. Jangan membuat file yang tidak ada di daftar ini.

### 5.1 Pembaruan dokumen yang sudah ada

| #   | Dokumen                            | Yang perlu dilakukan                                                                                                                                                                                                                                          | Bahan                                                      |
| --- | ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| 1   | `README.md`                        | **Selesai (11 Des).** Tabel Dokumentasi, Kontribusi, "Tim dan jadwal", urutan pengerjaan, status & stack `SETUP-02`, serta K-23 sudah selaras                                                                                                                 | PRD bagian 11, TASKS.md, catatan.md                        |
| 2   | `PRD.md`                           | **Selesai (11 Des), v1.2.** Riwayat Versi (bagian 12), OI-12 Resolved, serta sinkronisasi status `OI-01`, `OI-02`, `OI-03`, `OI-09`, `OI-10` dan NFR-03/NFR-04 dengan keputusan 11 Des                                                                        | `catatan.md`, `ADR-001`, `ADR-002`, keputusan pengguna     |
| 3   | `db-schema.md`                     | **Selesai (11 Des), v1.0.** Header, status OI/G, dan Riwayat Perubahan diperbarui serta disetujui tim (K-03); struktur tabel tidak berubah                                                                                                                    | `catatan.md`, PRD bagian 7                                 |
| 4   | `TASKS.md`                         | **Selesai (9 Des), v1.2:** SETUP-08 dan paragraf pembuka diperbarui, usulan T-05 (acceptance SETUP-01 dipecah) sudah diterapkan                                                                                                                               | `catatan.md` T-05                                          |
| 5   | `adr/ADR-001-arsitektur.md`        | **Selesai (11 Des), Accepted.** Konteks 4 bulan, rujukan acuan, dan tautan PRD diselaraskan (9 Des); status diubah menjadi Accepted (11 Des, K-04) dan bagian "Belum diputuskan" disinkronkan dengan status LAN (`OI-02`, `OI-03`) serta Laravel 13 (`OI-10`) | PRD bagian 9 dan 11, `catatan.md` (K-01, K-02, K-04, K-05) |
| 6   | `db-schema.md` dan ADR-001         | **Selesai (9 Des).** Rujukan ke `docs reference/` di semua dokumen sudah dibersihkan                                                                                                                                                                          | —                                                          |
| 7   | `.github/pull_request_template.md` | **Selesai (9 Des).** Isi contoh proyek lain dihapus; checklist disesuaikan (akses data penyewa, concurrency test). `deploy.yml` dan `tests.yml` masih menunggu SETUP-02 dan OI-02                                                                             | `catatan.md` T-08                                          |

### 5.2 Dokumen baru yang masih boleh dibuat

| #   | Dokumen                   | Status              | Kondisi                                                                                                                                                                                                            |
| --- | ------------------------- | ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 1   | `CLAUDE.md` (root repo)   | Opsional            | Tipis: `@docs/AGENTS.md` ditambah tips khusus Claude Code (plan mode untuk `StockLockService`, migrasi, dan auth; `gh issue view`; `composer test`). Acuan: `docrefrenceori/CLAUDE.md`. Buat bila pengguna meminta |
| 2   | `LARAVEL-UNTUK-NEXTJS.md` | **Selesai (9 Des)** | Dibuat atas permintaan pengguna. Contoh memakai `Item`, `Order`, dan pola penguncian stok                                                                                                                          |

### 5.3 Sengaja tidak dibuat

- **`DESIGN.md`**: keputusan pengguna. Jangan dibuat. Sistem desain sementara mengacu ke `DESIGN-landing-page.md`.
- **ADR tambahan** selain ADR-001 dan ADR-002 (lihat bagian 6).
- **`podman.md`, `riset/integrasi-pembayaran.md`, `design/`**: tidak relevan (tidak ada container, tidak ada payment gateway, desain tidak dibuat).

## 6. Kebijakan ADR

Proyek ini memakai dua ADR: **ADR-001** (arsitektur & tech stack) dan **ADR-002** (isolasi file bersama per modul, disetujui dan dibuat pada 11 Desember 2026). ADR baru tidak dibuat kecuali ada keputusan lintas modul baru yang disetujui PM.

Keputusan lain (rentang kunci stok, pembayaran lunas, nomor dokumen) sudah tercatat di `catatan.md` dan ADR-001 dan **tidak** dijadikan ADR baru.

## 7. Aturan konsistensi lintas dokumen

- **Bahasa:** dokumen Indonesia; nama kode Inggris.
- **Format:** tabel Markdown rata kiri (`| --- |`), kode dalam backtick, tanggal ditulis `3 Desember 2026` di prosa dan `3 Des 2026` di tabel.
- **ID tetap:** ID FR, NFR, BR, OI (PRD), DB-OI (perancangan database di `catatan.md`/`db-schema.md`), dan task tidak dipakai ulang atau diganti nomor. `OI-01`–`OI-12` selalu merujuk ke [PRD.md](PRD.md) bagian 9, sedangkan `DB-OI-01`–`DB-OI-04` merujuk ke [catatan.md](catatan.md) bagian 1–3. Bila PRD menambah ID, tambahkan juga di `TASKS.md` dan jalankan dry-run script.
- **Status dan keputusan:** keputusan yang dipilih pengguna dicatat di tempat yang sesuai (PRD OI, `catatan.md`, atau ADR-001). Jangan menandai sesuatu "Resolved" tanpa keputusan pengguna.
- **Pembagian kerja:** `TASKS.md` tidak memuat nama orang. Nama ada di GitHub Issues/Projects. (PRD bagian 11 dan README memuat nama dari proposal; jangan disalin ke `TASKS.md`.)
- **Label dan milestone:** label task dan milestone di `TASKS.md` dan `scripts/create-issues.mjs` sudah disepakati; jangan diubah. Khusus NFR-07 dan NFR-11, label sengaja tanpa W1 atau W2 (T-04).
- **Perbedaan antar dokumen:** jangan diam-diam disamakan. Catat di `catatan.md`.

## 8. Keputusan pengguna sejauh ini

| Hal                                                                      | Keputusan                                                                 |
| ------------------------------------------------------------------------ | ------------------------------------------------------------------------- |
| Jadwal                                                                   | Mengikuti PRD, 1–30 Desember 2026                                         |
| Pembagian kerja                                                          | Dua workstream (W1, W2) di samping W0; nama tidak ditulis di `TASKS.md`   |
| Issue                                                                    | GitHub Issues dibuat lewat `scripts/create-issues.mjs`                    |
| Label, penjadwalan SETUP-10, FR-19, NFR-03 dan NFR-04, NFR-07 dan NFR-11 | Dibiarkan; dicatat di `catatan.md` bagian 5 untuk dicek ulang             |
| `DESIGN.md`                                                              | Tidak dibuat                                                              |
| ADR                                                                      | ADR-001 dan ADR-002 (aturan file bersama per modul disetujui 11 Des 2026) |
| Acuan bentuk                                                             | `docrefrenceori/`; isi proyek dari PPL                                    |

## 9. Yang tidak boleh dilakukan

- Menyalin isi domain Colab POS (toko, kasir, QRIS, antrian, modifier, shift) ke dokumen proyek ini.
- Mengarang requirement, angka, atau keputusan yang tidak ada di PPL atau PRD.
- Mengubah `PPL - Agen Mossad.md`.
- Membuat `DESIGN.md` atau ADR tambahan tanpa persetujuan pengguna.
- Mencentang checkbox di `TASKS.md` atau menandai Open Issue selesai tanpa sepengetahuan pengguna.
- Mengubah format baris task di `TASKS.md` sehingga script tidak bisa membacanya.
- Menghapus atau menimpa file di `docrefrenceori/` dan `docs reference/` (hanya bacaan).

## 10. Checklist sebelum menyerahkan pekerjaan

- [ ] Setiap fakta punya sumber di PPL atau PRD, atau ditandai asumsi dan dicatat di `catatan.md`.
- [ ] ID FR/NFR/BR/OI yang dirujuk ada di PRD.
- [ ] Tautan relatif menunjuk file yang ada.
- [ ] Versi dan tanggal header dinaikkan; Riwayat Versi atau Riwayat Perubahan diisi.
- [ ] `node scripts/create-issues.mjs --dry-run` masih membaca semua task (bila `TASKS.md` berubah).
- [ ] Tidak ada isi domain Colab POS yang terbawa.
- [ ] Laporan ke pengguna berisi: file diubah, sumber, asumsi baru, dan pertanyaan yang perlu dijawab.
