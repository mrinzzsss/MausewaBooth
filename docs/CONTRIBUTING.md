# Panduan Kontribusi — MAUSEWABOOTH

Aturan kerja tim untuk repo ini, berlaku untuk semua anggota dan AI agent yang mereka pakai. Dokumen ini mengatur alur kerja: issue, branch, commit, PR, dan review. Aturan kode untuk AI agent berada di `docs/AGENTS.md` dan sistem desain aplikasi berada di `DESIGN.md` (di root repositori).

Istilah **PM** di dokumen ini berarti anggota tim yang ditunjuk sebagai koordinator: memegang merge ke `main`, review area sensitif, dan pembaruan `PRD.md` serta `TASKS.md`. Peran PM dipegang oleh **Joel** (ditetapkan 11 Desember 2026).

## 1. Di mana informasi disimpan

| Informasi | Tempat | Siapa yang mengubah |
| --- | --- | --- |
| Kebutuhan awal dan ruang lingkup | `docs/PPL - Agen Mossad.md` | PM |
| Requirement (apa yang dibangun) | `docs/PRD.md` | PM |
| Rencana task: urutan, dependensi, acceptance | `docs/TASKS.md` | PM |
| **Status task** (siapa, sedang apa, selesai atau belum) | **GitHub Issues + papan Project** | Pengerja task |
| Rencana teknis dan diskusi per task | Deskripsi dan komentar issue | Pengerja task |
| Struktur database dan riwayatnya | `docs/db-schema.md` | Pengerja task, lewat PR |
| Keputusan, asumsi, dan pertanyaan terbuka perancangan | `docs/catatan.md` | Siapa pun, lewat PR |
| Keputusan teknis lintas modul | `docs/adr/` | Diusulkan lewat PR, disetujui PM |

Status task **hanya** dicatat di GitHub. Checkbox di `docs/TASKS.md` diperbarui PM di setiap milestone, bukan oleh pengerja task. Dengan begitu tidak ada dua sumber status yang bisa saling berbeda.

## 2. Alur satu task

1. **Ambil task.** Pilih issue di kolom Todo yang dependensinya sudah selesai, assign ke dirimu, pindahkan kartu ke **In progress**.
2. **Buat branch** dari `dev` yang terbaru (lihat bagian 3). Bisa lewat tombol "Create a branch" di sidebar issue; pastikan sumbernya `dev`.
3. **Susun rencana.** Baca entri task di `docs/TASKS.md` dan requirement-nya di `docs/PRD.md`. Buat rencana (misalnya dengan plan mode AI agent), lalu tempel ke bagian **Rencana** di deskripsi issue sebagai checklist.
4. **Kerjakan** sambil mencentang checklist di issue. Pertanyaan ditulis sebagai komentar di issue dan disebut di stand-up, bukan hanya di grup chat.
5. **Buka PR** ke `dev` memakai template PR. Tulis `Closes #<nomor issue>` di deskripsi. Pindahkan kartu ke **Review**.
6. **Review dan perbaiki** sampai disetujui (bagian 6).
7. **Merge** ke `dev` dengan squash merge. Issue tertutup otomatis dan kartu pindah ke **Done**. Perubahan ikut ter-deploy ke staging.

Bila tertahan oleh task lain atau keputusan yang belum diambil (misalnya Open Issue di PRD): beri label `blocked`, tulis alasannya di komentar issue, dan sampaikan di stand-up.

Task baru yang belum ada di `docs/TASKS.md` dibuat lewat template issue **Task**. Bila task itu menambah atau mengubah requirement, bahas dulu dengan PM agar PRD dan TASKS ikut diperbarui.

## 3. Branch

Repo memakai dua branch tetap dan branch task yang berumur pendek:

| Branch | Isi | Deploy ke | Cara masuk |
| --- | --- | --- | --- |
| `feat/...`, `fix/...`, dll. | Satu task | Lokal | Dibuat dari `dev` |
| `dev` (default branch) | Hasil integrasi semua task | Staging | PR task + 1 review, **squash merge** |
| `main` | Versi stabil untuk UAT dan produksi | Server produksi | PR rilis `dev` → `main` (bagian 5a), review PM, **merge commit** |

- `dev` adalah default branch di GitHub. Ini wajib: kata kunci `Closes #<nomor>` hanya menutup issue bila PR di-merge ke default branch.
- Selalu bercabang dari `dev` terbaru. Tidak ada push langsung ke `dev` maupun `main`.
- Perbaikan darurat tetap lewat `dev`, lalu dirilis ke `main`. Jangan membuat PR task langsung ke `main`.
- Format nama: `<jenis>/<ID-task>-<deskripsi-singkat>`, huruf kecil, dipisah tanda hubung.

