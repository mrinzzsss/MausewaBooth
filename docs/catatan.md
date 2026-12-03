# Catatan Perancangan Database — MAUSEWABOOTH

Pelengkap [db-schema.md](db-schema.md). Berisi keputusan, asumsi, dan perbedaan antara file diagram `UML` dengan skema database. Diperbarui 3 Desember 2026.

## 1. Keputusan yang Sudah Diambil

| ID | Keputusan | Tanggal | Alasan |
| --- | --- | --- | --- |
| OI-01 | Akun penyewa dan Admin/Owner disatukan di tabel `users` dengan kolom `role` (`tenant`, `admin`). Tabel `admins` dari UML dihapus | 3 Des 2026 | Mengikuti dokumen referensi. Login dan autentikasi cukup satu alur |
| OI-02 | Stack: Laravel (starter kit React resmi) + MySQL 8 | 3 Des 2026 | Lihat bagian 3 |
| G-01 | Alur pembayaran mengikuti Activity 2: bayar lunas saat checkout, batas konfirmasi 1x24 jam, status `expired` | 2 Des 2026 | Dipilih pengguna |
| G-02 | Tabel `payments` menambah `sender_name` dan `sender_bank` untuk "data transfer" | 3 Des 2026 | Dikonfirmasi pengguna |
| OI-03 | Stok terkunci dari `setup_date` sampai `teardown_date` (pilihan B), bukan hanya tanggal sewa. Harga tetap dihitung dari `start_date`–`end_date` | 3 Des 2026 | Mencegah *double booking* dan bentrok di lapangan (NFQ03). Lihat bagian 3 |
| G-05 | Format nomor dokumen: `MSB-YYMMDD-NNN` (pesanan), `INV-YYMMDD-NNN` (invoice), `SJ-YYMMDD-NNN` (surat jalan) | 3 Des 2026 | Dipilih pengguna. `NNN` adalah nomor urut per hari |

## 2. Keputusan yang Masih Terbuka

### OI-03: Rentang tanggal yang dikunci di kalender stok (SELESAI: pilihan B)

Saat Admin/Owner menyetujui pesanan, sistem mengunci stok per tanggal di `stock_locks`. Pertanyaannya: tanggal mana saja yang dikunci?

Contoh: booth disewa untuk event 10–11 Desember. Logistik memasang booth tanggal 9 Desember dan membongkarnya tanggal 12 Desember.

| Pilihan | Tanggal terkunci | Akibat |
| --- | --- | --- |
| A. Tanggal sewa saja (UML Sequence) | 10–11 Des | Penyewa lain bisa memesan unit yang sama untuk event 9 atau 12 Des. Unit masih terpasang di lokasi pertama, sehingga **bentrok di lapangan** |
| B. Setup sampai teardown | 9–12 Des | Unit benar-benar tidak bisa dipesan selama masih terpakai. Stok lebih aman, tetapi unit terlihat "penuh" lebih lama |

**Saran: pilih B**, karena tujuan utama sistem adalah mencegah *double booking* (NFQ03). Perubahan yang dibutuhkan kecil: yang dikunci menjadi `setup_date` sampai `teardown_date`, dan kolom `rental_days` serta harga tetap dihitung dari `start_date` sampai `end_date`. **Diputuskan 3 Des 2026: pilihan B.** Skema sudah disesuaikan.

### OI-04: Penugasan logistik di surat jalan

ERD UML mewajibkan setiap surat jalan punya tim logistik. Padahal surat jalan dibuat otomatis saat pesanan disetujui, saat belum ada yang ditugaskan, dan tim logistik tidak punya akses sistem.

| Pilihan | Akibat |
| --- | --- |
| A. `logistics_crew_id` boleh kosong, diisi admin saat menyerahkan surat jalan | Sesuai alur nyata. Surat jalan tetap bisa terbit otomatis |
| B. Hapus tabel `logistics_crews`; admin cukup mencetak dan menyerahkan dokumen | Skema lebih sederhana, tetapi data tim tidak tercatat |

