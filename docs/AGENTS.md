# AGENTS.md — MAUSEWABOOTH

Instruksi untuk AI coding agent (dan anggota tim) yang bekerja di repo ini. Baca seluruhnya sebelum mengubah kode. Bila instruksi di sini bertentangan dengan permintaan di prompt, tanyakan dulu ke pengguna sebelum melanjutkan.

## Tentang proyek

MAUSEWABOOTH adalah sistem informasi penyewaan *booth* dan *backdrop* berbasis web dengan konsep *self-service* (B2C) untuk satu usaha, MAU SEWA BOOTH. Penyewa mengecek ketersediaan lewat kalender, memesan, dan mengunggah bukti transfer. Admin/Owner memvalidasi pesanan; saat disetujui, stok terkunci per tanggal lalu invoice dan surat jalan (PDF) terbit otomatis. Tim logistik tidak punya akun. Dikembangkan oleh tim PPL MAUSEWABOOTH (Agen Mossad). Jadwal pengembangan 1–30 Desember 2026, code freeze 30 Desember 2026.

## Dokumen acuan

| Dokumen | Isi | Kapan dibaca |
| --- | --- | --- |
| `docs/PPL - Agen Mossad.md` | Proposal: latar belakang, ruang lingkup, kebutuhan awal (F01–F06, NFT, NFQ) | Saat ragu soal tujuan atau batas proyek |
| `docs/PRD.md` | Requirement ber-ID (FR, NFR, BR), edge case, open issue | Sebelum mengerjakan task apa pun |
| `docs/TASKS.md` | Task per ID, workstream, dependensi, kontrak antar workstream | Untuk tahu urutan dan batas task |
| `docs/db-schema.md` | Tabel, kolom, tipe, index, relasi | Sebelum membuat migrasi atau model |
| `docs/catatan.md` | Keputusan, asumsi, dan pertanyaan terbuka perancangan | Saat menemukan perbedaan antar dokumen |
| `docs/adr/` | Keputusan arsitektur dan alasannya (ADR-001 stack & stok, ADR-002 file bersama per modul) | Sebelum mengubah sesuatu yang lintas modul |
| `DESIGN.md` | Sistem desain: token warna (Light/Dark), tipografi, radius, varian komponen dasar, dan aturan layout UI | Sebelum membuat atau mengubah halaman/komponen frontend |
| `docs/DESIGN-landing-page.md` | Rancangan struktur halaman penyewa, wireframe, dan opsi palet merek pasca-MVP | Sebelum membuat atau mengubah halaman landing/katalog publik |
| `docs/CONTRIBUTING.md` | Alur Git, branch, commit, PR | Sebelum membuat branch atau PR |
| `docs/LARAVEL-UNTUK-NEXTJS.md` | Pola fitur CRUD dan padanan konsep Next.js | Saat membuat fitur baru; ikuti pola fitur Kategori (SETUP-10) |

Acceptance criteria di PRD adalah definisi kebenaran. Jangan menebak perilaku yang tidak tertulis; tanyakan atau tandai sebagai pertanyaan di PR. Bila PRD dan dokumen lain berbeda, PRD menang; laporkan perbedaannya.

## Tech stack

Laravel (monolith), Inertia + React + TypeScript, Tailwind, shadcn/ui, Wayfinder, Fortify, MySQL 8, Pest, `barryvdh/laravel-dompdf` (PDF), dan `maatwebsite/excel` (ekspor Excel). Versi pasti dicatat di README setelah setup. Detail dan alasan di `docs/adr/ADR-001-arsitektur.md`. Paket PDF dan Excel masih menunggu konfirmasi (OI-10 di PRD).

## Perintah

Nama skrip di bawah mengikuti `composer.json` dan `package.json` starter kit. Bila skrip diubah, perbarui daftar ini, `docs/CONTRIBUTING.md`, dan template PR di PR yang sama.

```bash
composer setup                       # install, .env, key, migrate, npm install, npm run build
composer run dev                     # server, queue, dan Vite sekaligus
php artisan migrate --seed           # migrasi + data contoh (admin, penyewa, barang, pesanan contoh)
php artisan test                     # semua test Pest
php artisan test --filter=NamaTest   # satu test
composer lint                        # format kode PHP dengan Pint
composer types:check                 # analisis statis PHP dengan PHPStan
composer test                        # pint --test + phpstan + php artisan test
npm run check                        # lint frontend
npm run types:check                  # cek tipe TypeScript
npm run build                        # build produksi; wajib lulus sebelum PR
composer ci:check                    # semua gerbang CI sekaligus
php artisan schedule:work            # menjalankan scheduler lokal (kedaluwarsa pesanan)
```

