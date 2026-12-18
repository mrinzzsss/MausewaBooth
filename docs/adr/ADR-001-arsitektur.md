# ADR-001: Arsitektur dan Tech Stack MAUSEWABOOTH

- **Status:** Accepted (11 Desember 2026)
- **Tanggal:** 3 Desember 2026
- **Pengambil keputusan:** Tim PPL MAUSEWABOOTH (Agen Mossad)
- **Terkait:** [PPL - Agen Mossad.md](../PPL%20-%20Agen%20Mossad.md) (F01–F06, NFT01–NFT04, NFQ01–NFQ04), [db-schema.md](../db-schema.md), [catatan.md](../catatan.md) (DB-OI-02, DB-OI-03), [PRD.md](../PRD.md) (OI-01, OI-02, OI-03, OI-04, OI-10)

## Konteks

MAUSEWABOOTH adalah sistem penyewaan booth dan backdrop berbasis web untuk satu usaha (MAU SEWA BOOTH). Batasan yang memengaruhi arsitektur:

- Tim 4 mahasiswa Semester 5 dengan waktu pengembangan satu bulan (1–30 Desember 2026, lihat [PRD bagian 11](../PRD.md#11-timeline)), dan kemampuan yang belum tentu seragam.
- Pemesanan serentak tidak boleh menghasilkan *double booking* (NFQ03). Ini risiko teknis terbesar.
- Antarmuka harus responsif untuk HP penyewa dan nyaman di laptop Owner (NFT01).
- Pembayaran lewat transfer manual dengan bukti foto. Tidak ada payment gateway.
- Dokumen yang harus terbit otomatis: invoice dan surat jalan dalam bentuk PDF (F05), serta laporan yang dapat diekspor (F06).
- Pesanan yang tidak dikonfirmasi dalam 1x24 jam harus kedaluwarsa otomatis.
- Satu usaha dan satu pemilik, sehingga tidak ada kebutuhan multi-tenant.
- Biaya hosting harus rendah karena ditanggung usaha kecil.

## Keputusan

### 1. Stack inti

| Lapisan | Pilihan |
| --- | --- |
| Backend | Laravel, arsitektur monolith, PHP 8.3 |
| Frontend | Inertia + React + TypeScript, Tailwind, shadcn/ui, Vite |
| Autentikasi | Laravel Fortify (bawaan starter kit), login dengan email |
| Database | MySQL 8, engine InnoDB, charset utf8mb4 |
| Testing | Pest |
| PDF | `barryvdh/laravel-dompdf` |
| Export laporan | `maatwebsite/excel` |
| Titik awal | Starter kit React resmi Laravel, lalu dipangkas (poin 3) |

Versi pasti ditentukan saat setup proyek dan dicatat di README.

### 2. Penguncian stok anti *double booking*

- Stok **tidak** dikunci saat checkout. Penguncian terjadi saat Admin/Owner menyetujui pesanan (F04), lewat tabel `stock_locks`.
- Rentang yang dikunci adalah `setup_date` sampai `teardown_date` (`DB-OI-03` pilihan B di [catatan.md](../catatan.md)), karena unit masih terpasang di lokasi sampai dibongkar. Harga tetap dihitung dari `start_date` sampai `end_date`.
- Penguncian dilakukan di dalam `DB::transaction()`. Baris `items` yang dipesan dikunci dengan `lockForUpdate()`, diurutkan menurut `id` agar tidak *deadlock*. Setelah itu sisa stok per tanggal dihitung ulang dan baris `stock_locks` disisipkan.
- Baris `items` yang dikunci, bukan baris `stock_locks`, karena tanggal yang belum punya baris kunci tidak bisa dikunci.
- Logika ini berada di satu service (`StockLockService`) dan tidak boleh diduplikasi di controller.

### 3. Pemangkasan starter kit

Dilakukan sekali saat setup, sebelum fitur dikerjakan:

- Matikan two-factor authentication dan verifikasi email untuk MVP.
- Pertahankan registrasi publik, karena penyewa mendaftar sendiri.
- Jangan aktifkan fitur Teams.
- Hapus halaman contoh yang tidak dipakai. Hapus juga referensi route-nya di komponen React, karena Wayfinder membuat build gagal bila ada route yang dirujuk tapi sudah dihapus.
- Terapkan token desain MAUSEWABOOTH sesuai [DESIGN.md](../../DESIGN.md) dan `resources/css/app.css` (default MVP monokrom netral Light & Dark Mode; palet merek di [DESIGN-landing-page.md](../DESIGN-landing-page.md) opsional pasca-MVP).
- Pisahkan layout: layout publik/penyewa (mobile-first) dan layout dashboard untuk Admin/Owner.

### 4. Struktur logika bisnis

- Controller tipis: validasi request (Form Request), panggil service, kembalikan respons Inertia.
- Logika bisnis ditulis di class service: ketersediaan dan penguncian stok, pembuatan pesanan, perhitungan harga, penerbitan invoice dan surat jalan, penomoran dokumen, dan laporan.
- Bila nanti dibutuhkan aplikasi mobile atau integrasi lain, cukup menambah route API yang memanggil service yang sama.

### 5. Keputusan turunan

| Topik | Keputusan | Alasan |
| --- | --- | --- |
| Nilai uang | Bilangan bulat rupiah (BIGINT), tanpa desimal | Menghindari selisih pembulatan float |
| Zona waktu | `Asia/Jakarta`, tanggal sewa dalam WIB | Seluruh operasi di satu zona waktu |
| Peran dan otorisasi | Kolom `users.role` (`tenant`, `admin`), dicek lewat Gate/Policy. Tanpa spatie/laravel-permission | Hanya dua peran tetap. Kode tidak membandingkan string peran langsung, selalu lewat ability bernama |
| Pembayaran | Transfer manual. Penyewa mengunggah bukti, Owner mencocokkan mutasi rekening sebelum menyetujui | Sesuai batasan proyek (tanpa payment gateway) |
| Kedaluwarsa pesanan | Laravel Scheduler (cron) mengubah `pending_confirmation` menjadi `expired` setelah 1x24 jam | Sesuai alur Activity 2. Server wajib mendukung cron |
| Bukti transfer | Disimpan di storage privat, diakses lewat route berotorisasi (hanya Admin/Owner dan pemilik pesanan) | Berisi data keuangan pelanggan |
| Pembuatan PDF | Lewat queue (tabel `jobs`) bila waktu render terasa lambat. Hasil disimpan dan path-nya dicatat | Dokumen terbit otomatis tanpa memblokir persetujuan |
| Nomor dokumen | `MSB-YYMMDD-NNN`, `INV-YYMMDD-NNN`, `SJ-YYMMDD-NNN`, `NNN` urut per hari | Keputusan G-05 di catatan.md |
| Bahasa | Nama kode dalam bahasa Inggris. Teks pengguna dalam bahasa Indonesia di `lang/id` | Konsisten dengan skema database |
| Testing minimum | *Concurrency test* untuk penguncian stok. Unit test untuk perhitungan harga, rentang tanggal, dan ketersediaan | Dua area ini paling berisiko dan paling mahal bila salah (NFQ03) |

## Alternatif yang dipertimbangkan

### Laravel Rust (Laravel versi Rust)

Ditolak untuk MVP. Kebutuhan performa proyek kecil (query ketersediaan 2–3 detik, trafik satu usaha), sedangkan Rust menambah kurva belajar yang curam bagi tim dengan waktu satu bulan. Adapter Inertia untuk Rust belum ditemukan, sehingga frontend React harus menjadi SPA terpisah dengan API, token, dan dua deployment. Ekosistem PDF dan Excel juga lebih terbatas dibanding PHP. Informasi tentang framework ini belum diverifikasi langsung dari dokumentasinya.

### API terpisah + SPA

Ditolak. Menambah pekerjaan auth token, CORS, kontrak API, dan dua deployment tanpa kebutuhan nyata di MVP. Kesiapan untuk API tetap dijaga lewat poin 4.

### Next.js + Supabase

Ditolak. Logika penguncian stok yang harus atomik akan tersebar di database function, dan isolasi data bergantung pada Row Level Security yang belum dikuasai tim. Biaya berbayar dalam dolar menambah beban usaha kecil.

## Konsekuensi

**Positif**

- Auth, peran, validasi, migrasi, dan layout dasar tersedia sejak awal.
- Penguncian stok atomik didukung langsung oleh transaksi dan row locking MySQL.
- Satu repo dan satu deployment, mudah dikelola tim kecil.
- Hosting murah di VPS atau hosting PHP yang mendukung cron.
- Skema database sudah dirancang untuk stack ini.

**Negatif dan risiko**

- Logika penguncian bisa salah pada kondisi balapan (*race condition*). Mitigasi: satu service khusus, `lockForUpdate()`, dan *concurrency test* sebelum rilis.
- Anggota yang lebih kuat di JavaScript perlu beradaptasi ke PHP. Mitigasi: controller tipis, pola CRUD yang seragam, dan pembagian tugas front-end/back-end.
- Kedaluwarsa pesanan bergantung pada cron. Bila cron mati, pesanan tidak kedaluwarsa. Mitigasi: cek cron saat deployment dan sediakan perintah manual.
- Bukti transfer di storage privat bisa hilang bila server rusak. Mitigasi: backup berkala (NFT04).
- Mockup dan landing page saat ini HTML statis dan perlu dipindah ke komponen React.

## Belum diputuskan

- Lokasi hosting staging dan produksi (VPS atau hosting PHP). Vercel tidak cocok untuk Laravel, dan proposal perlu dikoreksi (OI-02 di PRD). **Ditangguhkan/opsional (11 Des 2026):** selama aplikasi dipakai lewat localhost jaringan (LAN), hosting belum diperlukan dan tidak menahan `SETUP-02` (lihat [catatan.md](../catatan.md) K-01).
- Paket PDF dan Excel final, setelah dicek kompatibilitasnya dengan Laravel 13 yang dipakai (`OI-10` di PRD; alternatif `phpoffice/phpspreadsheet` bila `maatwebsite/excel` belum mendukung Laravel 13, lihat [catatan.md](../catatan.md) K-05).
- Penugasan logistik di surat jalan (OI-04 di PRD; asumsi sementara pilihan A: `logistics_crew_id` boleh kosong).
- Kebijakan backup database dan berkas bukti transfer (OI-03 di PRD). **Ditangguhkan/opsional (11 Des 2026)** bersamaan OI-02 selama memakai localhost jaringan (LAN) dan tidak menahan `SETUP-02` (lihat [catatan.md](../catatan.md) K-02).
- Penerapan token desain di kode (`resources/css/app.css`): spesifikasi sistem desain telah ditetapkan di [DESIGN.md](../../DESIGN.md) (default MVP monokrom netral Light & Dark Mode; palet merek "Bold Event" di [DESIGN-landing-page.md](../DESIGN-landing-page.md) opsional pasca-MVP) dan implementasinya dijadwalkan di `SETUP-04` pada [TASKS.md](../TASKS.md).

## Referensi

- [PPL - Agen Mossad.md](../PPL%20-%20Agen%20Mossad.md)
- [db-schema.md](../db-schema.md) dan [catatan.md](../catatan.md)
- [PRD.md](../PRD.md) dan [TASKS.md](../TASKS.md)
- ADR-001 Colab POS sebagai acuan struktur dokumen: `docrefrenceori/adr/ADR-001-arsitektur.md` (hanya bentuk, bukan isi)