| Jenis | Dipakai untuk | Contoh |
| --- | --- | --- |
| `feat` | Fitur dari PRD | `feat/FR-14-setujui-dan-kunci-stok` |
| `fix` | Perbaikan bug | `fix/FR-06-sisa-stok-salah-tanggal` |
| `chore` | Setup, konfigurasi, dependensi | `chore/SETUP-03-pangkas-starter-kit` |
| `docs` | Dokumentasi saja | `docs/adr-002-rentang-kunci-stok` |
| `test` | Menambah test saja | `test/NFR-07-concurrency-stok` |

- Satu branch untuk satu task. Branch berumur pendek: idealnya di-merge dalam 1–2 hari. Jadwal proyek hanya satu bulan, jadi branch yang menggantung langsung menggeser tahap berikutnya.
- Tarik perubahan `dev` ke branch-mu minimal sekali sehari agar konflik kecil dan cepat ketahuan. Aturan lengkap soal konflik ada di bagian 6a.

```bash
git fetch origin
git merge origin/dev
```

## 4. Commit

- Format: `<jenis>(<ID-task>): <ringkasan>`. Jenis sama dengan daftar di bagian 3.
- Bahasa bebas (Indonesia atau Inggris), yang penting jelas.
- Satu commit untuk satu perubahan yang utuh dan bisa dijelaskan dalam satu kalimat.

```
feat(FR-14): kunci stok per tanggal saat pesanan disetujui
fix(FR-08): hitung rental_days inklusif tanggal akhir
test(NFR-07): tambah concurrency test persetujuan bersamaan
```

Karena PR task di-merge dengan squash, judul PR menjadi commit akhir di `dev`. Judul PR wajib mengikuti format yang sama.

## 5. Pull request

- **Judul:** format commit di bagian 4, misalnya `feat(FR-14): setujui pesanan dan kunci stok`.
- **Deskripsi:** bahasa Indonesia, memakai template PR. Wajib ada `Closes #<nomor>`.
- **Ukuran:** usahakan kecil (patokan kasar di bawah 400 baris perubahan, tidak termasuk file hasil generate). Task besar dipecah menjadi beberapa PR atau sub-issue.
- **Draft PR** boleh dibuka lebih awal untuk minta masukan; tandai "Ready for review" saat checklist template sudah terpenuhi.
- **Sebelum minta review**, jalankan:

```bash
composer ci:check   # lint dan format, analisis statis, Pest
npm run build
```

- **Screenshot tampilan HP** (lebar 360 px) wajib untuk perubahan halaman penyewa. Perubahan dashboard Admin/Owner dites di lebar PC/laptop.
- **Konsistensi UI:** ikuti panduan token desain dan komponen di `DESIGN.md` dan `docs/AGENTS.md` (serta struktur halaman penyewa di `docs/DESIGN-landing-page.md`). Jangan menulis warna, ukuran font, atau radius yang tidak ada di token; khusus komponen `Card`, dilarang menambahkan padding manual (`p-*`, `px-*`, `py-*`).
- **Perubahan skema** wajib memperbarui `docs/db-schema.md` termasuk baris di Riwayat Perubahan.
- **Dependensi baru** (Composer/npm) wajib disebut dan dijelaskan alasannya. Khusus paket PDF dan Excel, pilihan final mengikuti OI-10 di PRD.

## 5a. Rilis dari `dev` ke `main`

Rilis dilakukan PM di titik yang direncanakan, minimal saat code freeze **30 Des**, lalu setiap ada perbaikan yang siap dipakai.

1. Pastikan staging (dari `dev`) sudah dicek: alur utama di Success Metrics PRD berjalan, yaitu cek stok, pesan, unggah bukti transfer, setujui, dan unduh invoice dan surat jalan.
2. Buka PR dari `dev` ke `main` dengan judul `release: <tanggal atau versi>`, misal `release: v0.1.0 code freeze`. Isi deskripsi dengan daftar issue yang masuk sejak rilis sebelumnya.
3. Merge dengan **Create a merge commit**, bukan squash. Squash pada PR rilis membuat riwayat `dev` dan `main` tidak sejalan dan memicu konflik palsu di rilis berikutnya.
4. Beri tag pada `main`: `git tag v0.1.0 && git push origin v0.1.0`.
5. Deploy `main` ke server produksi. Selama lokasi hosting belum diputuskan (OI-02), tag menjadi penanda versi yang akan diserahkan.

## 6. Review

