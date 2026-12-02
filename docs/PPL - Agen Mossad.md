# PROPOSAL PROYEK PERANGKAT LUNAK (PPL)

# SISTEM INFORMASI MANAJEMEN PENYEWAAN BOOTH ("MAUSEWABOOTH")

---

## Informasi Proyek

| Atribut | Keterangan |
| :--- | :--- |
| **Program Studi** | Sistem Informasi |
| **Semester** | 5 |
| **Tahun Akademik** | 2026-2027 |
| **Nama Tim** | **PPL - MAUSEWABOOTH** (Agen Mossad) |
| **Mitra Pengguna** | MAU SEWA BOOTH |

---

## Ringkasan Proposal

Proposal ini merancang **Sistem Informasi Penyewaan "MAUSEWABOOTH"** berbasis *web* guna mendigitalisasi proses bisnis penyewaan *booth* dan *backdrop*. Berfokus pada kemandirian pelanggan (*Self-Service*) dan otomatisasi operasional, sistem ini mengintegrasikan:

1. Pengecekan ketersediaan stok *real-time* via kalender interaktif.
2. Formulir pemesanan *online* mandiri.
3. Generator otomatis dokumen *invoice* digital dan surat tugas/surat jalan untuk tim logistik.

Solusi ini ditujukan untuk memangkas beban kerja pemilik usaha (*owner*), mencegah terjadinya *double booking*, merapikan arsip transaksi, serta mempermudah pelaporan keuangan tanpa memerlukan intervensi sistem rumit dari tim lapangan.

---

## Lembar Kerja Tim

### 1. Pengguna Sasaran

- **Panitia Event Kampus & Sekolah**
- **Event Organizer (EO) & Wedding Organizer (WO)**
- **Pelaku UMKM / Tenant Bazar**
- **Instansi Swasta & Pemerintah**

### 2. Proses Kerja Saat Ini (Sebelum Sistem)

