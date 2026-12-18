# MAUSEWABOOTH

Sistem Informasi Manajemen Penyewaan Booth dan Backdrop berbasis web, dengan konsep _self-service_ (B2C) untuk usaha **MAU SEWA BOOTH**. Dikembangkan oleh tim **PPL - MAUSEWABOOTH (Agen Mossad)**, Program Studi Sistem Informasi, Semester 5, Tahun Akademik 2026–2027.

Penyewa mengecek ketersediaan unit lewat kalender, memesan, dan mengunggah bukti transfer sendiri. Admin/Owner memvalidasi pesanan. Setelah disetujui, sistem mengunci stok per tanggal, lalu menerbitkan invoice dan surat jalan secara otomatis.

## Status proyek

Tahap perancangan dokumen sudah selesai dan proyek masuk tahap setup awal (W0). Yang sudah ada: proposal PPL, [PRD](PRD.md) v1.2, rencana task ([TASKS.md](TASKS.md) v1.2), skema database ([db-schema.md](db-schema.md) v1.0, disetujui), [ADR-001](adr/ADR-001-arsitektur.md) dan [ADR-002](adr/ADR-002-file-bersama-per-modul.md) (Accepted), aturan kontribusi ([CONTRIBUTING.md](CONTRIBUTING.md)), aturan untuk AI agent ([AGENTS.md](AGENTS.md)), diagram UML, mockup, prototipe landing page, serta inisialisasi starter kit React resmi Laravel (`SETUP-02`). Pemangkasan starter kit (`SETUP-03`), migrasi 11 tabel (`SETUP-05`), dan modul katalog, pemesanan, pembayaran, validasi, serta laporan **belum diimplementasikan**.

