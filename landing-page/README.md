# Landing Page MAUSEWABOOTH

Landing page interaktif berbasis **HTML5**, **CSS3 (Modern Variables & Responsive Grid)**, dan **Vanilla JavaScript**, dirancang dan dibangun berdasarkan spesifikasi lengkap di [`DESIGN-landing-page.md`](../DESIGN-landing-page.md) serta dokumen proposal PPL MAUSEWABOOTH.

---

## 🎨 Fitur Tambahan Khusus: Tombol Ganti Palet Warna

Sesuai permintaan, disediakan **tombol pengganti palet warna** yang dapat diakses melalui:
1. **Tombol Mengambang (Floating Action Button):** Berada di pojok kanan bawah layar (`🎨 Ganti Palet Warna`).
2. **Tombol di Header / Navbar:** Tombol `Palet Warna` dengan indikator warna aktif.

### 4 Opsi Palet Warna yang Disediakan (Sesuai Bagian 2 Dokumen Desain):
- **Opsi A · Bold Event (Terpilih / Default):**
  - Karakter: Energik, kreatif
  - Primary: Oranye `#F97316`, Accent/Text: Navy `#1E1B4B`, Background: Putih Hangat `#FFFBF5`
- **Opsi B · Modern Trust:**
  - Karakter: Profesional, bersih
  - Primary: Biru `#2563EB`, Accent: Kuning `#FACC15`, Background: Abu Muda `#F8FAFC`
- **Opsi C · Fresh Creative:**
  - Karakter: Fun, UMKM-friendly
  - Primary: Teal `#0D9488`, Accent: Coral `#FB7185`, Background: Putih `#FFFFFF`
- **Opsi D · Premium Dark:**
  - Karakter: Eksklusif, wedding/korporat
  - Primary: Emas `#D4A017`, Accent: Hitam `#111827`, Background: Off-white `#FAFAF9`

*Catatan:* Warna status ketersediaan kalender (**Hijau `#16A34A`** untuk tersedia, **Kuning `#F59E0B`** untuk sisa sedikit, dan **Merah `#DC2626`** untuk penuh) konsisten di semua opsi palet sesuai spesifikasi. Pilihan palet tersimpan secara otomatis di `localStorage`.

---

## 📋 Struktur Halaman yang Diimplementasikan

Semua bagian dari rancangan dokumen desain telah diwujudkan:

1. **4.1 Navbar (Sticky):**
   - Brand logo & ikon booth.
   - Menu navigasi: Katalog, Kalender Stok, Keunggulan, Cara Sewa, Portofolio, FAQ.
   - Tombol ganti palet warna & CTA utama **Cek Ketersediaan**.
   - Responsif dengan toggle menu hamburger di layar ponsel.

2. **4.2 Hero Section:**
   - Headline: *"Sewa Booth & Backdrop, Cek Stok & Pesan Online 24/7"*.
   - Sub-headline: *"Tanpa chat berulang. Pilih tanggal, booking, invoice terbit otomatis."*
   - Tombol CTA Primer `Cek Ketersediaan` dan Sekunder `Chat WhatsApp`.
   - **Quick Check Widget:** Pengunjung bisa memilih tanggal mulai, tanggal selesai, jenis unit, dan langsung dihubungkan ke kalender ketersediaan.
   - Visual mockup booth dengan live badge ketersediaan dan badge invoice otomatis.

3. **4.3 Trust Bar:**
   - 4 Angka metrik: `500+` Event, `50+` Unit Siap, `15+` Kota Jabodetabek, `4.9 ★` Rating Klien.
   - Label & chip kategori klien: Panitia Kampus/BEM, EO/WO, UMKM Bazar, Instansi/BUMN.

4. **4.4 Katalog Produk:**
   - Filter kategori: Semua, Booth Modular, Backdrop Panggung, Paket Bazar & Tenda.
   - Kartu produk lengkap dengan spesifikasi, harga per hari, badge stok fisik, dan tombol interaktif **Cek Tanggal**.

5. **4.5 Kalender Ketersediaan Real-Time (Pembeda Utama):**
   - Pemilihan unit booth/backdrop via dropdown.
   - Navigasi bulan (November 2026, Desember 2026, dst.).
   - Legend warna status: Hijau (Tersedia), Kuning (Sisa Sedikit), Merah (Penuh/Terkunci), dan Primary (Tanggal Pilihan).
   - Efek *Skeleton Loading* (simulasi NFQ01 respons 2-3 detik) saat mengganti unit.
   - Interaksi klik rentang tanggal (Start - End Date).
   - Sidebar kalkulasi instan: menghitung durasi hari, total estimasi sewa, dan DP 50%, dilengkapi tombol **Lanjut Pesan Sekarang**.

6. **4.6 Kenapa MAUSEWABOOTH (4 Pilar Keunggulan):**
   - Pesan Mandiri 24/7
   - Anti Double Booking
   - Invoice & Surat Jalan Otomatis
   - Tim Setup & Teardown Handal

7. **4.7 Cara Sewa (5 Langkah Stepper - NFQ04):**
   - Stepper horizontal di desktop dan vertikal di mobile:
     1. Pilih Booth
     2. Cek & Kunci Tanggal
     3. Isi Data & Lokasi
     4. Unggah Bukti Transfer
     5. Terima Invoice & Pasang

8. **4.8 Portofolio Galeri:**
   - Filter kategori event: Semua, Kampus, Bazar UMKM, Wedding, Instansi.
   - Foto galeri resolusi tinggi dengan keterangan acara.
   - Fitur modal **Lightbox** saat gambar diklik untuk melihat pratinjau detail.

9. **4.9 Testimoni Klien:**
   - Kartu testimoni dari perwakilan panitia kampus (BEM UI), Event Organizer (Senayan Foodfest), dan Wedding Organizer.

10. **4.10 FAQ (Interactive Accordion):**
    - 5 pertanyaan seputar DP & pelunasan, jam setup/teardown, area jangkauan Jabodetabek, kebijakan reschedule/batal, dan cara lacak status pesanan.

11. **4.11 CTA Penutup & Footer:**
    - Banner penutup: *"Amankan Tanggal Acaramu Sekarang!"*.
    - Footer lengkap: profil bisnis, tautan cepat, daftar produk, kontak WhatsApp, email, alamat workshop di Margonda Raya Depok, serta tautan portal login Admin (RBAC F03-F06).

12. **Modal Form Pemesanan Cepat (Simulasi F02):**
    - Formulir interaktif data acara yang langsung menghasilkan nomor invoice otomatis (`INV-xxxxxx`) dan mengonfirmasi penguncian jadwal.

---

## 🚀 Cara Menjalankan

Tidak membutuhkan instalasi server khusus (Node.js/PHP). Cukup buka file:
```
e:\mausewabooth\landing-page\index.html
```
di browser mana saja (Google Chrome, Microsoft Edge, Mozilla Firefox, Safari).

Atau melalui PowerShell:
```powershell
Start-Process "e:\mausewabooth\landing-page\index.html"
```