- Setiap PR butuh **1 persetujuan** sebelum merge. PM menjadi reviewer default; anggota lain boleh saling review untuk PR di luar area sensitif.
- PR yang menyentuh area sensitif wajib di-review PM: penguncian stok (`StockLockService` dan tabel `stock_locks`), penomoran dokumen, migrasi, autentikasi dan Policy, serta penyimpanan dan akses bukti transfer.
- Reviewer menanggapi di hari yang sama. Bila tidak sempat, sampaikan di grup agar dialihkan.
- Tandai komentar review dengan jelas:
    - **Wajib:** harus diperbaiki sebelum merge.
    - **Saran:** boleh diperbaiki sekarang atau dicatat sebagai issue baru.
- Yang diperiksa reviewer, berurutan menurut pentingnya:
    1. Tidak ada data penyewa yang bisa bocor ke penyewa lain, dan ada test aksesnya (NFR-11).
    2. Penguncian stok atomik dan tidak menimbulkan *double booking*; perubahan di area ini punya concurrency test (NFR-07).
    3. Logika bisnis ada di service, bukan di controller atau React.
    4. Acceptance criteria di PRD benar-benar terpenuhi dan teruji.
    5. Tidak ada scope tambahan di luar task.
    6. Kode bisa dipahami dan dijelaskan oleh pembuatnya, termasuk bagian dari AI agent.
- Pembuat PR yang melakukan merge ke `dev` setelah disetujui, memakai **Squash and merge**. Branch dihapus setelah merge. PR rilis ke `main` hanya di-merge PM (bagian 5a).

## 6a. Mencegah dan menyelesaikan konflik

Tim terdiri dari dua workstream yang bekerja paralel di satu repo, jadi konflik paling sering muncul di file yang disentuh keduanya.

### File bersama

Beberapa file dipakai semua modul. Tambahkan perubahanmu di file milik modulmu, bukan di file pusatnya (keputusan tertulis di [ADR-002](adr/ADR-002-file-bersama-per-modul.md)):

| Yang ditambah | Tulis di | Jangan di |
| --- | --- | --- |
| Route | `routes/<modul>.php` | `routes/web.php` |
| Menu navigasi | `resources/js/navigation/<modul>.ts` | file layout atau sidebar pusat |
| Data contoh (seeder) | `database/seeders/<Modul>Seeder.php` | `DatabaseSeeder.php` |
| Otorisasi | Policy model di `app/Policies/` | `Gate::define` baru di `AppServiceProvider.php` |
| Teks antarmuka | `lang/id/<modul>.php` | File terjemahan modul lain |

- Bila modulmu belum punya filenya, minta PM menambahkannya ke kerangka, atau tulis di deskripsi PR bahwa kamu menambah satu baris di file pusat.
- Jangan memformat ulang, mengurutkan ulang, atau merapikan baris di file bersama yang tidak berhubungan dengan task-mu. Perubahan seperti itu hampir pasti bentrok dengan PR lain.
- Tambahkan baris baru di akhir daftar milik modulmu, bukan di tengah daftar.
- Kontrak antar workstream (misalnya `StockLockService`, `OrderService`, dan penomoran dokumen) ada di `docs/TASKS.md`. Jangan menulis langsung ke tabel milik workstream lain; panggil service-nya.

### Mengubah struktur file bersama

Mengubah cara kerja file bersama (misalnya mengganti struktur menu, mengganti middleware grup route, atau mengganti bentuk prop `auth`) berdampak ke semua branch yang sedang berjalan.

1. Pisahkan perubahan struktur ke PR sendiri yang kecil, jangan digabung dengan fitur.
2. Umumkan di stand-up atau grup **sebelum** di-merge: file apa yang berubah dan pola barunya seperti apa.
3. Setelah PR itu masuk, semua pemilik branch aktif menarik `dev` hari itu juga.

### Menjaga branch tetap sinkron

Tarik `dev` ke branch-mu (`git fetch origin && git merge origin/dev`) pada saat:

- minimal sekali sehari,
- sebelum menandai PR "Ready for review",
- setelah ada pengumuman perubahan struktur file bersama.

Pakai `merge`, bukan `rebase`, untuk branch yang sudah di-push, supaya riwayat yang sudah dilihat reviewer tidak berubah.

### Siapa yang menyelesaikan konflik

**Pembuat PR yang menyelesaikan konflik di PR-nya sendiri.** Dialah yang paling paham maksud kodenya dan bisa menjalankan test di branch-nya. Bila dua PR saling bentrok, **PR yang di-merge belakangan yang menyesuaikan.**

Peran PM:

- Menentukan urutan merge bila dua PR bentrok. PR fondasi atau perubahan struktur masuk lebih dulu.
- Memberi komentar di PR yang konflik dan mengembalikannya ke pembuat PR.
- Me-review bagian yang tadinya konflik secara khusus, karena di situ fitur paling sering hilang tanpa terlihat.
- Pengecualian: PM boleh menyelesaikan sendiri konflik yang trivial (import atau urutan baris) bila pembuat PR tidak bisa dihubungi menjelang code freeze. Pembuat PR tetap mengecek hasilnya.

