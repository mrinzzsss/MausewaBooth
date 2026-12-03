# MAUSEWABOOTH

Sistem Informasi Manajemen Penyewaan Booth dan Backdrop berbasis web, dengan konsep *self-service* (B2C) untuk usaha **MAU SEWA BOOTH**. Dikembangkan oleh tim **PPL - MAUSEWABOOTH (Agen Mossad)**, Program Studi Sistem Informasi, Semester 5, Tahun Akademik 2026–2027.

Penyewa mengecek ketersediaan unit lewat kalender, memesan, dan mengunggah bukti transfer sendiri. Admin/Owner memvalidasi pesanan. Setelah disetujui, sistem mengunci stok per tanggal, lalu menerbitkan invoice dan surat jalan secara otomatis.

## Status proyek

Proyek masih di tahap perancangan. Yang sudah ada: proposal PPL, skema database ([db-schema.md](db-schema.md)), [ADR-001](adr/ADR-001-arsitektur.md), diagram UML, mockup, dan prototipe landing page. Kode aplikasi Laravel **belum dibuat**, dan modul katalog, pemesanan, pembayaran, serta laporan belum diimplementasikan.

Dokumen perencanaan menjadi acuan kebenaran, dan kode menyusul.

## Latar belakang

Industri kreatif dan penyelenggaraan *event* (pameran, pernikahan, bazar) terus berkembang, begitu juga permintaan sewa *booth* dan *backdrop*. Pada MAU SEWA BOOTH, seluruh operasional ditangani Owner sendirian lewat WhatsApp: tanya stok, pemesanan, pembuatan invoice, sampai penugasan tim logistik.

Pola kerja manual ini menimbulkan lima kendala:

| Kendala | Dampak |
| --- | --- |
| Beban kerja terpusat di Owner, respons lambat | Calon penyewa pindah ke vendor lain |
| Risiko *double booking* karena jadwal dicek manual | Jadwal bentrok, reputasi usaha turun |
| Data pelanggan, bukti transfer, dan tagihan tercecer di chat | Sulit dilacak, waktu habis untuk administrasi |
| Invoice dan surat jalan manual rawan salah ketik | Selisih pencatatan DP/pelunasan dengan mutasi rekening |
| Rekap laporan keuangan dikumpulkan satu per satu | Evaluasi bisnis bias dan tidak berbasis data |

MAUSEWABOOTH dibuat untuk mengatasi kendala itu. Uraian lengkap ada di [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md).

## Tujuan

1. Platform pemesanan mandiri 24/7: penyewa melihat katalog, mengecek stok, dan memesan tanpa chat dengan Owner.
2. Nol *double booking* lewat kalender dan inventaris *real-time* yang mengunci unit pada tanggal terpilih.
3. Otomatisasi invoice digital dan surat jalan/surat tugas untuk tim logistik.
4. *Dashboard* back-end untuk memantau pesanan dan mengekspor laporan pendapatan berkala.

## Pengguna

| Pengguna | Cakupan |
| --- | --- |
| Penyewa (B2C), peran `tenant` | Panitia event kampus dan sekolah, EO/WO, UMKM/tenant bazar, instansi swasta dan pemerintah. Mendaftar sendiri, melihat katalog, memesan, membayar, membatalkan pesanan yang belum dikonfirmasi, dan melacak status. |
| Admin / Owner, peran `admin` | Mengelola inventaris, memvalidasi pesanan dan pembayaran (setujui/tolak dengan alasan), mencetak dokumen, dan memantau laporan keuangan. Akun dibuat lewat seeder, bukan registrasi publik. |
| Tim Logistik | Pihak eksternal **tanpa akun**. Hanya menerima surat jalan (cetak/PDF) dari Owner. |

## Fitur MVP

Kode fitur mengikuti proposal (F01–F06).

| ID | Fitur | Prioritas |
| --- | --- | --- |
| F01 | Katalog dan pengecekan ketersediaan lewat kalender *real-time* | Wajib |
| F02 | Pemesanan dan unggah bukti transfer. Status awal "Menunggu Konfirmasi" | Wajib |
| F03 | Manajemen inventaris (tambah, ubah, nonaktifkan barang) | Wajib |
| F04 | Validasi pesanan dan pembayaran. Saat disetujui, tanggal terkunci | Wajib |
| F05 | Invoice digital dan surat jalan otomatis (PDF/cetak) | Wajib |
| F06 | *Dashboard* dan laporan keuangan (PDF/Excel) | Menengah |

