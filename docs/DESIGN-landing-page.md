# Rancangan Desain Landing Page MAUSEWABOOTH

> Status: **Draft v1**. Warna belum ditentukan (lihat bagian 2).
> Referensi: PPL - Agen Mossad.md, serta analisis Kreasi Ukasah dan Seventent.

## 1. Tujuan & Prinsip

- **Tujuan utama:** pengunjung mengecek stok dan memesan sendiri tanpa chat WhatsApp (F01, F02).
- **Pengguna:** panitia kampus/sekolah, EO/WO, UMKM/tenant bazar, instansi.
- **Prinsip:**
  1. Mobile-first (NFT01), karena mayoritas penyewa memakai smartphone.
  2. Satu CTA utama di setiap layar: **Cek Ketersediaan**.
  3. Pemesanan selesai maksimal 5 langkah (NFQ04).
  4. Cek stok merespons maksimal 2-3 detik (NFQ01), dengan *skeleton loading*.
  5. WhatsApp hanya jadi CTA sekunder.
- **Produk:** booth dan backdrop saja (sesuai scope PPL).

## 2. Palet Warna (TERPILIH: Opsi A - Bold Event)

Final: Primary `#F97316`, Accent/teks gelap `#1E1B4B`, Background `#FFFBF5`, Surface `#FFFFFF`. Opsi lain di bawah hanya sebagai arsip.

Peran warna yang dibutuhkan: Primary, Secondary/Accent, Background, Surface, Text, serta Success (tersedia), Danger (penuh) dan Warning (sisa sedikit) untuk kalender.

| Opsi | Karakter | Primary | Accent | Background |
|---|---|---|---|---|
| A. Bold Event | Energik, kreatif | Oranye `#F97316` | Navy `#1E1B4B` | Putih hangat `#FFFBF5` |
| B. Modern Trust | Profesional, bersih | Biru `#2563EB` | Kuning `#FACC15` | Abu muda `#F8FAFC` |
| C. Fresh Creative | Fun, UMKM-friendly | Teal `#0D9488` | Coral `#FB7185` | Putih `#FFFFFF` |
| D. Premium Dark | Eksklusif, wedding/korporat | Emas `#D4A017` | Hitam `#111827` | Off-white `#FAFAF9` |

Warna status kalender (di semua opsi): tersedia hijau `#16A34A`, sisa sedikit kuning `#F59E0B`, penuh merah `#DC2626`, dan dipilih memakai warna Primary.

## 3. Tipografi & Komponen

- **Heading:** Poppins atau Plus Jakarta Sans (bold). **Body:** Inter. Skala: H1 40/28px (desktop/mobile), H2 32/24, body 16.
- **Grid:** container 1200px, 12 kolom desktop, 4 kolom mobile, jarak 8px.
- **Tombol:** radius 12px. Primary solid, Secondary outline, tinggi minimal 44px.
- **Kartu:** radius 16px, bayangan lembut, foto rasio 4:3.
- **Ikon:** Lucide atau Phosphor.
- **Breakpoint:** 640 / 768 / 1024 / 1280.

### 3.1 Aturan Viewport & Responsif Mobile

1. **Lebar Standar Desain Mobile: 360 px**
   - "Setiap halaman harus nyaman digunakan pada lebar minimal 360 px tanpa scroll horizontal."
   - **Target Pengujian:** Wajib lulus uji manual di Chrome Android dengan lebar viewport 360 px.

2. **Konfigurasi Viewport & Breakpoint (DESIGN.md)**
   - `min-width: 360px` (batas terkecil yang didukung secara resmi).
   - `mobile-breakpoint: 768px` (di bawah 768px adalah mode mobile, ≥ 768px adalah tablet/desktop).
   - Komponen visual hero menggunakan format satu kesatuan kartu utuh (Unified Product Card, radius 16px, foto rasio 4:3) sesuai Bagian 3, bukan elemen floating stat mengambang yang menutupi teks atau meluber keluar batas kontainer di layar 360 px.

## 4. Struktur Halaman (Wireframe Teks)

### 4.1 Navbar (sticky)
`[Logo]  Katalog | Cara Sewa | Portofolio | FAQ     [Cek Ketersediaan]`
- **Desktop (≥ 768px):** Logo di kiri, menu navigasi di tengah, tombol CTA `[Cek Ketersediaan]` di kanan. Tombol ganti palet warna diakses melalui Floating Action Button di kanan bawah agar navbar tetap bersih dan minimalis.
- **Mobile (< 768px):** Header atas hanya menampilkan `[Logo]` dan tombol hamburger `[ ☰ ]`. Tombol CTA `[Cek Ketersediaan]` otomatis berpindah ke dalam **Sidebar Drawer (Off-Canvas)** agar header tidak padat/overflow di layar minimal 360 px.

#### 4.1.1 Aturan Ergonomi & Efisiensi Viewport Navbar
1. **Tinggi Navbar Ramping (Slim Sticky Header):**
   - Tinggi sticky navbar dibatasi maksimal **56–60 px** pada desktop dan **52–56 px** pada mobile (tidak boleh 70+ px) agar hemat ruang vertikal dan tidak menyita area pandang saat menempel di atas layar.
2. **Batas Konsumsi Viewport Vertikal:**
   - Total tinggi sticky header tidak boleh memakan lebih dari **8%** tinggi layar pada resolusi laptop standar (768 px).
