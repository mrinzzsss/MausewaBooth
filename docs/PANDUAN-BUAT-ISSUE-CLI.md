# Panduan Membuat Open Issue dan Task di GitHub lewat CLI — MAUSEWABOOTH

Panduan praktis membuat **label**, **milestone**, **Open Issue (`OI-xx`)**, **Task (`TASKS.md`)**, dan **Bug** di repositori `mrinzzsss/MausewaBooth` menggunakan GitHub CLI (`gh`). Dokumen ini melengkapi [PANDUAN-ISSUE-DAN-PR.md](PANDUAN-ISSUE-DAN-PR.md) (alur mengerjakan issue sampai PR) dan [CONTRIBUTING.md](CONTRIBUTING.md).

Terakhir diperbarui: 11 Desember 2026.

## 1. Prasyarat & Aturan Wajib

1. **GitHub CLI (`gh`) terpasang dan sudah login** ke repositori `mrinzzsss/MausewaBooth`:

```powershell
gh auth status
gh repo view --json nameWithOwner,defaultBranchRef
```

2. **Izin PM (Joel):** sesuai [AGENTS.md](AGENTS.md), pembuatan label baru, milestone, atau perubahan `.github/` dan pengaturan repo hanya dilakukan setelah disetujui PM.
3. **Default branch `dev`:** pastikan branch `dev` sudah dibuat dan dijadikan *default branch* di GitHub ([CONTRIBUTING.md](CONTRIBUTING.md) bagian 3 & 10), supaya kata kunci `Closes #<nomor>` pada PR ke `dev` menutup issue secara otomatis.
4. **Cek duplikasi terlebih dahulu** sebelum membuat issue:

```powershell
gh issue list --state all --limit 100
```

5. **Jangan taruh rahasia** (`.env`, token, kredensial, nomor rekening asli, atau data pribadi penyewa) di judul maupun isi issue.

---

## 2. Perbedaan Issue Status (GitHub) vs Label Proyek

GitHub menyediakan **Issue Status** (progres alur kerja di papan Project/Issue) yang **berbeda fungsi** dengan **Label** (kategori dan prioritas). Jangan membuat label status kerja agar tidak dobel.

### 2.1 Issue Status (alur progres di GitHub)

| Issue Status | Kondisi | Pemakaian di MAUSEWABOOTH |
| --- | --- | --- |
| `Backlog` | Open | Open Issue yang **On Hold** (`OI-09`) atau **ditangguhkan/opsional** (`OI-02`, `OI-03`), serta task P2/belum siap dikerjakan. |
| `Todo` | Open | Open Issue aktif (`OI-04`–`OI-08`, `OI-10`, `OI-11`) dan task yang dependensinya sudah terpenuhi. |
| `In progress` | Open | Sedang dibahas aktif atau sedang dikerjakan pada branch task. |
| `In review` | Open | PR ke `dev` sudah dibuka dan menunggu review. |
| `Done` | Closed (`completed`) | Keputusan final disepakati atau PR task sudah di-merge ke `dev` (`Closes #<nomor>`). |
| `Not planned` | Closed (`not planned`) | Tidak jadi dikerjakan / tetap di luar lingkup (misal `OI-02`/`OI-03` bila diputuskan permanen LAN). |
| `Duplicate` | Closed | Issue duplikat dari issue lain yang sudah ada. |

### 2.2 Label Proyek (dimensi kategori, workstream, dan prioritas)