## Struktur folder (rencana)

Sebagian folder baru dibuat ketika fitur yang membutuhkannya dikerjakan.

```
app/
  Enums/                 # Role, OrderStatus, PaymentStatus
  Http/Controllers/      # per modul: Auth/, Catalog/, Order/, Admin/, Report/
  Http/Middleware/       # pengecekan peran
  Http/Requests/         # Form Request per aksi
  Http/Resources/        # API Resource per modul untuk memfilter data ke Inertia
  Models/
  Services/              # logika bisnis: OrderService, StockLockService, DocumentNumberService,
                         # DocumentService, ReportService
  Policies/
routes/
  web.php                # hanya route home + daftar require; jangan tambah route di sini
  <modul>.php            # satu file per modul: grup middleware, prefix, dan name ditulis di sini
resources/js/
  pages/                 # halaman Inertia, satu folder per modul (huruf kecil)
  components/ui/         # komponen shadcn/ui; hanya yang dipakai
  components/<modul>/    # komponen khusus modul
  layouts/               # layout penyewa (mobile-first) dan layout dashboard Admin/Owner
  lib/                   # format rupiah, helper tanggal
  navigation/<modul>.ts  # item menu per modul
resources/views/pdf/     # template invoice dan surat jalan
lang/id/                 # teks antarmuka bahasa Indonesia, satu file per modul
tests/
  Feature/<Modul>/       # test alur, penguncian stok, dan hak akses
  Unit/                  # test logika murni (harga, rentang tanggal, ketersediaan, penomoran)
docs/
```

## Aturan wajib

### 1. Penguncian stok dan *double booking* (paling penting)

Satu unit pada satu tanggal tidak boleh tersewa dua kali. Ini risiko teknis terbesar proyek (NFR-07, ADR-001).

- Semua perhitungan ketersediaan dan penulisan ke tabel `stock_locks` HANYA lewat `StockLockService`. JANGAN menulis ke `stock_locks` dari controller, model lain, atau service lain.
- Stok TIDAK dikunci saat checkout. Stok dikunci saat Admin/Owner menyetujui pesanan (BR-02, FR-14).
- Yang dikunci adalah rentang `setup_date` sampai `teardown_date`. Harga dihitung dari `start_date` sampai `end_date` (BR-03). Jangan mencampur kedua rentang ini.
- Penguncian berjalan di dalam `DB::transaction()`: kunci baris `items` yang dipesan dengan `lockForUpdate()` diurutkan menurut `id` (mencegah *deadlock*), hitung ulang sisa stok per tanggal, baru sisipkan baris `stock_locks`. Bila sisa tidak cukup, batalkan seluruh transaksi.
- Hasil cek ketersediaan di halaman (kalender) hanya informasi. Keputusan akhir selalu dihitung ulang di dalam transaksi persetujuan. Jangan men-cache ketersediaan untuk keputusan persetujuan.
- Setiap perubahan di area ini WAJIB punya *concurrency test* (lihat bagian Testing).

### 2. Akses dan isolasi data penyewa

Penyewa hanya boleh melihat dan mengunduh data miliknya sendiri (NFR-11, NFR-06).

- Sistem hanya punya dua peran login: `tenant` dan `admin` (Admin dan Owner adalah satu peran). Tim logistik bukan peran dan tidak punya akun (BR-08).
- JANGAN menerima `role`, `user_id`, atau `validated_by` dari request, form, atau parameter URL. Nilainya berasal dari pengguna yang login atau dari aksi sistem.
- Setiap akses ke pesanan, pembayaran, invoice, dan surat jalan lewat Policy. ID milik penyewa lain menghasilkan 404/403. Jangan melewati Policy dengan query manual.
- Query daftar milik penyewa (Pesanan Saya) wajib difilter `user_id` pengguna yang login secara eksplisit.
- Setiap modul yang menyimpan data penyewa WAJIB punya test Pest: penyewa A mengakses data penyewa B → 404/403.
- Bukti transfer disimpan di storage privat dan hanya diakses lewat route berotorisasi (Admin/Owner dan pemilik pesanan). JANGAN menyimpannya di disk publik atau mengembalikan path file mentah ke frontend.
- Katalog publik (daftar barang, kalender ketersediaan) tidak boleh ikut dilindungi middleware autentikasi.
- Akun `admin` dibuat lewat seeder, bukan registrasi publik (FR-03). Registrasi publik selalu membuat `tenant`.

