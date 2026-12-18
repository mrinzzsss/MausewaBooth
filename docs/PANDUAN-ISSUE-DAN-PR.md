# Panduan Mengerjakan Issue dan PR — MAUSEWABOOTH

Panduan praktis untuk anggota tim baru dan AI agent: dari memilih task sampai PR ter-merge. Ini ringkasan langkah; aturan lengkapnya ada di [CONTRIBUTING.md](CONTRIBUTING.md) (alur Git) dan [AGENTS.md](AGENTS.md) (aturan menulis kode).

## 1. Peta folder `docs/`

| Dokumen | Isi | Kapan dibaca |
| --- | --- | --- |
| [README.md](README.md) | Pintu masuk: gambaran proyek, tech stack, jadwal, tabel semua dokumen | Pertama kali bergabung |
| [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) | Proposal awal: latar belakang, ruang lingkup, kebutuhan awal | Bila ragu soal tujuan atau batas proyek |
| [PRD.md](PRD.md) | Requirement ber-ID (FR, NFR, BR), acceptance criteria, edge case, Open Issue | **Sebelum mengerjakan task apa pun** |
| [TASKS.md](TASKS.md) | Daftar task per ID, workstream (W0, W1, W2), dependensi, kontrak antar workstream | Untuk memilih task dan tahu urutannya |
| [db-schema.md](db-schema.md) | Tabel, kolom, index, relasi, riwayat perubahan skema | Sebelum membuat migrasi atau model |
| [adr/](adr/) | Keputusan arsitektur dan alasannya (ADR-001, ADR-002) | Sebelum mengubah hal lintas modul |
| [catatan.md](catatan.md) | Keputusan, asumsi, pertanyaan terbuka, log pembaruan dokumen | Bila menemukan perbedaan antar dokumen |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Alur issue, branch, commit, PR, review, konflik | Sebelum membuat branch atau PR |
| [AGENTS.md](AGENTS.md) | Aturan kode, larangan, definisi selesai, aturan agent | Sebelum menulis kode (wajib untuk agent) |
| [LARAVEL-UNTUK-NEXTJS.md](LARAVEL-UNTUK-NEXTJS.md) | Pola fitur CRUD Laravel dan padanan konsep Next.js | Saat membuat fitur baru |
| [../DESIGN.md](../DESIGN.md) | Sistem desain resmi: token warna (Light/Dark Mode), tipografi, radius, varian komponen `shadcn/ui`, dan aturan layout | **Sebelum membuat atau mengubah UI** |
| [DESIGN-landing-page.md](DESIGN-landing-page.md) | Rancangan struktur halaman penyewa, wireframe, dan opsi palet merek pasca-MVP | Sebelum mengerjakan halaman landing/katalog publik |
| [PANDUAN-BUAT-ISSUE-CLI.md](PANDUAN-BUAT-ISSUE-CLI.md) | Cara membuat label, milestone, Open Issue (`OI-xx`), task, dan bug lewat `gh` CLI | Saat membuat atau mengelola issue di GitHub |
| [PANDUAN-AGENT-DOKUMEN.md](PANDUAN-AGENT-DOKUMEN.md) | Aturan agent untuk menyusun atau meneruskan dokumen | Hanya bila mengubah dokumen |

Prioritas bila dokumen bertentangan: **PRD menang**. Laporkan perbedaannya di `catatan.md` atau di komentar issue.

### Contoh: cara memakai dokumen untuk satu task

Misalnya task **FR-14 (setujui pesanan dan kunci stok)**:

1. `TASKS.md`: cari "FR-14". Catat workstream, dependensi (Depends on), dan acceptance-nya.
2. `PRD.md`: cari "FR-14" untuk Given/When/Then, dan BR atau edge case terkait (misalnya BR-xx stok). Cek apakah ada Open Issue (OI-xx) yang menahan.
3. `db-schema.md`: lihat tabel `orders` dan `stock_locks` beserta index-nya.
4. `adr/ADR-001-arsitektur.md`: baca bagian penguncian stok.
5. `AGENTS.md`: ikuti aturan (stok hanya ditulis lewat `StockLockService`, wajib concurrency test).
6. `catatan.md`: cek keputusan yang sudah diambil (misalnya `DB-OI-03`: kunci dari `setup_date` sampai `teardown_date`).