| Kategori | Label | Warna Hex | Fungsi |
| --- | --- | --- | --- |
| Workstream | `W0` | `#1D76DB` | Setup awal bersama (`SETUP-01`–`10`, `FR-01`–`03`, `NFR-06`, `NFR-09`) |
| Workstream | `W1` | `#0E8A16` | Portal penyewa, katalog, pemesanan, dashboard & laporan |
| Workstream | `W2` | `#5319E7` | Kalender stok, validasi pesanan, penomoran, invoice, surat jalan, logistik |
| Prioritas | `P0` | `#B60205` | Must Have (target 22 Des 2026) atau Open Issue mendesak |
| Prioritas | `P1` | `#D93F0B` | Should Have (target 25 Des 2026) |
| Prioritas | `P2` | `#FBCA04` | Nice to Have (dikerjakan bila waktu tersisa) |
| Tipe / Area | `open-issue` | `#C5DEF5` | Keputusan/pertanyaan terbuka dari [PRD.md](PRD.md) bagian 9 (`OI-xx`) |
| Tipe / Area | `qa` | `#006B75` | Task QA & NFR lintas workstream (`T-04` di [catatan.md](catatan.md)) |
| Hambatan | `blocked` | `#E11D48` | Tertahan task lain atau Open Issue (wajib sesuai [CONTRIBUTING.md](CONTRIBUTING.md) bagian 2) |
| Bawaan GitHub | `bug` | *(sudah ada)* | Laporan bug |
| Bawaan GitHub | `documentation` | *(sudah ada)* | Perubahan dokumentasi |

> **Catatan:** Status `on-hold` dan `deferred` untuk `OI-09`, `OI-02`, dan `OI-03` cukup diwakili oleh Issue Status **`Backlog`** di GitHub agar jumlah label tetap ringkas. Bila tim ingin penanda ekstra di daftar issue, tambahkan label `on-hold` secara opsional dengan izin PM.

---

## 3. Urutan Pembuatan yang Direkomendasikan

1. **Buat label proyek** (Langkah 1).
2. **Buat 4 milestone** sesuai target waktu [TASKS.md](TASKS.md) (Langkah 2).
3. **Buat Open Issues (`OI-xx`) lebih dulu** (Langkah 3) supaya mendapat nomor `#1`–`#10`.
4. **Buat 44 Task dari [TASKS.md](TASKS.md)** (Langkah 4) sehingga bagian `Depends on` di setiap task dapat langsung menautkan `#nomor` Open Issue dan task prasyaratnya.
5. **Sinkronkan nomor issue & log** di [catatan.md](catatan.md) (Langkah 7).

---

## 4. Langkah 1 — Buat Label Proyek lewat CLI

Flag `--force` membuat perintah aman dijalankan ulang (memperbarui warna/deskripsi jika label sudah ada):

```powershell
gh label create "W0"         --color "1D76DB" --description "Workstream 0: Setup proyek, auth, skema, dan dokumen" --force
gh label create "W1"         --color "0E8A16" --description "Workstream 1: Portal penyewa, pemesanan, dan laporan" --force
gh label create "W2"         --color "5319E7" --description "Workstream 2: Kalender stok, validasi, dan dokumen PDF" --force
gh label create "P0"         --color "B60205" --description "Prioritas wajib (Must Have / mendesak)" --force
gh label create "P1"         --color "D93F0B" --description "Prioritas menengah (Should Have)" --force
gh label create "P2"         --color "FBCA04" --description "Prioritas tambahan (Nice to Have)" --force
gh label create "open-issue" --color "C5DEF5" --description "Keputusan terbuka (OI-xx di docs/PRD.md)" --force
gh label create "qa"         --color "006B75" --description "Pengujian, NFR lintas workstream, dan QA" --force
gh label create "blocked"    --color "E11D48" --description "Tertahan task lain atau Open Issue yang belum diputuskan" --force
```

Verifikasi hasil:

```powershell
gh label list --limit 50
```

---

## 5. Langkah 2 — Buat 4 Milestone lewat CLI

Target tanggal mengikuti [TASKS.md](TASKS.md) dan log [catatan.md](catatan.md):

```powershell
gh api repos/mrinzzsss/MausewaBooth/milestones -f title="W0 Setup"       -f due_on="2026-12-05T23:59:59Z" -f description="Setup repo, starter kit, skema, seeder, auth, dan peran"
gh api repos/mrinzzsss/MausewaBooth/milestones -f title="P0 Must Have"   -f due_on="2026-12-22T23:59:59Z" -f description="Semua fitur P0 selesai dan ter-merge ke dev"
gh api repos/mrinzzsss/MausewaBooth/milestones -f title="P1 Should Have" -f due_on="2026-12-25T23:59:59Z" -f description="Dashboard, laporan keuangan, pembatalan, dan tandai selesai"
gh api repos/mrinzzsss/MausewaBooth/milestones -f title="QA & UAT"       -f due_on="2026-12-28T23:59:59Z" -f description="Pengujian black-box, concurrency, UAT, dan laporan akhir"
```