### 3. Otorisasi dan logika bisnis

- Cek akses selalu lewat Gate/Policy dengan ability bernama (`$user->can('approve', $order)`, prop izin di Inertia). JANGAN membandingkan peran langsung (`$user->role === 'admin'`) di controller, service, atau komponen React.
- Controller tipis: validasi lewat Form Request, panggil service, kembalikan respons Inertia.
- Gunakan Eloquent API Resource (`app/Http/Resources/`) saat mengirim data model dari controller ke halaman Inertia. Whitelist field yang dibutuhkan saja; jangan mengekspos atribut internal seperti `proof_path` atau `file_path` secara mentah.
- Perhitungan harga, ketersediaan dan penguncian stok, perubahan status pesanan, penomoran dokumen, pembuatan dokumen, dan laporan HANYA di `app/Services/`. Jangan diduplikasi di controller atau di React.
- Frontend boleh menampilkan perkiraan total, tetapi backend selalu menghitung ulang dan nilai backend yang disimpan.
- Operasi yang mengubah beberapa tabel sekaligus (setujui pesanan: status, pembayaran, stok, invoice, surat jalan) dibungkus `DB::transaction()`.
- Patuhi "Kontrak antar workstream" di `docs/TASKS.md`. Jangan menulis langsung ke tabel milik workstream lain; panggil service-nya.

### 4. Uang, waktu, dan status

- Uang disimpan dan dihitung sebagai integer rupiah (BIGINT). Tidak ada float, tidak ada desimal. Format tampilan hanya lewat helper format rupiah di `resources/js/lib/`.
- Zona waktu aplikasi `Asia/Jakarta`. Tanggal sewa, batas 24 jam, dan penomoran per hari memakai WIB (NFR-09).
- Nama dan harga barang disalin ke `order_items` saat checkout (NFR-10). Jangan membaca harga atau nama master untuk pesanan yang sudah tersimpan. Perubahan katalog tidak boleh mengubah invoice, surat jalan, atau laporan lama.
- Status memakai PHP backed enum di `app/Enums/`, bukan string lepas. Ikuti transisi di PRD:
    - Pesanan: `pending_confirmation` → `approved`, `rejected`, `cancelled`, atau `expired`; `approved` → `completed`. Transisi lain ditolak.
    - Pembayaran: `pending` → `valid` (saat disetujui) atau `rejected` (saat ditolak). Satu pesanan hanya punya satu pembayaran.
- Pesanan dan pembayaran tidak pernah dihapus (BR-04). Pembatalan, penolakan, dan kedaluwarsa dicatat sebagai status.
- Penolakan wajib punya alasan (BR-07). Penyewa hanya boleh membatalkan pesanannya sendiri saat `pending_confirmation` (BR-06).
- Pesanan `pending_confirmation` kedaluwarsa 24 jam setelah dibuat lewat Laravel Scheduler (BR-05). Pemeriksaan `expires_at` tetap dilakukan saat persetujuan karena cron bisa mati.

### 5. Dokumen dan penomoran

- Nomor dokumen hanya diterbitkan oleh satu service penomoran: `MSB-YYMMDD-NNN` (pesanan), `INV-YYMMDD-NNN` (invoice), `SJ-YYMMDD-NNN` (surat jalan). `NNN` berurutan per hari (WIB), unik, dan aman untuk permintaan bersamaan (FR-19). Jangan membuat nomor dengan cara lain.
- Invoice dan surat jalan dibuat otomatis saat persetujuan (FR-17, FR-18). Kegagalan membuat PDF TIDAK boleh membatalkan persetujuan; dokumen dibuat ulang saat diunduh bila `file_path` kosong.
- Surat jalan tetap terbit walau belum ada tim logistik yang ditugaskan (`logistics_crew_id` boleh kosong).

### 6. Database

- Struktur tabel mengikuti `docs/db-schema.md`. Perubahan skema: update dokumen itu di PR yang sama, termasuk menambah satu baris di bagian "Riwayat Perubahan". Perubahan signifikan (tabel baru, relasi, tipe data uang) wajib dirujuk ke ADR di `docs/adr/`.
- Satu migrasi per perubahan; jangan mengedit migrasi yang sudah di-merge ke `dev`, buat migrasi baru.
- Nama tabel dan kolom bahasa Inggris, `snake_case`, tabel jamak.
- Tambahkan index untuk kolom yang dipakai filter laporan dan kalender (`orders` berdasarkan status dan tanggal, `stock_locks` berdasarkan `item_id` dan `lock_date`).