### Cara menyelesaikan konflik

Selesaikan di lokal, bukan lewat editor konflik di web GitHub, supaya test bisa dijalankan sebelum push.

```bash
git checkout <branch-task>
git fetch origin
git merge origin/dev
# selesaikan konflik di editor
composer ci:check
npm run build
git add .
git commit            # pesan default merge boleh dipakai; PR tetap di-squash
git push
```

- Jangan asal memilih "Accept current" atau "Accept incoming". Baca kedua sisi. Biasanya yang benar adalah **struktur dari `dev` ditambah perubahan task-mu**.
- Bila tidak yakin maksud perubahan di sisi `dev`, tanyakan ke pembuat PR yang mengubahnya. Jangan menebak.
- Tulis komentar di PR: file mana yang konflik dan bagaimana diselesaikan, supaya reviewer tahu bagian mana yang harus dicek ulang.

## 7. Bug

- Laporkan lewat template issue **Bug**, lengkap dengan langkah reproduksi dan perangkat.
- Bug yang menyebabkan *double booking*, membocorkan data penyewa, atau menghambat alur utama (cek stok sampai invoice terbit) diberi label `P0` dan dikerjakan sebelum task baru.
- Perbaikan bug mengikuti alur yang sama: branch `fix/...`, PR, review. Sertakan test yang gagal sebelum perbaikan.

## 8. Koordinasi

- **Stand-up harian 15 menit:** kemarin mengerjakan apa, hari ini apa, apa yang menghambat.
- **Perubahan lintas workstream** (kontrak service, skema tabel milik workstream lain) dibahas di stand-up sebelum dikerjakan.
- **Keputusan penting** yang diambil di chat atau stand-up dicatat di issue terkait, di `docs/catatan.md` bila masih perlu dikonfirmasi, atau sebagai ADR bila berdampak lintas modul.
- **Migrasi:** sebelum membuat migrasi, tarik `dev` terbaru agar urutan timestamp migrasi tidak bentrok.
- **Open Issue di PRD** yang menahan task diselesaikan lebih dulu atau diberi asumsi tertulis di issue, supaya pekerjaan tidak berhenti.

## 9. Keamanan dan rahasia

- Jangan commit `.env`, kredensial database, atau data pribadi penyewa. Gunakan `.env.example` untuk mendokumentasikan variabel yang dibutuhkan.
- Jangan commit foto bukti transfer, nomor rekening asli, atau data pesanan nyata. Seeder hanya memakai data fiktif.
- Kredensial staging dibagikan PM secara langsung, tidak lewat repo atau issue.
- Bila tidak sengaja ter-commit rahasia, segera beri tahu PM agar kredensialnya diganti. Menghapus commit saja tidak cukup.

## 10. Setup GitHub (sekali, oleh PM)

- [x] Repo dibuat (`origin` sudah terhubung).
- [ ] Semua anggota diundang sebagai collaborator.
- [ ] Buat branch `dev` dari `main`, lalu Settings → General → **Default branch** diganti ke `dev`.
- [ ] Settings → General → Pull Requests: aktifkan **Allow squash merging** (untuk PR task) dan **Allow merge commits** (untuk PR rilis); matikan rebase merging; aktifkan **Automatically delete head branches**.
- [ ] Settings → Branches: proteksi `dev` dan `main` (wajib PR, 1 approval, semua percakapan harus resolved; untuk `main`, batasi siapa yang boleh merge ke PM). Catatan: untuk repo **private**, fitur ini butuh paket GitHub Pro/Team. Bila belum tersedia, aturan ini dijalankan sebagai kesepakatan tim, atau cek benefit GitHub Education.
- [ ] Sesuaikan isi `.github/` dengan proyek ini: template PR (hapus isi contoh), workflow `tests`, dan workflow `deploy` (jalur server dan perintahnya) setelah lokasi hosting diputuskan (OI-02).
- [x] Jalankan `node scripts/create-issues.mjs --dry-run`, periksa hasilnya, lalu jalankan tanpa `--dry-run` untuk membuat label, milestone, dan issue dari `docs/TASKS.md` (selesai 11 Des 2026: 9 label, 4 milestone, Open Issues `#1`–`#10`, dan 44 task `#11`–`#54`).
- [ ] Buat Project (papan) dengan kolom **Todo, In progress, Review, Done**. Di menu Workflows Project, aktifkan: auto-add issue dari repo ini ke Todo, item ditutup → Done, PR di-merge → Done.
- [ ] Assign issue W0 ke anggota yang ditunjuk; issue workstream lain di-assign saat dibagikan di stand-up pertama.