## 2. Alur satu task (ringkas)

```mermaid
flowchart LR
  A[Pilih issue di Todo] --> B[Assign + In progress]
  B --> C[Branch dari dev]
  C --> D[Rencana di issue]
  D --> E[Kerjakan + test]
  E --> F[ci:check + build]
  F --> G[PR ke dev]
  G --> H[Review 1 orang]
  H --> I[Squash merge]
  I --> J[Issue tertutup, Done]
```

### Langkah 1 — Pilih dan ambil issue

- Buka papan Project, ambil issue di kolom **Todo** yang dependensinya (`Depends on`) sudah selesai.
- Assign ke diri sendiri dan pindahkan kartu ke **In progress**.
- Bila task bergantung pada Open Issue PRD yang masih Open (misal OI-02, OI-04, OI-10): kerjakan bagian yang tidak terdampak, tulis asumsi di issue, dan berhenti di titik keputusan.
- Bila terhalang: beri label `blocked`, tulis alasannya di komentar, sampaikan di stand-up.

### Langkah 2 — Buat branch dari `dev`

Format: `<jenis>/<ID-task>-<deskripsi-singkat>`, huruf kecil, dipisah tanda hubung. Jenis: `feat`, `fix`, `chore`, `docs`, `test`.

```bash
git switch dev
git pull origin dev
git switch -c feat/FR-14-setujui-dan-kunci-stok
```

Jangan pernah bekerja langsung di `dev` atau `main`.

### Langkah 3 — Tulis rencana di issue

Baca `TASKS.md` dan `PRD.md` untuk task itu, lalu tulis checklist di bagian **Rencana** deskripsi issue. Rencana ditulis **di issue**, bukan di `TASKS.md` dan bukan sebagai file baru di repo. Centang item seiring pekerjaan.

### Langkah 4 — Kerjakan

- Hanya scope task ini. Masalah di luar scope dicatat sebagai saran atau issue baru, bukan langsung diperbaiki.
- Tulis test: minimal satu feature test untuk acceptance utama; concurrency test bila menyentuh stok atau penomoran; test akses (data penyewa lain → 404/403) untuk data baru.
- Perubahan skema: perbarui `db-schema.md` termasuk Riwayat Perubahan. Tarik `dev` dulu sebelum membuat migrasi.
- Tambahkan route, menu, seeder, Policy, dan terjemahan di file milik modulmu (lihat CONTRIBUTING bagian 6a).
- Commit kecil dengan format `<jenis>(<ID-task>): <ringkasan>`:

```
feat(FR-14): kunci stok per tanggal saat pesanan disetujui
```

- Tarik `dev` ke branch minimal sekali sehari:

```bash
git fetch origin
git merge origin/dev
```

### Langkah 5 — Cek sebelum PR

```bash
composer ci:check   # Pint, PHPStan, Pest, lint dan tipe frontend
npm run build
```

Tes manual: halaman penyewa di lebar 360 px (sertakan screenshot), halaman Admin/Owner di layar PC.

### Langkah 6 — Buka PR ke `dev`

```bash
git push -u origin feat/FR-14-setujui-dan-kunci-stok
gh pr create --base dev --title "feat(FR-14): setujui pesanan dan kunci stok" --body-file isi-pr.md
```

Atau lewat web GitHub. Checklist PR:

- Base branch **`dev`**, bukan `main`.
- Judul mengikuti format commit (judul PR menjadi commit akhir karena di-squash).
- Deskripsi bahasa Indonesia memakai template PR dan memuat `Closes #<nomor issue>`.
- Ukuran kecil (patokan di bawah 400 baris). Task besar dipecah.
- Dependensi baru dan perubahan skema disebut di deskripsi.
- Pindahkan kartu ke **Review**. Boleh buka sebagai Draft dulu untuk minta masukan.