- **Pemilik Usaha (*Owner* / Admin):** Pihak tunggal yang melayani *chat* WhatsApp dari penyewa, mengecek ketersediaan unit manual, merangkum data sewa, membuat *invoice* satu per satu secara manual, serta memantau rekap transaksi, laporan keuangan, dan ketersediaan stok secara manual.
- **Penyewa:** Pihak yang melakukan pemesanan dan penyewaan terhadap *booth* untuk acara/*event* secara manual melalui percakapan *chat* WhatsApp dan harus menunggu respon pemilik.
- **Tim Lapangan / Tim Logistik:** Petugas yang bertanggung jawab mengangkut, merakit (*setup*), dan membongkar (*teardown*) *booth/backdrop* di lokasi acara berdasarkan instruksi atau penugasan manual dari Pemilik.

### 3. Kendala Utama & Dampak

| No | Kendala Utama | Dampak Kendala |
| :---: | :--- | :--- |
| 1 | **Beban Kerja Tersentralisasi (Respons Lambat)**<br>Pemilik merangkap sebagai Admin; pengecekan stok dan pembuatan *invoice* manual menyita banyak waktu, terutama saat pesanan menumpuk. | **Kehilangan Potensi Pelanggan (*Lost Opportunity*)**<br>Calon penyewa beralih ke vendor lain jika respon lambat atau ketersediaan stok lama dikonfirmasi. |
| 2 | **Risiko *Double Booking* / *Human Error***<br>Pengecekan tanggal sewa manual rentan salah catat jadwal sehingga satu unit dapat tersewa oleh dua pelanggan pada tanggal yang sama. | **Kerugian Operasional & Reputasi Bisnis**<br>Bentrok jadwal merusak kelancaran acara pelanggan dan merusak citra kredibilitas usaha. |
| 3 | **Format & Riwayat Transaksi Tercecer**<br>Data pelanggan, bukti transfer, dan riwayat tagihan tersebar di riwayat percakapan WhatsApp sehingga sulit dilacak kembali. | **Stagnasi Bisnis & Pemborosan Waktu**<br>Waktu habis untuk tugas administratif repetitif alih-alih ekspansi bisnis atau strategi pemasaran. |
| 4 | **Inkonsistensi Pembuatan Dokumen**<br>Pembuatan *invoice* dan surat jalan manual rentan salah ketik nominal, item, tanggal, atau alamat lokasi acara. | **Risiko Kebocoran / Selisih Keuangan**<br>Ketidakcocokan pencatatan pembayaran DP/pelunasan manual dengan mutasi rekening riil. |
| 5 | **Kesulitan Rekap Keuangan & Laporan**<br>Pemilik harus meluangkan waktu ekstra mengumpulkan data transaksi manual satu per satu dari nota dan *chat* terpisah demi membuat laporan bulanan. | **Kesulitan Evaluasi Kinerja Bisnis**<br>Pengambilan keputusan bisnis menjadi bias dan tidak didukung data analitik yang akurat. |

---

## BAB I: Pendahuluan

### 1.1 Latar Belakang Masalah

Industri kreatif dan penyelenggaraan *event* seperti pameran, pernikahan, dan bazar terus mengalami perkembangan pesat. Hal ini sejalan dengan tingginya permintaan terhadap vendor penyewaan peralatan acara seperti *booth* dan *backdrop*. Potensi pasar pada sektor penyewaan (*rental*) ini sangat besar, namun kunci kesuksesan untuk berskala lebih luas mengharuskan pelaku usaha memiliki sistem administrasi digital yang rapi, pencatatan yang jelas, serta alur penugasan logistik yang cepat dan akurat [4].

Pada bisnis penyewaan yang sedang berkembang seperti "MAU SEWA BOOTH", operasional manual sering kali menjadi hambatan krusial. Saat ini, seluruh operasional ditangani tunggal oleh Pemilik (*Owner*) yang sekaligus bertindak melayani pelanggan. Seluruh interaksi—mulai dari tanya jawab ketersediaan stok, pemesanan, hingga pembuatan *invoice* dan penugasan tim logistik—dilakukan secara manual melalui aplikasi WhatsApp. Mempertahankan metode tradisional seperti ini membatasi pertumbuhan bisnis karena mengurangi aksesibilitas dan kenyamanan pelanggan yang harus terus menunggu balasan manual dari pemilik [2].

Selain itu, beban kerja yang tersentralisasi ini memicu berbagai kendala operasional, seperti lambatnya respons pesanan, format transaksi yang tercecer, hingga tingginya risiko *double booking* karena pengecekan tanggal dan stok tidak terintegrasi secara sistem [1]. Dampak buruknya meliputi kehilangan calon pelanggan (*lost opportunity*), menurunnya reputasi akibat insiden bentrok jadwal, hingga sulitnya pemilik merekap laporan keuangan dan mengevaluasi bisnis karena data yang tidak akurat.

Oleh karena itu, dibutuhkan pengembangan **Sistem Informasi Penyewaan "MAUSEWABOOTH"** berbasis *web* yang mengusung konsep layanan mandiri (*self-service*) bagi penyewa (B2C). Penerapan sistem informasi yang dilengkapi dengan kalender stok *real-time* dan *dashboard* manajerial ini terbukti mampu mempermudah tugas operasional, mengotomatisasi dokumen penugasan logistik serta *invoice*, dan memberikan akses penuh bagi pemilik untuk memantau pendapatan secara komprehensif dan akurat [3].

### 1.2 Bukti Masalah

Kendala operasional dibuktikan oleh tingginya ketergantungan pada percakapan WhatsApp manual antara calon penyewa dan pemilik:

- Penumpukan pesan masuk yang lambat dibalas saat jam sibuk.
- Ketidakjelasan jadwal ketersediaan unit yang sering ditanyakan berulang kali oleh calon penyewa.
- Pengiriman rincian pesanan dan alamat yang rawan terlewat atau salah catat saat diteruskan ke tim logistik lapangan.

### 1.3 Rumusan Masalah

1. Bagaimana merancang dan membangun platform Sistem Informasi Penyewaan "MAUSEWABOOTH" berbasis *web* yang memungkinkan pelanggan melakukan pengecekan ketersediaan stok dan pemesanan secara mandiri (*self-service*) tanpa harus melalui *chat* WhatsApp?
2. Bagaimana mengintegrasikan fitur kalender dan manajemen inventaris secara *real-time* untuk mencegah terjadinya bentrok jadwal penyewaan (*double booking*) pada *booth* maupun *backdrop*?
3. Bagaimana mengotomatisasi proses administrasi bisnis, khususnya dalam pembuatan *invoice* pembayaran dan surat jalan penugasan untuk tim logistik, guna meminimalisir *human error* dan meringankan beban kerja pemilik usaha?
4. Bagaimana menyediakan fitur rekapitulasi transaksi dan pelaporan keuangan yang terpusat dan akurat pada *dashboard back-end* untuk memudahkan pemilik usaha dalam memantau dan mengevaluasi kinerja bisnis?

### 1.4 Tujuan Proyek

1. **Membangun Platform Pemesanan Mandiri (*Self-Service* B2C):** Mengembangkan sistem berbasis *web* agar calon penyewa dapat melihat katalog *booth/backdrop*, memeriksa ketersediaan stok, dan melakukan pemesanan mandiri 24/7.
2. **Mencegah Insiden *Double Booking*:** Mengintegrasikan kalender dan inventaris *real-time* yang mengunci unit pada tanggal terpilih saat pesanan dikonfirmasi/diproses.
3. **Mengotomatisasi Dokumen Administrasi & Operasional:** Mengurangi beban kerja pemilik dengan merender *invoice* tagihan digital secara otomatis dan mencetak "Surat Jalan / Surat Penugasan" akurat bagi tim logistik.
4. **Menyediakan Sistem Pelaporan & Pemantauan Terpusat:** Menyediakan *dashboard back-end* untuk memantau status pesanan secara *real-time* dan mengekspor rekapitulasi laporan pendapatan keuangan secara berkala.

---

## Pengguna dan Kebutuhan Utama

| Pengguna | Tanggung Jawab | Kebutuhan Utama |
| :--- | :--- | :--- |
| **Penyewa (B2C)** | Melakukan penyewaan *booth/backdrop* untuk acara, memilih jadwal, dan melakukan pembayaran secara mandiri. | - Katalog unit & ketersediaan stok *real-time*.<br>- Formulir pemesanan ringkas.<br>- Pelacakan status pesanan & kemudahan unggah bukti bayar. |
| **Admin / Owner** | Mengelola seluruh operasional penyewaan, memvalidasi pesanan dan pembayaran, mengatur inventaris, serta memantau kesehatan keuangan bisnis. | - *Dashboard* pemantauan pesanan masuk.<br>- Otomatisasi cetak *Invoice* dan "Surat Jalan".<br>- Rekapitulasi laporan keuangan yang akurat. |
| **Tim Logistik** *(Pihak Eksternal)* | Mengangkut, merakit (*setup*), dan membongkar (*teardown*) unit *booth/backdrop* tepat waktu di lokasi acara. | - **(Tidak memiliki akun/akses ke sistem).**<br>- Menerima dokumen *output* berupa "Surat Jalan / Surat Tugas" fisik/digital yang jelas, akurat, dan lengkap dari *Owner*. |

---

## Ruang Lingkup Sistem

### Fitur yang Termasuk (In-Scope)

1. **Portal Pelanggan Eksternal (*Self-Service* B2C):** Halaman depan (*front-end*) interaktif untuk menjelajah katalog produk, mengecek tanggal ketersediaan, dan melakukan pemesanan langsung.
2. **Pengaturan Akses Berbasis Peran (*Role-Based Access Control* / RBAC):** Pembagian akses aman antara Penyewa (akses publik) dan Pemilik/Admin (akses *back-end dashboard* berautentikasi).
3. **Manajemen Inventaris & Kalender *Real-Time*:** Pengelolaan unit stok dan visualisasi jadwal sewa yang mengunci tanggal secara otomatis guna mencegah *double booking*.
4. **Manajemen Pesanan & Validasi Pembayaran:** Alur pesanan terstruktur mulai dari pengisian data acara, unggah bukti transfer manual, hingga validasi (*approve/reject*) oleh pemilik.
5. **Otomatisasi *Invoice* Digital:** Pembuatan dokumen tagihan resmi berformat PDF/cetak otomatis setelah pesanan disetujui.
6. **Otomatisasi Dokumen Surat Jalan / Surat Tugas:** Dokumen operasional logistik otomatis berisi daftar item, nama kontak, alamat pengiriman, dan jadwal *setup/teardown*.
7. ***Dashboard* & Laporan Keuangan:** Ringkasan pendapatan, grafik transaksi, dan ekspor laporan berkala untuk evaluasi bisnis.

### Batasan Proyek (Out-of-Scope)

1. **Tanpa *Payment Gateway* Otomatis:** Pembayaran dilakukan via transfer bank manual, dan verifikasi dana masuk dilakukan manual oleh Pemilik sebelum menyetujui pesanan.
2. **Tanpa Hak Akses Sistem untuk Tim Logistik:** Petugas logistik tidak memiliki modul *login* aplikasi; mereka murni penerima dokumen cetak/PDF Surat Jalan dari Pemilik.
3. **Tanpa Pelacakan Pengiriman Langsung (*Live GPS Tracking*):** Sistem tidak mencakup pelacakan lokasi armada logistik secara *real-time*.

### Manfaat yang Diharapkan

- **Efisiensi Waktu & Biaya:** Pemilik usaha memangkas lebih dari 70% waktu administrasi manual.
- **Zero Double-Booking:** Menghilangkan bentrok jadwal sewa berkat penguncian inventaris otomatis.
- **Peningkatan Konversi Penjualan:** Pelanggan mendapatkan kepastian stok seketika tanpa harus menunggu balasan pesan WhatsApp.

---

## Indikator Keberhasilan & Matriks Risiko

### Indikator Keberhasilan Awal

| Indikator | Target Contoh | Cara Ukur |
| :--- | :--- | :--- |
| **Kemandirian Pelanggan (*Self-Service*)** | 100% proses cek stok dan *checkout* selesai tanpa perlu *chat* dengan *owner*. | *User Acceptance Test* (UAT) pada sampel pengguna awam (calon penyewa). |
| **Eliminasi *Double Booking*** | 0 insiden bentrok jadwal pada unit *booth* dan *backdrop* yang sama. | Pengujian logika ketersediaan (*Black-Box & Concurrency Testing*) pada keranjang pemesanan. |
| **Otomatisasi Dokumen Operasional** | *Invoice* dan Surat Jalan terbit otomatis seketika setelah pesanan dikonfirmasi oleh *owner*. | Simulasi pemrosesan pesanan di *dashboard back-end* saat sesi UAT. |
| **Akurasi Laporan Keuangan** | 100% kesesuaian antara data transaksi *dashboard* dengan riwayat transaksi database. | Rekonsiliasi rekapan data keuangan *dashboard* dengan mutasi riil database. |

### Matriks Risiko dan Mitigasi

| Risiko | Dampak | Strategi Mitigasi |
| :--- | :--- | :--- |
| **Kesalahan Logika *Double Booking*** | Dua penyewa berhasil menyewa barang yang sama di tanggal bersamaan; merugikan reputasi bisnis. | Melakukan *stress testing* dan *black-box testing* intensif pada logika ketersediaan stok sebelum rilis sistem. |
| ***Human Error* Penyewa dalam Pemesanan** | Salah ketik tanggal sewa, alamat lokasi, atau mengunggah bukti transfer salah/buram. | Form UI dibuat intuitif dengan validasi wajib (*required fields*), serta tahapan konfirmasi manual oleh *Owner* sebelum pesanan final. |
| **Selisih Pencatatan Pembayaran Manual** | Ketidakcocokan antara pesanan yang disetujui di sistem dengan uang masuk riil di rekening. | SOP internal mewajibkan *Owner* mencocokkan mutasi *e-banking* sebelum menekan tombol "Konfirmasi Pesanan". |
| **Kendala Aksesibilitas Server (*Downtime*)** | Sistem tidak bisa diakses publik sehingga potensi pesanan masuk hilang (*lost sales*). | Penerapan *deployment* pada *cloud-hosting* andal dengan jaminan *uptime* tinggi (misal: Vercel, Railway, atau VPS stabil). |
| **Akses Tidak Sah ke *Dashboard*** | Kebocoran data pelanggan atau manipulasi data pendapatan oleh pihak tak berwenang. | Penerapan mekanisme autentikasi ketat (enkripsi *password*, sesi aman, dan perlindungan rute *back-end*). |

---

## Spesifikasi Kebutuhan Sistem

### 1. Kebutuhan Fungsional (Functional Requirements)

| ID | Kebutuhan Fungsional | Prioritas | Kriteria Penerimaan |
| :---: | :--- | :---: | :--- |
| **F01** | Penyewa dapat melihat katalog barang dan mengecek ketersediaan unit melalui kalender *real-time*. | **Wajib** | Kalender secara akurat menampilkan status ketersediaan unit *booth/backdrop* pada tanggal acara yang dipilih. |
| **F02** | Penyewa dapat melakukan pemesanan (mengisi alamat/tanggal) dan mengunggah foto bukti transfer pembayaran. | **Wajib** | Sistem menyimpan data pemesanan dengan status awal *"Menunggu Konfirmasi"* dan menyimpan berkas foto bukti bayar secara utuh. |
| **F03** | Pemilik/Admin dapat mengelola data inventaris sewa (tambah, ubah, nonaktifkan barang). | **Wajib** | Perubahan stok, harga sewa, deskripsi, atau foto inventaris langsung terbarui di katalog publik. |
| **F04** | Pemilik/Admin dapat memvalidasi pesanan masuk dan menyetujui/menolak pembayaran. | **Wajib** | Saat pesanan disetujui, sistem otomatis mengunci tanggal ketersediaan barang tersebut guna mencegah *double booking*. |
| **F05** | Sistem secara otomatis menghasilkan dokumen *Invoice* Digital dan Surat Jalan logistik. | **Wajib** | Dokumen *Invoice* dan Surat Jalan terbuat otomatis dengan rincian pemesan, barang, alamat, dan jadwal yang valid serta siap cetak/unduh PDF. |
| **F06** | Pemilik/Admin dapat melihat *dashboard* pelaporan dan mengunduh rekap keuangan berkala. | **Menengah** | *Dashboard* menampilkan metrik pendapatan dan daftar transaksi yang dapat diekspor ke format laporan (PDF/Excel). |

### 2. Kebutuhan Non-Fungsional Teknis (Technical Requirements)

| ID | Aspek Teknis | Spesifikasi Terukur |
| :---: | :--- | :--- |
| **NFT01** | **Perangkat Keras & Tampilan** | Antarmuka sistem responsif (*mobile-friendly*) untuk smartphone penyewa serta nyaman diakses pada PC/Laptop pemilik. |
| **NFT02** | **Sistem Operasi & Peramban** | Berbasis aplikasi *web* yang kompatibel lintas OS dan peramban modern (*Chrome, Safari, Firefox, Edge*). |
| **NFT03** | **Jaringan & Server** | Diterapkan pada layanan komputasi awan (*cloud-hosting*) agar katalog dapat diakses publik 24/7. |
| **NFT04** | **Pencadangan (*Backup*)** | Basis data transaksi pemesanan dan berkas bukti transfer dicadangkan secara berkala dan dapat dipulihkan (*recoverable*). |

### 3. Kebutuhan Non-Fungsional Kualitas (Quality Requirements)

| ID | Atribut Kualitas | Kriteria Terukur |
| :---: | :--- | :--- |
| **NFQ01** | **Kinerja (*Performance*)** | Kueri pengecekan ketersediaan stok barang pada tanggal tertentu merespons dengan waktu tunggu maksimal **2–3 detik**. |
| **NFQ02** | **Keamanan (*Security*)** | Akses halaman *Dashboard Back-End* dilindungi autentikasi sesi/token; kata sandi dienkripsi dengan algoritma *hashing* aman. |
| **NFQ03** | **Keandalan (*Reliability*)** | Transaksi pemesanan serentak (*concurrency*) dikendalikan secara atomik sehingga mustahil terjadi *double booking* pada satu unit dan tanggal yang sama. |
| **NFQ04** | **Kemudahan Penggunaan (*Usability*)** | Antarmuka publik intuitif bagi pengguna umum; proses pemilihan *booth* hingga unggah bukti bayar selesai maksimal dalam **5 langkah** sederhana. |

---

## Rencana Kerja Tim (Timeline / WBS)

Pengembangan sistem mengadopsi metodologi rekayasa perangkat lunak sistematis (*Agile / Waterfall*) selama 4 bulan pelaksanaan.

| No | Tahapan & Kegiatan | Bulan 1 | Bulan 2 | Bulan 3 | Bulan 4 | Penanggung Jawab |
| :---: | :--- | :---: | :---: | :---: | :---: | :--- |
| **I** | **Analisis & Spesifikasi Kebutuhan** | | | | | |
| 1 | Analisis masalah operasional & observasi proses bisnis sewa | ✓ | | | | Hafizh, Reivaldo |
| 2 | Penentuan spesifikasi kebutuhan (Fungsional & Non-Fungsional) | ✓ | | | | Hafizh, Reivaldo |
| **II** | **Perancangan Sistem (Desain)** | | | | | |
| 3 | Pembuatan diagram pemodelan UML (*Use Case, Activity, Sequence, Class*) | ✓ | ✓ | | | Tegar, Joel |
| 4 | Perancangan basis data (*Entity Relationship Diagram* / ERD & Skema) | | ✓ | | | Tegar, Joel |
| 5 | Perancangan antarmuka pengguna (*Wireframing* & *UI/UX Mockup*) | | ✓ | | | Tegar, Joel |
| **III** | **Tahap Implementasi (Coding)** | | | | | |
| 6 | Konfigurasi *environment*, arsitektur proyek, dan basis data | | ✓ | ✓ | | Tegar, Joel |
| 7 | Pengembangan antarmuka pengguna (*Front-End* & Katalog Publik) | | | ✓ | | Hafizh, Reivaldo |
| 8 | Pengembangan logika bisnis (*Back-End*, Kalender Stok, Generator PDF) | | | ✓ | ✓ | Tegar, Joel |
| **IV** | **Pengujian Sistem (Testing)** | | | | | |
| 9 | Pengujian fungsional (*Black-Box Testing* & *Concurrency Testing*) | | | | ✓ | Semua Anggota |
| 10 | Pengujian penerimaan pengguna (*User Acceptance Test* / UAT) | | | | ✓ | Semua Anggota |
| **V** | **Laporan & Dokumentasi** | | | | | |
| 11 | Penyusunan laporan akhir proyek perangkat lunak & manual operasional | | | | ✓ | Semua Anggota |

---