Verifikasi hasil:

```powershell
gh api repos/mrinzzsss/MausewaBooth/milestones --jq ".[] | {number, title, due_on}"
```

---

## 6. Langkah 3 — Buat Open Issues (`OI-xx`) lewat CLI

### 6.1 Daftar Open Issues yang Dibuat (dari [PRD.md](PRD.md) v1.2)

Item yang sudah `Resolved` (`OI-01`, `OI-12`) dan keputusan yang sudah selesai (`DB-OI-01`–`DB-OI-03`, `G-01`–`G-05`, `K-03`, `K-04`, `K-13`, `K-14`, `K-17`, `K-19`, `K-20`, `K-22`, `K-23`) **tidak** dibuat menjadi issue.

| Urutan | Judul Issue | Label | Status Papan | Menahan | Tenggat |
| --- | --- | --- | --- | --- | --- |
| 1 | `[OI-10] Paket PDF dan Excel final untuk Laravel 13` | `open-issue`, `P0` | `Todo` | `FR-17`, `FR-18`, `FR-22` | Sebelum 18 Des |
| 2 | `[OI-08] Cara pembuatan akun Admin/Owner` | `open-issue`, `P0` | `Todo` | `FR-03` | Sebelum `SETUP-06` |
| 3 | `[OI-07] Kebijakan pembatalan/perubahan pesanan approved` | `open-issue`, `P0` | `Todo` | Edge case & UAT | Sebelum 22 Des |
| 4 | `[OI-11] Penandaan completed dan pelaporan teardown logistik` | `open-issue`, `P1` | `Todo` | `FR-16` | Sebelum 25 Des |
| 5 | `[OI-05] Konfirmasi business rule BR-04 s.d. BR-08 dengan Owner` | `open-issue`, `P1` | `Todo` | Semua FR terkait | Sebelum UAT |
| 6 | `[OI-06] Kebijakan pengembalian dana (refund) bila ditolak/kedaluwarsa` | `open-issue`, `P1` | `Todo` | SOP di `QA-05` | Sebelum 29 Des |
| 7 | `[OI-04] Penugasan logistik di surat jalan (DB-OI-04)` | `open-issue`, `P2` | `Todo` | `FR-20` | Bila `FR-20` dikerjakan |
| 8 | `[OI-09] Reset password yang lupa (On Hold)` | `open-issue`, `P0` | `Backlog` | `SETUP-03`, `FR-02` | Di-hold (sebelum `FR-02`) |
| 9 *(opsional)* | `[OI-02] Lokasi hosting staging dan produksi (Ditangguhkan / LAN)` | `open-issue`, `P2` | `Backlog` | Opsional (`SETUP-07`, `NFR-03`) | Bila pindah ke VPS/hosting |
| 10 *(opsional)* | `[OI-03] Kebijakan backup database dan bukti transfer (Ditangguhkan / LAN)` | `open-issue`, `P2` | `Backlog` | Opsional (`SETUP-07`, `NFR-04`) | Bersamaan `OI-02` |

### 6.2 Template Body Open Issue (`--body-file`)

Di PowerShell, gunakan file sementara (`--body-file`) agar teks multi-baris, backtick, dan tanda kutip tidak rusak oleh escaping shell. Contoh membuat **`OI-10`**:

```powershell
@"
### Pertanyaan / Keputusan yang Dibutuhkan
Menentukan paket PDF dan ekspor Excel final yang kompatibel dengan Laravel 13 (stack `SETUP-02`).

### Pilihan / Asumsi Saat Ini
- PDF: `barryvdh/laravel-dompdf`
- Excel: `maatwebsite/excel` (alternatif `phpoffice/phpspreadsheet` bila `maatwebsite/excel` belum mendukung Laravel 13)

### Dampak & Task yang Tertahan
- `FR-17` (Invoice digital), `FR-18` (Surat jalan), `FR-22` (Laporan keuangan & ekspor)
- Tenggat keputusan: sebelum **18 Desember 2026**

### Referensi
- `docs/PRD.md` bagian 9 (`OI-10`)
- `docs/catatan.md` bagian 7 (`K-05`)
- `docs/adr/ADR-001-arsitektur.md` bagian "Belum diputuskan"

### Kriteria Selesai
- [ ] Kompatibilitas paket diuji pada Laravel 13
- [ ] Pilihan final disepakati tim / PM
- [ ] Status `OI-10` di `docs/PRD.md`, `docs/catatan.md`, dan `docs/adr/ADR-001-arsitektur.md` diperbarui
"@ | Set-Content -Path "$env:TEMP\oi-10.md" -Encoding UTF8

gh issue create `
  --title "[OI-10] Paket PDF dan Excel final untuk Laravel 13" `
  --label "open-issue,P0" `
  --milestone "P0 Must Have" `
  --body-file "$env:TEMP\oi-10.md"

Remove-Item "$env:TEMP\oi-10.md"
```

> **Tips:** Ulangi pola yang sama untuk `OI-08`, `OI-07`, `OI-11`, `OI-05`, `OI-06`, `OI-04`, `OI-09` (dan `OI-02`/`OI-03` bila ikut dibuat). Setelah selesai, cek daftar nomornya dengan:
>
> ```powershell
> gh issue list --label open-issue --state all
> ```
>
> Lalu atur Issue Status di papan Project GitHub: 7 issue aktif ke **`Todo`**, sedangkan `OI-09` (serta `OI-02`/`OI-03` bila dibuat) ke **`Backlog`**.

---

## 7. Langkah 4 — Buat Task (`TASKS.md`) lewat CLI

### 7.1 Membuat Satu Task lewat `gh issue create`

Struktur body mengikuti [.github/ISSUE_TEMPLATE/task.yml](../.github/ISSUE_TEMPLATE/task.yml), dengan penautan langsung ke `#nomor` Open Issue atau task prasyarat:

```powershell
@"
### Requirement terkait
FR-14, NFR-07, BR-02 (`docs/PRD.md`)

### Acceptance
Dalam satu transaksi database: ketersediaan dihitung ulang, stok terkunci per tanggal `setup_date` sampai `teardown_date`, status pesanan menjadi `approved`, pembayaran `valid`, serta invoice dan surat jalan dibuat; bila stok tidak lagi cukup atau pesanan sudah lewat `expires_at`, persetujuan ditolak tanpa perubahan tersimpan.

### Depends on
- FR-13, FR-06, FR-19 (ganti dengan `#nomor` issue terkait setelah dibuat)

### Rencana
- [ ] Tulis checklist rencana teknis saat mulai dikerjakan
"@ | Set-Content -Path "$env:TEMP\task-fr14.md" -Encoding UTF8

gh issue create `
  --title "FR-14 Setujui pesanan dan kunci stok" `
  --label "W2,P0" `
  --milestone "P0 Must Have" `
  --body-file "$env:TEMP\task-fr14.md"

Remove-Item "$env:TEMP\task-fr14.md"
```

### 7.2 Pembuatan Massal 44 Task dari [TASKS.md](TASKS.md)

Script [scripts/create-issues.mjs](../scripts/create-issues.mjs) sudah tersedia di root repo, bersifat **idempoten** (melewati label/milestone/issue yang sudah ada), dan otomatis menautkan `#nomor` issue pada kolom `Depends on`:

```powershell
node scripts/create-issues.mjs --dry-run           # cek hasil parsing (44 task + 10 Open Issues) tanpa mengubah GitHub
node scripts/create-issues.mjs --open-issues-only  # buat label, milestone, dan Open Issues saja
node scripts/create-issues.mjs --tasks-only        # buat label, milestone, dan 44 task saja
node scripts/create-issues.mjs --sync-links        # perbarui tautan silang #nomor dua arah pada issue yang sudah ada
node scripts/create-issues.mjs                     # buat semuanya (label, milestone, Open Issues, 44 task, + pass ke-2 link)
```