Dokumen perencanaan menjadi acuan kebenaran, dan kode menyusul. Jadwal pengembangan: **1–30 Desember 2026**, code freeze 30 Desember (rincian di [PRD bagian 11](PRD.md#11-timeline) dan [TASKS.md](TASKS.md)).

## Latar belakang

Industri kreatif dan penyelenggaraan _event_ (pameran, pernikahan, bazar) terus berkembang, begitu juga permintaan sewa _booth_ dan _backdrop_. Pada MAU SEWA BOOTH, seluruh operasional ditangani Owner sendirian lewat WhatsApp: tanya stok, pemesanan, pembuatan invoice, sampai penugasan tim logistik.

Pola kerja manual ini menimbulkan lima kendala:

| Kendala                                                      | Dampak                                               |
| ------------------------------------------------------------ | ---------------------------------------------------- |
| Beban kerja terpusat di Owner, respons lambat                | Calon penyewa pindah ke vendor lain                  |
| Risiko _double booking_ karena jadwal dicek manual           | Jadwal bentrok, reputasi usaha turun                 |
| Data pelanggan, bukti transfer, dan tagihan tercecer di chat | Sulit dilacak, waktu habis untuk administrasi        |
| Invoice dan surat jalan manual rawan salah ketik             | Selisih pencatatan pembayaran dengan mutasi rekening |
| Rekap laporan keuangan dikumpulkan satu per satu             | Evaluasi bisnis bias dan tidak berbasis data         |

MAUSEWABOOTH dibuat untuk mengatasi kendala itu. Uraian lengkap ada di [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md).

## Tujuan

1. Platform pemesanan mandiri 24/7: penyewa melihat katalog, mengecek stok, dan memesan tanpa chat dengan Owner.
2. Nol _double booking_ lewat kalender dan inventaris _real-time_ yang mengunci unit pada tanggal terpilih.
3. Otomatisasi invoice digital dan surat jalan/surat tugas untuk tim logistik.
4. _Dashboard_ back-end untuk memantau pesanan dan mengekspor laporan pendapatan berkala.

## Pengguna

| Pengguna                      | Cakupan                                                                                                                                                                                                             |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Penyewa (B2C), peran `tenant` | Panitia event kampus dan sekolah, EO/WO, UMKM/tenant bazar, instansi swasta dan pemerintah. Mendaftar sendiri, melihat katalog, memesan, membayar, membatalkan pesanan yang belum dikonfirmasi, dan melacak status. |
| Admin / Owner, peran `admin`  | Mengelola inventaris, memvalidasi pesanan dan pembayaran (setujui/tolak dengan alasan), mencetak dokumen, dan memantau laporan keuangan. Akun dibuat lewat seeder, bukan registrasi publik.                         |
| Tim Logistik                  | Pihak eksternal **tanpa akun**. Hanya menerima surat jalan (cetak/PDF) dari Owner.                                                                                                                                  |

## Fitur MVP

Kode fitur mengikuti proposal (F01–F06).

| ID  | Fitur                                                                  | Prioritas |
| --- | ---------------------------------------------------------------------- | --------- |
| F01 | Katalog dan pengecekan ketersediaan lewat kalender _real-time_         | Wajib     |
| F02 | Pemesanan dan unggah bukti transfer. Status awal "Menunggu Konfirmasi" | Wajib     |
| F03 | Manajemen inventaris (tambah, ubah, nonaktifkan barang)                | Wajib     |
| F04 | Validasi pesanan dan pembayaran. Saat disetujui, tanggal terkunci      | Wajib     |
| F05 | Invoice digital dan surat jalan otomatis (PDF/cetak)                   | Wajib     |
| F06 | _Dashboard_ dan laporan keuangan (PDF/Excel)                           | Menengah  |

Termasuk juga pengaturan akses berbasis peran (RBAC) antara Penyewa dan Admin/Owner.

**Di luar cakupan** (daftar penuh di bagian batasan proyek pada proposal):

- _Payment gateway_ otomatis. Pembayaran lewat transfer bank manual, diverifikasi Owner.
- Akses sistem untuk tim logistik.
- Pelacakan pengiriman langsung (_live GPS tracking_).

## Alur singkat

1. Penyewa memilih booth, mengecek tanggal, mengisi data acara, lalu membayar lunas via transfer dan mengunggah bukti.
2. Pesanan berstatus `pending_confirmation`. Bila tidak dikonfirmasi dalam 1x24 jam, pesanan menjadi `expired` otomatis.
3. Admin/Owner mencocokkan mutasi rekening, lalu menyetujui atau menolak (alasan wajib diisi).
4. Saat `approved`, stok terkunci per tanggal, dan invoice serta surat jalan terbit otomatis.
5. Owner menyerahkan surat jalan ke tim logistik. Setelah teardown dilaporkan, pesanan menjadi `completed`.

## Kebutuhan non-fungsional

| ID          | Target                                                                                                                                           |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| NFT01–NFT04 | Responsif (mobile-friendly), lintas OS dan peramban modern, di-host di cloud agar bisa diakses 24/7, dengan backup berkala yang dapat dipulihkan |
| NFQ01       | Kueri ketersediaan stok merespons maksimal 2–3 detik                                                                                             |
| NFQ02       | Dashboard dilindungi autentikasi, kata sandi di-_hash_                                                                                           |
| NFQ03       | Pemesanan serentak dikendalikan atomik, sehingga _double booking_ mustahil                                                                       |
| NFQ04       | Dari memilih booth sampai unggah bukti bayar maksimal 5 langkah                                                                                  |

## Indikator keberhasilan

- 100% proses cek stok dan _checkout_ selesai tanpa chat dengan Owner (diukur lewat UAT).
- 0 insiden bentrok jadwal (diukur lewat _black-box_ dan _concurrency testing_).
- Invoice dan surat jalan terbit seketika setelah pesanan dikonfirmasi.
- 100% kesesuaian data dashboard dengan data transaksi di database.

## Tech stack

Alasan setiap pilihan, alternatif yang ditolak, dan risikonya ada di [ADR-001](adr/ADR-001-arsitektur.md).

| Lapisan            | Pilihan                                                                                                                                      |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Backend            | Laravel 13 (monolith), PHP 8.3+                                                                                                              |
| Frontend           | Inertia 3 + React 19 + TypeScript 5.7, Tailwind CSS 4, shadcn/ui, Wayfinder                                                                  |
| Autentikasi        | Laravel Fortify 1.45 (login email, registrasi publik untuk penyewa)                                                                          |
| Otorisasi          | Kolom `users.role` (`tenant`, `admin`) + Gate/Policy                                                                                         |
| Database           | MySQL 8 (InnoDB, utf8mb4)                                                                                                                    |
| Testing & kualitas | Pest 4, Laravel Pint, Larastan (PHPStan)                                                                                                     |
| PDF                | `barryvdh/laravel-dompdf` (invoice dan surat jalan; konfirmasi final di K-05)                                                                |
| Export laporan     | `maatwebsite/excel` (alternatif `phpoffice/phpspreadsheet` bila belum mendukung Laravel 13; lihat K-05)                                      |
| Build              | Vite+ (`vp`)                                                                                                                                 |
| Zona waktu         | `Asia/Jakarta`                                                                                                                               |
| Deployment         | Localhost jaringan (LAN) untuk kebutuhan saat ini; opsi VPS atau hosting PHP ber-cron bila nanti dipindah (K-01 di [catatan.md](catatan.md)) |

Ringkasan pola arsitektur:

- Satu repo, satu deployment, tanpa API terpisah. React hanya lapisan tampilan lewat Inertia.
- Controller tipis. Logika bisnis ada di class service.
- Penguncian stok memakai DB transaction dan `lockForUpdate()` pada rentang `setup_date`–`teardown_date`.
- Scheduler Laravel (cron) menandai pesanan `expired` setelah 1x24 jam.
- Bukti transfer disimpan di storage privat.

## Memulai

Prasyarat: PHP 8.3+, Composer, Node 22+, dan MySQL 8. Starter kit React resmi Laravel sudah terpasang (`SETUP-02`); langkah setup dan implementasi rinci ada di `SETUP-01` sampai `SETUP-10` di [TASKS.md](TASKS.md):

1. Jalankan `composer setup` (install dependensi, salin `.env`, generate key, migrasi, `npm install`, dan build) lalu pastikan `.env` mengarah ke MySQL 8 (`DB_CONNECTION=mysql`, `DB_DATABASE=mausewabooth`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`).
2. Pangkas starter kit sesuai poin 3 di [ADR-001](adr/ADR-001-arsitektur.md) (`SETUP-03`): matikan 2FA, passkeys, dan verifikasi email, hapus halaman contoh, pertahankan registrasi untuk penyewa.
3. Buat migrasi sesuai [db-schema.md](db-schema.md) v1.0 (`SETUP-05`), lalu seeder untuk akun Admin/Owner dan data barang awal (`SETUP-06`).
4. Pindahkan [mockup](../mockup/) dan [landing page](../landing-page/) ke halaman Inertia + komponen React (`SETUP-04` dan modul terkait).

Perintah yang sering dipakai (selengkapnya di [AGENTS.md](AGENTS.md)):

```bash
composer setup             # setup awal lokal sekaligus
composer run dev           # server, queue, dan Vite sekaligus
composer ci:check          # cek lint/tipe frontend, Pint, PHPStan, dan Pest sekaligus
php artisan test           # test Pest
php artisan migrate        # migrasi (tambahkan --seed bila seeder sudah ada)
php artisan schedule:work  # scheduler (pesanan kedaluwarsa) di lokal
npm run build              # build produksi; harus lulus sebelum PR
```

Aplikasi lokal tersedia di <http://localhost:8000>.

## Struktur folder (rencana)

Sebagian folder baru dibuat ketika fitur yang membutuhkannya dikerjakan.

```
app/
  Enums/                 # Role, OrderStatus, PaymentStatus
  Http/Controllers/      # per modul: Auth/, Catalog/, Order/, Admin/, Report/
  Http/Requests/         # Form Request per aksi
  Http/Resources/        # API Resource untuk memfilter data ke Inertia
  Models/
  Services/              # OrderService, StockLockService, DocumentNumberService,
                         # DocumentService, ReportService
  Policies/
routes/
  <modul>.php            # satu file route per modul
resources/js/
  pages/                 # halaman Inertia, satu folder per modul
  components/ui/         # komponen shadcn/ui yang dipakai
  layouts/               # layout penyewa (mobile-first) dan layout dashboard admin
  lib/                   # format rupiah, helper tanggal
resources/views/pdf/     # template invoice dan surat jalan
tests/
  Feature/               # alur pemesanan, penguncian stok, hak akses
  Unit/                  # perhitungan harga dan rentang tanggal
docs/
```

Teks untuk pengguna ditulis dalam bahasa Indonesia di `lang/id`, tidak di-hardcode. Nama kode (class, method, variabel, tabel, kolom) ditulis dalam bahasa Inggris.

### Urutan pengerjaan yang disarankan

Tanggal mengikuti [PRD bagian 11](PRD.md#11-timeline); task per langkah ada di [TASKS.md](TASKS.md).

| #   | Langkah                                                                                                       | Tanggal   |
| --- | ------------------------------------------------------------------------------------------------------------- | --------- |
| 1   | Setup proyek, auth, dan peran                                                                                 | 4–5 Des   |
| 2   | Manajemen barang dan katalog (F03, F01)                                                                       | 6–7 Des   |
| 3   | Kalender stok dan penguncian tanggal (F01, F04). Bagian paling berisiko, jadi dikerjakan dan diuji lebih awal | 8–14 Des  |
| 4   | Pemesanan dan unggah bukti transfer (F02)                                                                     | 15–17 Des |
| 5   | Validasi pesanan, invoice, dan surat jalan (F04, F05)                                                         | 18–22 Des |
| 6   | Dashboard dan laporan (F06)                                                                                   | 23–25 Des |
| 7   | Pengujian, perbaikan, dan laporan akhir                                                                       | 26–30 Des |

## Database

Tabel yang direncanakan, kolom, tipe, index, dan relasinya ada di [db-schema.md](db-schema.md). Total 11 tabel aplikasi: `users`, `categories`, `items`, `orders`, `order_items`, `stock_locks`, `payments`, `invoices`, `logistics_crews`, `delivery_notes`, dan `financial_reports`.

Catatan penting:

- Uang disimpan sebagai BIGINT rupiah utuh, tanpa desimal.
- Status dan peran disimpan sebagai VARCHAR yang dipetakan ke PHP backed enum.
- Pesanan dan pembayaran tidak pernah dihapus. Pembatalan, penolakan, dan kedaluwarsa dicatat sebagai status.
- Nomor dokumen: `MSB-YYMMDD-NNN` (pesanan), `INV-YYMMDD-NNN` (invoice), `SJ-YYMMDD-NNN` (surat jalan).
- Zona waktu aplikasi `Asia/Jakarta`; tanggal sewa dalam WIB.

## Dokumentasi

| Dokumen                                                | Isi                                                                                                                                                                                       |
| ------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md)     | Proposal PPL: latar belakang, ruang lingkup, kebutuhan, risiko, timeline                                                                                                                  |
| [PRD.md](PRD.md)                                       | Requirement ber-ID (FR, NFR, BR), acceptance criteria, edge case, open issue, timeline                                                                                                    |
| [TASKS.md](TASKS.md)                                   | Task per ID, workstream, dependensi, kontrak antar workstream                                                                                                                             |
| [db-schema.md](db-schema.md)                           | Tabel, kolom, tipe, index, relasi                                                                                                                                                         |
| [catatan.md](catatan.md)                               | Keputusan, asumsi, dan pertanyaan terbuka perancangan                                                                                                                                     |
| [adr/](adr/)                                           | Keputusan arsitektur dan alasannya ([ADR-001](adr/ADR-001-arsitektur.md): tech stack & penguncian stok; [ADR-002](adr/ADR-002-file-bersama-per-modul.md): isolasi file bersama per modul) |
| [CONTRIBUTING.md](CONTRIBUTING.md)                     | Alur Git, branch, commit, PR, review, konflik                                                                                                                                             |
| [AGENTS.md](AGENTS.md)                                 | Aturan wajib untuk AI coding agent dan anggota tim                                                                                                                                        |
| [LARAVEL-UNTUK-NEXTJS.md](LARAVEL-UNTUK-NEXTJS.md)     | Pola fitur CRUD dan padanan konsep Next.js untuk anggota yang baru di Laravel                                                                                                             |
| [../DESIGN.md](../DESIGN.md)                           | Sistem desain: token warna (Light & Dark Mode), tipografi, radius, varian komponen `shadcn/ui`, dan aturan layout                                                                         |
| [DESIGN-landing-page.md](DESIGN-landing-page.md)       | Rancangan struktur landing page, wireframe, dan opsi palet merek pasca-MVP                                                                                                                |
| [PANDUAN-ISSUE-DAN-PR.md](PANDUAN-ISSUE-DAN-PR.md)     | Peta folder `docs/` dan langkah mengerjakan issue sampai PR ter-merge                                                                                                                     |
| [PANDUAN-BUAT-ISSUE-CLI.md](PANDUAN-BUAT-ISSUE-CLI.md) | Cara membuat label, milestone, Open Issue (`OI-xx`), task, dan bug di GitHub lewat `gh` CLI                                                                                               |
| [PANDUAN-AGENT-DOKUMEN.md](PANDUAN-AGENT-DOKUMEN.md)   | Aturan agent untuk meneruskan penyusunan dokumen                                                                                                                                          |

Dokumen lain di luar folder ini:

| Folder             | Isi                                                      |
| ------------------ | -------------------------------------------------------- |
| `../umlppl/`       | Diagram UML (activity dan lainnya) dalam format PlantUML |
| `../mockup/`       | Mockup 16 layar, dari login sampai laporan keuangan      |
| `../wireframe/`    | Wireframe                                                |
| `../landing-page/` | Prototipe landing page dan katalog (HTML/CSS/JS)         |

## Tim dan jadwal

Pengembangan MVP berjalan **1–30 Desember 2026**: analisis dan perancangan (1–3 Des), setup (4–5 Des), implementasi per modul (6–25 Des), pengujian (_black-box_, _concurrency_, UAT) pada 26–28 Des, lalu perbaikan, laporan akhir, dan code freeze pada 29–30 Des. Proposal menyebut 4 bulan; PRD memakai jadwal Desember (OI-12).

| Peran kerja                      | Anggota          |
| -------------------------------- | ---------------- |
| Analisis dan front-end           | Hafizh, Reivaldo |
| Desain, basis data, dan back-end | Tegar, Joel      |
| Pengujian dan laporan            | Semua anggota    |

Pembagian task di [TASKS.md](TASKS.md) memakai dua workstream (W1 dan W2) di samping setup bersama (W0). Penanggung jawab per task diisi di GitHub Issues/Projects.

## Kontribusi

Alur kerja lengkap (issue, branch, commit, PR, review, konflik) ada di [CONTRIBUTING.md](CONTRIBUTING.md); aturan menulis kode ada di [AGENTS.md](AGENTS.md). Ringkasannya:

- Ambil satu task dari [TASKS.md](TASKS.md) lewat GitHub Issues, buat branch dari `dev`, lalu buka PR ke `dev`. Issue dibuat dari `TASKS.md` lewat `node scripts/create-issues.mjs`.
- Perubahan skema mengupdate [db-schema.md](db-schema.md) di perubahan yang sama, termasuk baris di bagian "Riwayat Perubahan".
- Keputusan teknis baru dicatat sebagai ADR di [adr/](adr/), dan pertanyaan terbuka di [catatan.md](catatan.md).
- Fitur penguncian stok wajib punya _concurrency test_.
- Perilaku yang tidak tertulis di proposal atau dokumen ini jangan ditebak. Tanyakan ke tim atau catat sebagai pertanyaan terbuka.
- Jangan commit `.env` atau kredensial apa pun.

## Lisensi

Belum ditentukan. Hak cipta tim PPL MAUSEWABOOTH.