### 7. Frontend

- Halaman penyewa mobile-first: nyaman di lebar 360 px tanpa scroll horizontal (NFR-01). Dashboard Admin/Owner nyaman di PC/laptop.
- Warna, radius, tipografi, dan varian komponen hanya lewat token desain yang didokumentasikan di `DESIGN.md` dan didefinisikan di `resources/css/app.css` (default MVP: monokrom netral putih/hitam dengan dukungan Light & Dark Mode; palet merek seperti "Bold Event" di `docs/DESIGN-landing-page.md` opsional pasca-MVP). Jangan hardcode warna hex, palet warna mentah, atau ukuran acak di komponen.
- Tambahkan komponen shadcn/ui hanya saat dipakai (`npx shadcn@latest add <nama>`). Jangan menambah komponen "untuk jaga-jaga".
- Halaman penyewa memakai layout penyewa; halaman Admin/Owner memakai layout dashboard.
- Pengecekan ketersediaan memakai *skeleton loading*. Alur dari memilih booth sampai unggah bukti transfer maksimal 5 langkah (NFR-08).
- Gunakan route dari Wayfinder, bukan URL yang diketik manual. Bila route dihapus, hapus juga referensinya.
- Teks antarmuka dalam bahasa Indonesia, lewat file terjemahan (lihat bagian 9).

### 8. Testing

- Pest untuk semua test. Setiap task FR minimal punya satu feature test untuk acceptance criteria utamanya.
- Wajib ada *concurrency test* untuk penguncian stok (dua persetujuan bersamaan untuk unit dan tanggal yang sama, tidak boleh ada kelebihan unit terkunci) dan untuk penomoran dokumen (dua permintaan bersamaan, nomor tidak boleh sama).
- Wajib ada unit test untuk perhitungan harga (`rental_days`, subtotal, total), validasi urutan tanggal (`setup_date ≤ start_date ≤ end_date ≤ teardown_date`), dan ketersediaan stok per tanggal, termasuk batas tengah malam WIB.
- Upload bukti transfer diuji dengan storage palsu (`Storage::fake`). Kedaluwarsa pesanan diuji lewat perintah scheduler, bukan menunggu cron.
- Jangan menyimpan atau memakai data pesanan nyata di test dan seeder.
- `composer ci:check` dan `npm run build` harus lulus sebelum PR dibuka.

### 9. Bahasa dan konvensi kode

- Semua yang ada di dalam kode ditulis dalam bahasa Inggris: nama class, method, variabel, tabel, kolom, komentar, docblock, dan pesan log/exception.
- Teks yang dilihat pengguna (UI, pesan validasi, isi invoice dan surat jalan) tetap bahasa Indonesia, ditaruh di file terjemahan (`lang/id`), bukan di-hardcode di logika.
- PHP: ikuti PSR-12 lewat Pint. Utamakan native type declaration (parameter, return, property). PHPDoc hanya ditambahkan bila memberi informasi yang tidak bisa diungkapkan type, misalnya isi array (`@param array<int, OrderItem>`) atau `@throws`.
- TypeScript: mode strict, tanpa `any`. Tipe props didefinisikan eksplisit. Tipe yang dipakai lebih dari satu file (bentuk data dari backend, tipe domain) ditaruh di `resources/js/types/`; tipe props yang hanya dipakai satu komponen boleh di file yang sama dan tidak di-export.
- Komentar menjelaskan *mengapa*, bukan *apa*. Jangan menulis komentar yang hanya mengulang isi kode.
- Ikuti konvensi bawaan starter kit (ESLint, Prettier) untuk format frontend.
- Commit message boleh bahasa Indonesia atau Inggris, dengan format prefix di `docs/CONTRIBUTING.md`. Deskripsi PR ditulis dalam bahasa Indonesia.
- Dokumen di folder `docs/` (PRD, TASKS, ADR, db-schema) ditulis dalam bahasa Indonesia.

## Cara kerja AI agent