### Langkah 7 — Review

- Butuh 1 persetujuan. Area sensitif wajib di-review PM: `StockLockService` dan `stock_locks`, penomoran dokumen, migrasi, auth dan Policy, bukti transfer.
- Reviewer menandai komentar **Wajib** (harus diperbaiki) atau **Saran** (boleh dicatat jadi issue baru).
- Perbaiki lewat commit tambahan di branch yang sama, lalu minta review ulang.
- Cek status CI: `gh pr checks`.

### Langkah 8 — Merge

- Pembuat PR melakukan **Squash and merge** ke `dev` setelah disetujui dan CI lulus. Branch dihapus otomatis.
- Issue tertutup otomatis (karena `Closes #n`) dan kartu pindah ke **Done**.
- Jangan mencentang `TASKS.md`; itu tugas PM.
- PR rilis `dev` → `main` hanya dibuat dan di-merge PM, dengan merge commit.

## 3. Konflik

Pembuat PR menyelesaikan konflik di PR-nya sendiri, secara lokal:

```bash
git switch <branch-task>
git fetch origin
git merge origin/dev
# selesaikan konflik, baca kedua sisi
composer ci:check
npm run build
git add .
git commit
git push
```

Bila dua PR bentrok, PR yang di-merge belakangan yang menyesuaikan. Jangan memformat ulang file bersama yang tidak berhubungan dengan task.

## 4. Membuat issue baru

- **Task baru** (belum ada di `TASKS.md`): template **Task**. Bila mengubah requirement, bahas dulu dengan PM agar PRD dan TASKS ikut diperbarui.
- **Bug**: template **Bug**, lengkap dengan langkah reproduksi dan perangkat. Bug yang menyebabkan double booking, kebocoran data penyewa, atau menghambat alur utama diberi label `P0`.
- Lewat CLI: `gh issue create --title "..." --body-file ... --label bug`. Panduan lengkap membuat label, milestone, Open Issue (`OI-xx`), task, dan bug lewat `gh` CLI ada di [PANDUAN-BUAT-ISSUE-CLI.md](PANDUAN-BUAT-ISSUE-CLI.md).

## 5. Panduan khusus AI agent

- Satu sesi = satu task. Sebut ID-nya dan baca acceptance di PRD sebelum menulis kode.
- Ikuti [AGENTS.md](AGENTS.md), terutama bagian "Git, issue, dan PR lewat GitHub CLI".
- Agent tidak boleh: push langsung ke `dev` atau `main`, merge PR sendiri, mengubah `.github/` atau pengaturan repo, memakai force push, atau memasukkan `.env` dan token ke commit.
- Setelah selesai, agent melapor: file yang diubah, apa dan alasannya, test yang ditambahkan, dan hal yang perlu dicek manusia. Manusia wajib membaca dan memahami kode sebelum PR dibuka.

## 6. Definisi selesai

1. Acceptance criteria PRD terpenuhi dan punya test.
2. Test akses dan, bila relevan, concurrency test ada.
3. Dites manual di HP (360 px) dan PC.
4. `composer ci:check` dan `npm run build` lulus.
5. PR di-review satu orang dan di-merge dengan `Closes #<nomor>`.

## 7. Cek cepat sebelum klik "Create pull request"

- [ ] Branch dari `dev`, base PR `dev`
- [ ] Judul `<jenis>(<ID>): ...`
- [ ] `Closes #<nomor>` ada
- [ ] `composer ci:check` dan `npm run build` lulus
- [ ] Test baru ada (akses, concurrency bila perlu)
- [ ] Tidak ada `.env`, data nyata, atau file di luar scope
- [ ] `db-schema.md` diperbarui bila skema berubah
- [ ] Screenshot 360 px bila halaman penyewa berubah