Termasuk juga pengaturan akses berbasis peran (RBAC) antara Penyewa dan Admin/Owner.

**Di luar cakupan** (daftar penuh di bagian batasan proyek pada proposal):

- *Payment gateway* otomatis. Pembayaran lewat transfer bank manual, diverifikasi Owner.
- Akses sistem untuk tim logistik.
- Pelacakan pengiriman langsung (*live GPS tracking*).

## Alur singkat

1. Penyewa memilih booth, mengecek tanggal, mengisi data acara, lalu membayar lunas via transfer dan mengunggah bukti.
2. Pesanan berstatus `pending_confirmation`. Bila tidak dikonfirmasi dalam 1x24 jam, pesanan menjadi `expired` otomatis.
3. Admin/Owner mencocokkan mutasi rekening, lalu menyetujui atau menolak (alasan wajib diisi).
4. Saat `approved`, stok terkunci per tanggal, dan invoice serta surat jalan terbit otomatis.
5. Owner menyerahkan surat jalan ke tim logistik. Setelah teardown dilaporkan, pesanan menjadi `completed`.

## Kebutuhan non-fungsional

| ID | Target |
| --- | --- |
| NFT01–NFT04 | Responsif (mobile-friendly), lintas OS dan peramban modern, di-host di cloud agar bisa diakses 24/7, dengan backup berkala yang dapat dipulihkan |
| NFQ01 | Kueri ketersediaan stok merespons maksimal 2–3 detik |
| NFQ02 | Dashboard dilindungi autentikasi, kata sandi di-*hash* |
| NFQ03 | Pemesanan serentak dikendalikan atomik, sehingga *double booking* mustahil |
| NFQ04 | Dari memilih booth sampai unggah bukti bayar maksimal 5 langkah |

## Indikator keberhasilan

- 100% proses cek stok dan *checkout* selesai tanpa chat dengan Owner (diukur lewat UAT).
- 0 insiden bentrok jadwal (diukur lewat *black-box* dan *concurrency testing*).
- Invoice dan surat jalan terbit seketika setelah pesanan dikonfirmasi.
- 100% kesesuaian data dashboard dengan data transaksi di database.

## Tech stack

Alasan setiap pilihan, alternatif yang ditolak, dan risikonya ada di [ADR-001](adr/ADR-001-arsitektur.md).

| Lapisan | Pilihan |
| --- | --- |
| Backend | Laravel (monolith), PHP 8.3 |
| Frontend | Inertia + React + TypeScript, Tailwind, shadcn/ui |
| Autentikasi | Laravel Fortify (login email, registrasi publik untuk penyewa) |
| Otorisasi | Kolom `users.role` (`tenant`, `admin`) + Gate/Policy |
| Database | MySQL 8 (InnoDB, utf8mb4) |
| Testing | Pest |
| PDF | `barryvdh/laravel-dompdf` (invoice dan surat jalan) |
| Export laporan | `maatwebsite/excel` (dipastikan kompatibel saat task laporan dikerjakan) |
| Build | Vite |
| Zona waktu | `Asia/Jakarta` |
| Deployment | VPS atau hosting PHP yang mendukung cron. Vercel kurang cocok untuk Laravel |

Ringkasan pola arsitektur:

- Satu repo, satu deployment, tanpa API terpisah. React hanya lapisan tampilan lewat Inertia.
- Controller tipis. Logika bisnis ada di class service.
- Penguncian stok memakai DB transaction dan `lockForUpdate()` pada rentang `setup_date`–`teardown_date`.
- Scheduler Laravel (cron) menandai pesanan `expired` setelah 1x24 jam.
- Bukti transfer disimpan di storage privat.

## Memulai

Prasyarat: PHP 8.3+, Composer, Node 22+, dan MySQL 8. Repo aplikasi belum dibuat. Langkah awalnya:

1. Buat proyek dari starter kit React resmi Laravel.
2. Atur `.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=mausewabooth`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`.
3. Pangkas starter kit sesuai poin 3 di [ADR-001](adr/ADR-001-arsitektur.md): matikan 2FA dan verifikasi email, hapus halaman contoh, pertahankan registrasi untuk penyewa.
4. Buat migrasi sesuai [db-schema.md](db-schema.md), lalu seeder untuk akun Admin/Owner dan data barang awal.
5. Pindahkan [mockup](../mockup/) dan [landing page](../landing-page/) ke halaman Inertia + komponen React.

Perintah yang akan sering dipakai setelah proyek dibuat (mengikuti starter kit Laravel, dicek ulang saat setup):

```bash
composer run dev           # server, queue, dan Vite sekaligus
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
  Enums/                 # Role, OrderStatus
  Http/Controllers/      # per modul: Catalog/, Order/, Admin/, Report/
  Http/Requests/         # Form Request per aksi
  Models/
  Services/              # OrderService, StockLockService, DocumentService, ReportService
  Policies/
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

1. Setup proyek, auth, dan peran.
2. Manajemen barang dan katalog (F03, F01).
3. Kalender stok dan penguncian tanggal (F01, F04). Ini bagian paling berisiko, jadi dikerjakan dan diuji lebih awal.
4. Pemesanan dan unggah bukti transfer (F02).
5. Validasi pesanan, invoice, dan surat jalan (F04, F05).
6. Dashboard dan laporan (F06).

## Database

Tabel yang direncanakan, kolom, tipe, index, dan relasinya ada di [db-schema.md](db-schema.md). Total 11 tabel aplikasi: `users`, `categories`, `items`, `orders`, `order_items`, `stock_locks`, `payments`, `invoices`, `logistics_crews`, `delivery_notes`, dan `financial_reports`.

Catatan penting:

- Uang disimpan sebagai BIGINT rupiah utuh, tanpa desimal.
- Status dan peran disimpan sebagai VARCHAR yang dipetakan ke PHP backed enum.
- Pesanan dan pembayaran tidak pernah dihapus. Pembatalan, penolakan, dan kedaluwarsa dicatat sebagai status.
- Nomor dokumen: `MSB-YYMMDD-NNN` (pesanan), `INV-YYMMDD-NNN` (invoice), `SJ-YYMMDD-NNN` (surat jalan).
- Zona waktu aplikasi `Asia/Jakarta`; tanggal sewa dalam WIB.

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [PPL - Agen Mossad.md](PPL%20-%20Agen%20Mossad.md) | Proposal PPL: latar belakang, ruang lingkup, kebutuhan, risiko, timeline |
| [db-schema.md](db-schema.md) | Tabel, kolom, tipe, index, relasi |
| [catatan.md](catatan.md) | Keputusan, asumsi, dan pertanyaan terbuka perancangan database |
| [adr/](adr/) | Keputusan arsitektur dan alasannya ([ADR-001](adr/ADR-001-arsitektur.md): tech stack, penguncian stok, alternatif yang ditolak) |
| [DESIGN-landing-page.md](DESIGN-landing-page.md) | Desain landing page |

Dokumen lain di luar folder ini:

| Folder | Isi |
| --- | --- |
| `../umlppl/` | Diagram UML (activity dan lainnya) dalam format PlantUML |
| `../mockup/` | Mockup 16 layar, dari login sampai laporan keuangan |
| `../wireframe/` | Wireframe |
| `../landing-page/` | Prototipe landing page dan katalog (HTML/CSS/JS) |

## Tim dan jadwal

Pengerjaan 4 bulan: analisis kebutuhan, perancangan (UML, ERD, UI/UX), implementasi, pengujian (*black-box*, *concurrency*, UAT), lalu laporan akhir.

| Peran kerja | Anggota |
| --- | --- |
| Analisis dan front-end | Hafizh, Reivaldo |
| Desain, basis data, dan back-end | Tegar, Joel |
| Pengujian dan laporan | Semua anggota |

## Kontribusi

- Perubahan skema mengupdate [db-schema.md](db-schema.md) di perubahan yang sama, termasuk baris di bagian "Riwayat Perubahan".
- Keputusan teknis baru dicatat sebagai ADR di [adr/](adr/), dan pertanyaan terbuka di [catatan.md](catatan.md).
- Fitur penguncian stok wajib punya *concurrency test*.
- Perilaku yang tidak tertulis di proposal atau dokumen ini jangan ditebak. Tanyakan ke tim atau catat sebagai pertanyaan terbuka.
- Jangan commit `.env` atau kredensial apa pun.

## Lisensi

Belum ditentukan. Hak cipta tim PPL MAUSEWABOOTH.