- Satu sesi = satu task dari `docs/TASKS.md`. Sebut ID-nya (misal FR-14) dan baca acceptance criteria di PRD sebelum menulis kode.
- Rencana implementasi ditulis sebagai checklist di issue GitHub task tersebut, bukan di `docs/TASKS.md` dan bukan sebagai file baru di repo. Lihat `docs/CONTRIBUTING.md`.
- Kerjakan hanya scope task tersebut. Jangan menambah fitur, refactor besar, atau mengubah modul lain tanpa diminta. Bila menemukan masalah di luar scope, catat sebagai saran di ringkasan, jangan langsung diperbaiki.
- Bila task bergantung pada Open Issue yang masih "Open" di PRD (misalnya OI-02, OI-04, OI-10), kerjakan bagian yang tidak terdampak, tulis asumsi yang dipakai di issue, dan berhenti di titik keputusan.
- Hapus kode mati, import yang tidak dipakai, dan file contoh di PR yang sama.
- Setelah selesai, laporkan: file yang diubah, apa yang dilakukan, alasannya, test yang ditambahkan, dan hal yang masih perlu dicek manusia.
- Bila mengambil keputusan teknis yang berdampak lintas modul, usulkan ADR baru di `docs/adr/` (format mengikuti ADR-001), jangan diputuskan diam-diam di kode.
- Pengguna (manusia) wajib membaca dan memahami kode hasil agent sebelum membuat PR.

## Git, issue, dan PR lewat GitHub CLI

Berlaku bila agent memakai `gh` (sudah login dengan token terbatas ke repo ini).

- Selalu buat branch dari `dev` terbaru (`git switch dev && git pull`, lalu `git switch -c <tipe>/<id-task>-<deskripsi-singkat>`). Jangan bekerja langsung di `dev` atau `main`.
- PR selalu diarahkan ke `dev` (`gh pr create --base dev`), bukan `main`. PR ke `main` hanya dibuat PM untuk rilis.
- Judul PR mengikuti format commit di `docs/CONTRIBUTING.md`, misalnya `feat(FR-14): tambah validasi tanggal sewa`. Isi deskripsi memakai template PR dan menyertakan `Closes #<nomor>`.
- Jangan merge PR sendiri, dan jangan pernah merge ke `main`. Merge dilakukan manusia setelah review dan CI lulus (`gh pr checks`).
- Jangan mengubah `.github/` (workflow, Dependabot, template), pengaturan repo, branch protection, secret, atau environment tanpa izin eksplisit dari PM.
- Jangan memakai `git push --force` pada branch bersama, dan jangan melewati hook atau CI (`--no-verify`, dsb.).
- Issue dibuat dengan `gh issue create` memakai template yang ada dan label yang sudah tersedia; jangan membuat label baru tanpa izin.
- Jangan menaruh token, `.env`, atau kredensial di commit, issue, atau deskripsi PR.

## Larangan

- Commit file `.env`, kredensial, data pribadi penyewa, foto bukti transfer, atau nomor rekening asli.
- Menjalankan `migrate:fresh`, `db:wipe`, atau perintah destruktif lain di staging/produksi.
- Push langsung ke `dev` atau `main`. Branch task dibuat dari `dev` dan PR diarahkan ke `dev`; `main` hanya menerima PR rilis dari PM.
- Mengubah `docs/PRD.md` tanpa persetujuan PM. Perubahan requirement dibahas dulu, baru dokumen diubah.
- Menambah dependensi Composer/npm baru tanpa disebut dan dijelaskan di PR.
- Menambah fitur yang masuk Non-Goals di PRD: payment gateway otomatis, akses sistem untuk tim logistik, pelacakan GPS, pembayaran DP atau cicilan, dan aplikasi mobile native.
- Mengunci stok saat checkout, atau menulis ke `stock_locks` di luar `StockLockService`.

## Definisi selesai

Sebuah task dianggap selesai bila:

1. Acceptance criteria di PRD terpenuhi dan punya test.
2. Test akses (data penyewa lain → 404/403) ada untuk data baru yang dibuat task ini, dan *concurrency test* ada bila task menyentuh penguncian stok atau penomoran dokumen.
3. Dites manual: halaman penyewa di Chrome Android lebar 360 px, halaman Admin/Owner di layar PC/laptop.
4. `composer ci:check` (Pint, PHPStan, Pest, lint dan tipe frontend) dan `npm run build` lulus.
5. PR sudah di-review satu orang dan di-merge dengan `Closes #<nomor>`, sehingga issue task tertutup otomatis. Jangan mencentang checkbox di `docs/TASKS.md`; itu tugas PM.