3. **Dimensi Komponen Kompak:**
   - Ikon logo dibatasi **30–32 px** dan ukuran teks logo **18–19 px**.
   - Tombol aksi header (CTA & Palet Warna) menggunakan varian ringkas (*height* **36–38 px**) dengan padding proporsional.

### 4.2 Hero
```
 H1: Sewa Booth & Backdrop, Cek Stok & Pesan Online 24/7
 Sub: Tanpa chat berulang. Pilih tanggal, booking, invoice terbit otomatis.
 [Cek Ketersediaan]  [Chat WhatsApp]
 ┌ Quick check: [Tanggal acara] [Jenis unit] [Cari] ┐
 Visual: foto booth nyata / mockup
```
Kotak *quick check* di hero langsung membawa ke kalender (F01).

### 4.3 Trust Bar
Empat angka (jumlah event, unit tersedia, kota, rating), dan baris "Dipercaya: Kampus - EO/WO - UMKM - Instansi".

### 4.4 Katalog Produk
Grid 3 kolom (mobile 1). Kartu: foto, nama, ukuran, harga per hari, badge status, tombol **Cek Tanggal**. Filter: Booth / Backdrop dan ukuran. Data dari F03.

### 4.5 Kalender Ketersediaan Real-Time (pembeda utama)
- Kalender bulanan per unit, warna status sesuai bagian 2.
- Pilih rentang tanggal lalu tampil ringkasan harga lalu tombol **Pesan Sekarang**.
- Tanggal yang sudah dikunci tidak bisa diklik (mencegah double booking).

#### 4.5.1 Aturan Ergonomi & Batas Ruang Kalender (Single-Viewport Interaction)
1. **Prinsip Satu Layar Penuh (Single-Viewport Interaction):**
   - Seluruh alur kerja kalender—mulai dari dropdown unit, kisi tanggal 1–31, ringkasan harga, hingga tombol CTA **"Pesan Sekarang"**—wajib terlihat utuh dalam satu layar (*above the fold*) pada resolusi desktop standar (1366×768 px hingga 1920×1080 px pada zoom 100%) tanpa mengharuskan pengguna melakukan scroll ke bawah.
2. **Dimensi Kompak Sel Kalender (Compact Cell Height):**
   - Dilarang menggunakan sel bujur sangkar besar (`aspect-ratio: 1`).
   - Tinggi sel tanggal dibatasi maksimal **44–52 px** di desktop (font tanggal 13–14px, keterangan stok 10–11px).
   - Total tinggi kisi kalender (5–6 baris) maksimal **240–270 px**.
3. **Kontrol Sebaris Terpadu (Inline Toolbar & Legend):**
   - Dropdown pilihan unit dan navigasi bulan (`< Bulan Tahun >`) wajib berada dalam 1 baris horizontal terpadu (*inline*).
   - Legend status warna dibuat rapat sebaris (*compact chips*) tepat di atas hari kalender untuk memangkas ruang vertikal sebesar 40–60 px.
4. **Efisiensi Padding Vertikal (Dense Vertical Spacing):**
   - Padding section kalender dibatasi maksimal **40–48 px** (bukan 80–90 px).
   - Padding internal kartu kalender dibatasi maksimal **20–24 px** agar tombol CTA di sidebar selalu terlihat dan mudah diklik.

### 4.6 Kenapa MAUSEWABOOTH
4 kartu ikon: Pesan Mandiri 24/7, Anti Double Booking, Invoice & Surat Jalan Otomatis, Tim Setup & Teardown.

### 4.7 Cara Sewa (5 langkah)
1. Pilih booth, 2. Pilih tanggal, 3. Isi data dan lokasi, 4. Unggah bukti transfer, 5. Terima invoice setelah dikonfirmasi owner.
Tampil sebagai stepper horizontal (desktop) dan vertikal (mobile).

### 4.8 Portofolio
Galeri masonry dengan filter jenis event (Kampus, Bazar, Wedding, Instansi) dan *lightbox*.

### 4.9 Testimoni
Carousel 3 kartu: kutipan, nama, jenis klien.

### 4.10 FAQ (accordion)
Cara DP dan pelunasan, jam setup dan teardown, area layanan, kebijakan batal/reschedule, cara cek status pesanan.

### 4.11 CTA Penutup & Footer
Banner "Amankan tanggal acaramu sekarang" dengan tombol **Cek Ketersediaan**. Footer: kontak, alamat, sosial media, tautan cepat, dan login admin (kecil).

## 5. Alur Halaman Terkait

| Halaman | Fungsi | Requirement |
|---|---|---|
| Landing `/` | Penjelasan, katalog, quick check | F01 |
| Detail unit `/unit/:id` | Foto, spesifikasi, kalender | F01 |
| Form pesanan `/pesan` | Data acara, alamat, unggah bukti | F02 |
| Status pesanan `/status` | Lacak status | F02 |
| Login admin `/admin` | Dashboard (RBAC) | F03-F06 |

## 6. Aksesibilitas & Performa
Kontras teks minimal 4.5:1, *alt text* di semua gambar, fokus keyboard terlihat, gambar WebP dengan *lazy loading*, target LCP di bawah 2,5 detik.

## 7. Pertanyaan Terbuka
1. Warna: opsi A/B/C/D, atau warna logo yang sudah ada?
2. Apakah sudah ada logo dan foto produk asli?
3. Nomor WhatsApp, alamat, dan area layanan?
4. Perlu mode gelap?
