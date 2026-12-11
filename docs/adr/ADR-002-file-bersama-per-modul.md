# ADR-002: Isolasi File Bersama per Modul

- **Status:** Accepted (11 Desember 2026)
- **Tanggal:** 11 Desember 2026
- **Pengambil keputusan:** Tim PPL MAUSEWABOOTH (Agen Mossad), PM: Joel
- **Terkait:** [ADR-001](ADR-001-arsitektur.md), [CONTRIBUTING.md](../CONTRIBUTING.md) (bagian 6a), [AGENTS.md](../AGENTS.md), [LARAVEL-UNTUK-NEXTJS.md](../LARAVEL-UNTUK-NEXTJS.md), [TASKS.md](../TASKS.md) (SETUP-10), [catatan.md](../catatan.md) (T-07, K-14)

## Konteks

MAUSEWABOOTH dikembangkan dalam satu repositori monolith Laravel + Inertia React dengan jadwal padat satu bulan (1–30 Desember 2026) oleh 4 anggota tim yang dibagi ke dua workstream paralel (`W1` untuk portal penyewa, pemesanan, dan laporan; `W2` untuk kalender stok, validasi, dan dokumen) ditambah setup awal (`W0`).

Dalam proyek Laravel standar, beberapa file pusat disentuh oleh hampir setiap fitur baru:

- `routes/web.php` untuk mendaftarkan endpoint,
- file layout/sidebar utama untuk menambah tautan menu navigasi,
- `database/seeders/DatabaseSeeder.php` untuk menambah data contoh,
- `app/Providers/AppServiceProvider.php` untuk mendaftarkan `Gate::define`,
- file terjemahan umum untuk teks antarmuka.

Jika dua workstream (dan AI coding agent yang membantu pengerjaan task) secara bersamaan menambah baris ke file pusat yang sama, *merge conflict* akan sering terjadi di setiap PR dan meningkatkan risiko baris fitur lain tidak sengaja terhapus saat menyelesaikan konflik.

## Keputusan

Setiap modul memiliki file terpisah untuk lima kategori "file bersama", sementara file pusat hanya berfungsi sebagai penggabung (*registry*):

| Kategori | Tulis di (per modul) | Jangan menumpuk di (file pusat) |
| --- | --- | --- |
| Route | `routes/<modul>.php` | `routes/web.php` (hanya `require` file modul) |
| Menu navigasi | `resources/js/navigation/<modul>.ts` | file layout atau sidebar pusat |
| Data contoh (seeder) | `database/seeders/<Modul>Seeder.php` | `database/seeders/DatabaseSeeder.php` (hanya memanggil `$this->call(...)`) |
| Otorisasi | `app/Policies/<Model>Policy.php` | `Gate::define` baru di `AppServiceProvider.php` |
| Teks antarmuka | `lang/id/<modul>.php` | file terjemahan milik modul lain |

Aturan pelaksanaannya:

1. **Penamaan modul** mengikuti struktur di [AGENTS.md](../AGENTS.md) dan [TASKS.md](../TASKS.md), misalnya `catalog`, `order`, `admin`, `report`, `auth`, dan `logistics`.
2. **Grup middleware, prefix, dan nama route** ditulis di dalam `routes/<modul>.php` masing-masing, lalu cukup satu baris `require __DIR__.'/<modul>.php';` di `routes/web.php`.
3. **Penambahan baris** di file bersama selalu ditaruh di akhir daftar milik modul, bukan menyisip di tengah atau memformat ulang bagian milik modul lain.
4. **File baru yang belum terdaftar di pusat:** bila modul belum punya entri di file pusat, tambahkan satu baris pendaftaran dan sebutkan secara eksplisit di deskripsi PR, atau minta PM menambahkannya pada kerangka awal.
5. **Pola acuan:** contoh lengkap penerapan pola ini diimplementasikan ujung ke ujung pada task **SETUP-10 (Kelola Kategori)** dan dirujuk dari [LARAVEL-UNTUK-NEXTJS.md](../LARAVEL-UNTUK-NEXTJS.md).

## Alternatif yang dipertimbangkan

### 1. Menaruh semua definisi di file pusat bawaan Laravel

Route ditulis langsung di `routes/web.php`, menu langsung di komponen sidebar, dan seeder di satu class.

**Ditolak.** Lebih cepat untuk proyek satu orang, tetapi pada kerja paralel W1 dan W2 dengan target PR harian, konflik di file pusat akan berulang di hampir setiap penggabungan branch.

### 2. Modular monolith penuh (misalnya `nwidart/laravel-modules`)

Memisahkan setiap modul menjadi folder lengkap tersendiri dengan `ServiceProvider`, migrasi, dan konfigurasi masing-masing.

**Ditolak.** Menambah kompleksitas konfigurasi autoload, Inertia, dan tooling untuk proyek MVP 1 bulan dengan 11 tabel. Pemisahan cukup pada lima titik file bersama yang paling sering konflik, sementara struktur folder standar Laravel (`app/`, `database/`, `resources/js/`) tetap dipertahankan.

## Konsekuensi

**Positif**

- Konflik *merge* antar PR dari W1 dan W2 berkurang drastis karena perubahan fitur terisolasi di file modul masing-masing.
- Batas tanggung jawab antar modul dan workstream menjadi jelas, memudahkan review PR dan panduan bagi AI coding agent.
- Tidak memerlukan dependensi tambahan di luar fitur bawaan Laravel dan TypeScript.

**Negatif dan risiko**

- Jumlah file kecil bertambah di awal proyek. Mitigasi: sediakan contoh nyata yang seragam pada `SETUP-10` agar anggota tim cukup meniru pola yang ada.
- Risiko file modul baru lupa didaftarkan di file pusat (`routes/web.php`, sidebar aggregator, atau `DatabaseSeeder.php`). Mitigasi: wajib ada feature test untuk setiap rute dan akses modul sehingga rute yang belum terdaftar langsung gagal di `composer ci:check`.

## Belum diputuskan

- Bentuk pasti struktur tipe item menu pada `resources/js/navigation/<modul>.ts` (untuk membedakan menu portal penyewa dan menu dashboard Admin/Owner) akan ditetapkan saat kerangka layout dibuat di `SETUP-04` dan dicontohkan di `SETUP-10`.

## Referensi

- [ADR-001: Arsitektur dan Tech Stack MAUSEWABOOTH](ADR-001-arsitektur.md)
- [CONTRIBUTING.md](../CONTRIBUTING.md) bagian 6a ("Mencegah dan menyelesaikan konflik")
- [AGENTS.md](../AGENTS.md) bagian "Struktur folder"
- [LARAVEL-UNTUK-NEXTJS.md](../LARAVEL-UNTUK-NEXTJS.md) bagian 3
- [TASKS.md](../TASKS.md) (SETUP-04, SETUP-10)
- [catatan.md](../catatan.md) (T-07, K-14)