**Saran: pilih A.** Skema saat ini memakai A.

### Tambahan `order_items.item_name` (G-04)

UML hanya menyimpan harga satuan, bukan nama barang. Bila admin mengganti nama barang di katalog, invoice dan surat jalan lama ikut berubah. Menyimpan salinan nama di `order_items` mencegah hal itu, dengan biaya satu kolom.

**Saran: pertahankan.** Skema saat ini memakainya.

## 3. Soal Stack (OI-02)

Pada pesan pengguna tertulis "laravel rust". Tidak ada produk Laravel bernama Rust, jadi diasumsikan yang dimaksud **starter kit React resmi Laravel** (Inertia + React), seperti yang dipakai dokumen referensi. Mohon dikoreksi bila maksudnya lain.

Rekomendasi: **pakai starter kit React, bukan memisah API dan frontend.**

- Cocok dengan kebutuhan proposal: web responsif, satu server, tanpa aplikasi mobile.
- Login, session, hash password, dan validasi sudah tersedia (NFQ02).
- Kunci stok dengan transaksi database (`lockForUpdate()`) dan Scheduler untuk pesanan kedaluwarsa tersedia di Laravel (NFQ03, G-07).
- MySQL 8 InnoDB mendukung transaksi dan penguncian baris yang dibutuhkan.
- Satu repo dan satu deployment lebih mudah bagi tim kecil.

Catatan: portal penyewa yang bersifat publik (katalog) tidak membutuhkan login. Pastikan halaman katalog tidak ikut dilindungi middleware autentikasi.

## 4. Perbedaan UML dan Skema

Bagian ini menjadi daftar perbaikan untuk file `UML`.

| ID | Perbedaan | Penanganan di skema | Perbaikan di UML |
| --- | --- | --- | --- |
| G-01 | ERD, Class, Sequence memakai DP + pelunasan (`tagihan.jenis`, `invoice.status_bayar`, `total_dibayar`) | Lunas saat checkout. `payments.order_id` UNIQUE, `invoices` tanpa status bayar | Ubah ERD, Class, Sequence, dan Activity awal |
| G-03 | Rentang kunci stok tidak jelas (lihat OI-03) | `setup_date`–`teardown_date` (OI-03, pilihan B) | Ubah Sequence agar mengunci setup sampai teardown |
| G-04 | Class `DetailPesanan` tanpa nama barang | `order_items.item_name` | Tambahkan atribut |
| G-06 | ERD mewajibkan surat jalan punya logistik | `logistics_crew_id` nullable (lihat OI-04) | Ubah relasi menjadi 0..1 |
| G-07 | `expires_at` dan status kedaluwarsa hanya ada di Activity 2 | `orders.expires_at`, status `expired` | Tambahkan ke Class dan ERD |
| G-08 | `detail_pesanan` dan `kalender_stok` tidak ada di ERD | `order_items` dan `stock_locks` | Tambahkan ke ERD |
| G-09 | ERD menghubungkan `users` ke `tagihan` tanpa `pesanan` ke `tagihan` | `payments` punya `order_id` dan `user_id` | Tambahkan relasi |
| G-10 | UML memakai bahasa Indonesia (`pesanan`, `barang`, `tagihan`) dan tabel `admin` terpisah | Bahasa Inggris dan satu tabel `users` | Ubah penamaan atau tambahkan tabel padanan |

Padanan nama UML ke skema:

| UML | Skema |
| --- | --- |
| `users`, `admin/owner` | `users` (kolom `role`) |
| `kategori` | `categories` |
| `barang` | `items` |
| `pesanan` | `orders` |
| `detail_pesanan` | `order_items` |
| `kalender_stok` | `stock_locks` |
| `tagihan` | `payments` |
| `invoice` | `invoices` |
| `surat_jalan` | `delivery_notes` |
| `lapangan/logistik` | `logistics_crews` |
| `laporan_keuangan` | `financial_reports` |