Setelah dibuat, task yang sudah selesai di repo (**`SETUP-09`** `db-schema.md` v1.0 dan **`SETUP-02`** inisialisasi Laravel 13 React starter kit) ditutup sebagai `Done`:

```powershell
gh issue close <nomor> --reason completed --comment "Sudah selesai per 11 Des 2026 (lihat docs/catatan.md)."
```

---

## 8. Langkah 5 — Buat Issue Bug lewat CLI

Struktur mengikuti [.github/ISSUE_TEMPLATE/bug.yml](../.github/ISSUE_TEMPLATE/bug.yml). Bug yang menyebabkan *double booking*, kebocoran data penyewa, atau menghambat alur utama wajib ditambah label `P0` ([CONTRIBUTING.md](CONTRIBUTING.md) bagian 7):

```powershell
@"
### Apa yang terjadi
Ringkasan singkat error atau perilaku yang tidak sesuai PRD.

### Langkah reproduksi
1. Login sebagai Penyewa (`tenant`) atau Admin/Owner
2. ...

### Yang seharusnya terjadi
Rujuk ID requirement di `docs/PRD.md` (misal `FR-14` atau `BR-02`).

### Lingkungan & Perangkat
- Lingkungan: Lokal
- Perangkat/browser: Chrome Android lebar 360 px
"@ | Set-Content -Path "$env:TEMP\bug.md" -Encoding UTF8

gh issue create `
  --title "Bug: <ringkasan singkat>" `
  --label "bug,P0" `
  --body-file "$env:TEMP\bug.md"

Remove-Item "$env:TEMP\bug.md"
```

---

## 9. Langkah 6 — Mengelola & Menutup Issue lewat CLI

```powershell
# Lihat issue terbuka berdasarkan label
gh issue list --label "open-issue"
gh issue list --label "W2,P0"

# Baca detail satu issue
gh issue view 1

# Ambil task (assign ke diri sendiri)
gh issue edit 12 --add-assignee "@me"

# Tandai tertahan oleh Open Issue atau task lain
gh issue edit 12 --add-label "blocked"
gh issue comment 12 --body "Tertahan keputusan #1 (OI-10 paket PDF/Excel Laravel 13)."

# Lepas label blocked setelah keputusan diambil
gh issue edit 12 --remove-label "blocked"

# Tutup issue sebagai Done (completed)
gh issue close 1 --reason completed --comment "Diputuskan: pakai dompdf + phpspreadsheet. PRD & catatan.md sudah diperbarui."

# Tutup issue sebagai Not planned (bila dibatalkan / tidak dikerjakan)
gh issue close 9 --reason "not planned" --comment "Tetap memakai localhost jaringan (LAN) untuk MVP."
```

Untuk task implementasi yang ditutup lewat PR, **jangan tutup manual**: cukup tulis `Closes #<nomor>` di deskripsi PR ke branch `dev` (saat `dev` sudah menjadi default branch).

---

## 10. Langkah 7 — Sinkronisasi Wajib ke Dokumen

Setiap kali batch pembuatan issue selesai atau suatu Open Issue diputuskan di GitHub:

1. **Catat di [catatan.md](catatan.md):**
   - Tambah baris baru di **Bagian 6 (Log pembaruan dokumen)** berisi nomor `#issue` yang dibuat atau diputuskan.
   - Perbarui status `K-xx` di **Bagian 7** (dan **Bagian 8** bila terkait audit).
2. **Perbarui [PRD.md](PRD.md) bagian 9** (setelah disetujui PM): ubah status `OI-xx` menjadi `Resolved (<tanggal>)` lengkap dengan ringkasan keputusannya dan naikkan versi PRD di bagian 12.
3. **Perbarui checklist [CONTRIBUTING.md](CONTRIBUTING.md) bagian 10** bila setup GitHub (branch `dev`, label, milestone, issue, Project) sudah dijalankan.
