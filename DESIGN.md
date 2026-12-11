---
version: '1.0'
name: 'MAUSEWABOOTH Design System'
syntax: 'tailwind-v4'
ui-library: 'shadcn/ui'
locale: 'id-ID'
currency: 'IDR'
timezone: 'Asia/Jakarta'
theme-mode: 'light-and-dark'
theme-palette: 'neutral-monochrome (default MVP; brand palette optional post-MVP)'
viewport:
    min-width: '360px'
    mobile-breakpoint: '768px'
    max-width-public: '1200px'
    max-width-admin: '1280px'
    max-width-narrow: '768px'
tokens:
    font-sans: "'Plus Jakarta Sans', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    font-mono: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace'
    radius:
        base: '0.625rem' # 10px (--radius)
        sm: 'calc(var(--radius) - 4px)' # 6px
        md: 'calc(var(--radius) - 2px)' # 8px
        lg: 'var(--radius)' # 10px
        xl: 'calc(var(--radius) + 4px)' # 14px
        2xl: 'calc(var(--radius) + 6px)' # 16px
    colors:
        light:
            background: 'oklch(1 0 0)'
            foreground: 'oklch(0.145 0 0)'
            card: 'oklch(1 0 0)'
            card-foreground: 'oklch(0.145 0 0)'
            popover: 'oklch(1 0 0)'
            popover-foreground: 'oklch(0.145 0 0)'
            primary: 'oklch(0.205 0 0)'
            primary-foreground: 'oklch(0.985 0 0)'
            secondary: 'oklch(0.97 0 0)'
            secondary-foreground: 'oklch(0.205 0 0)'
            muted: 'oklch(0.97 0 0)'
            muted-foreground: 'oklch(0.556 0 0)'
            accent: 'oklch(0.97 0 0)'
            accent-foreground: 'oklch(0.205 0 0)'
            destructive: 'oklch(0.577 0.245 27.325)'
            destructive-foreground: 'oklch(0.985 0 0)'
            success: 'oklch(0.527 0.154 150.069)'
            success-foreground: 'oklch(0.985 0 0)'
            warning: 'oklch(0.666 0.179 58.318)'
            warning-foreground: 'oklch(0.145 0 0)'
            info: 'oklch(0.546 0.245 262.881)'
            info-foreground: 'oklch(0.985 0 0)'
            border: 'oklch(0.922 0 0)'
            input: 'oklch(0.922 0 0)'
            ring: 'oklch(0.708 0 0)'
        dark:
            background: 'oklch(0.145 0 0)'
            foreground: 'oklch(0.985 0 0)'
            card: 'oklch(0.185 0 0)'
            card-foreground: 'oklch(0.985 0 0)'
            popover: 'oklch(0.185 0 0)'
            popover-foreground: 'oklch(0.985 0 0)'
            primary: 'oklch(0.985 0 0)'
            primary-foreground: 'oklch(0.205 0 0)'
            secondary: 'oklch(0.269 0 0)'
            secondary-foreground: 'oklch(0.985 0 0)'
            muted: 'oklch(0.269 0 0)'
            muted-foreground: 'oklch(0.708 0 0)'
            accent: 'oklch(0.269 0 0)'
            accent-foreground: 'oklch(0.985 0 0)'
            destructive: 'oklch(0.637 0.237 25.331)'
            destructive-foreground: 'oklch(0.985 0 0)'
            success: 'oklch(0.696 0.17 162.48)'
            success-foreground: 'oklch(0.145 0 0)'
            warning: 'oklch(0.769 0.188 70.08)'
            warning-foreground: 'oklch(0.145 0 0)'
            info: 'oklch(0.623 0.214 259.815)'
            info-foreground: 'oklch(0.145 0 0)'
            border: 'oklch(0.269 0 0)'
            input: 'oklch(0.269 0 0)'
            ring: 'oklch(0.439 0 0)'
---

# DESIGN.md — Sistem Desain MAUSEWABOOTH

Dokumen ini adalah sumber kebenaran tunggal (_single source of truth_) untuk identitas visual, token desain, varian komponen dasar, dan tata letak (layout) **MAUSEWABOOTH** — Sistem Informasi Manajemen Penyewaan Booth dan Backdrop berbasis web (*self-service* B2C). Seluruh pengembang dan AI coding agent wajib mematuhi panduan ini saat membuat atau mengubah antarmuka di `resources/js/` dan `resources/css/app.css`.

> [!IMPORTANT]
> **Aturan Emas (`docs/AGENTS.md`):**
>
> 1. **Mobile-first 360 px:** Seluruh halaman penyewa/publik wajib nyaman digunakan pada lebar layar **360 px** tanpa scroll horizontal (NFR-01 / NFT01). Dashboard Admin/Owner diutamakan nyaman di PC/laptop dan tetap rapi di layar kecil.
> 2. **Hanya lewat token desain:** Dilarang menulis warna hex (`#...`), fungsi `rgb()`/`oklch()` langsung, palet warna mentah Tailwind (`orange-*`, `emerald-*`, `amber-*`, `sky-*`, `slate-*`, `red-*`), atau ukuran acak (`text-[10px]`, `rounded-[10px]`) di komponen React.
> 3. **Dukung Light & Dark Mode:** Seluruh halaman publik/penyewa dan dashboard Admin/Owner wajib adaptif terhadap mode terang (`:root`) dan mode gelap (`.dark`) lewat pengaturan *Appearance*.
> 4. **Pemisahan layout resmi:** Halaman publik & penyewa memakai layout penyewa (`tenant-layout`); halaman back-office Admin/Owner memakai `app-layout`; halaman autentikasi memakai `auth-layout`.
> 5. **Bahasa & Routing:** Teks antarmuka ditulis dalam bahasa Indonesia melalui `lang/id/` dan seluruh tautan memakai route dari Wayfinder (bukan string URL manual).

---

## 1. Filosofi & Identitas Visual

MAUSEWABOOTH dirancang untuk proses penyewaan *booth* dan *backdrop* mandiri 24/7 (panitia event kampus/sekolah, EO/WO, UMKM/tenant bazar, instansi) sekaligus operasional back-office Admin/Owner:

1. **Monokrom Netral untuk MVP (_Neutral Monochrome First_):** Selama pengembangan fitur utama (MVP), tampilan memprioritaskan kontras tinggi **putih dan hitam** yang bersih, profesional, dan fokus pada kejelasan foto produk, kalender, serta data pesanan di mode terang maupun gelap. Penerapan palet warna merek khusus (seperti *Bold Event* di `docs/DESIGN-landing-page.md`) bersifat **opsional setelah seluruh fitur selesai** — dan cukup mengganti variabel CSS di `resources/css/app.css` tanpa mengubah satu baris pun kode komponen.
2. **Kejelasan Ketersediaan (_Calendar-First Clarity_):** Pembeda utama aplikasi adalah kalender ketersediaan *real-time*. Hanya elemen status (kalender, pesanan, pembayaran) yang membawa aksen warna semantik (`success`, `warning`, `destructive`, `info`) agar mata pengguna langsung menangkap tanggal tersedia vs terkunci.
3. **Alur Mandiri Ringkas (_5-Step Self-Service_, NFQ04):** Dari memilih booth sampai mengunggah bukti transfer maksimal 5 langkah, dengan satu CTA utama yang jelas per layar dan *skeleton loading* saat mengecek stok (NFQ01).
4. **Presisi Angka Rupiah (_Tabular Monetary Precision_):** Seluruh nominal sewa, subtotal, dan laporan keuangan disimpan sebagai bilangan bulat Rupiah (`BIGINT`, tanpa desimal) dan ditampilkan menggunakan `tabular-nums` melalui helper format rupiah di `resources/js/lib/`.

---

## 2. Token Desain (`resources/css/app.css`)

Seluruh token didefinisikan di satu tempat: `resources/css/app.css` melalui blok `@theme`, `:root` (mode terang), dan `.dark` (mode gelap).

### 2.1 Token Warna Inti & Permukaan (_Core & Surface Tokens — Neutral Monochrome_)

| Token CSS              | Class Tailwind                                 | Nilai Light (`:root`)  | Nilai Dark (`.dark`)   | Kapan Dipakai                                                                                       |
| :--------------------- | :--------------------------------------------- | :--------------------- | :--------------------- | :-------------------------------------------------------------------------------------------------- |
| `--background`         | `bg-background`                                | `oklch(1 0 0)`         | `oklch(0.145 0 0)`     | Latar belakang utama halaman (`<body>`, kanvas publik & dashboard admin).                           |
| `--foreground`         | `text-foreground`                              | `oklch(0.145 0 0)`     | `oklch(0.985 0 0)`     | Teks utama, judul halaman, nama unit booth/backdrop, dan nominal total.                             |
| `--card`               | `bg-card`                                      | `oklch(1 0 0)`         | `oklch(0.185 0 0)`     | Permukaan kartu (`Card`), kartu produk katalog, panel kalender, ringkasan pesanan, dan panel tabel. |
| `--card-foreground`    | `text-card-foreground`                         | `oklch(0.145 0 0)`     | `oklch(0.985 0 0)`     | Teks standar di dalam komponen `Card`.                                                              |
| `--popover`            | `bg-popover`                                   | `oklch(1 0 0)`         | `oklch(0.185 0 0)`     | Latar `DropdownMenu`, `SelectContent`, dan `Tooltip`.                                               |
| `--popover-foreground` | `text-popover-foreground`                      | `oklch(0.145 0 0)`     | `oklch(0.985 0 0)`     | Teks di dalam popover dan menu dropdown.                                                            |
| `--primary`            | `bg-primary`, `text-primary`, `border-primary` | `oklch(0.205 0 0)`     | `oklch(0.985 0 0)`     | Aksi utama per layar (`Cek Ketersediaan`, `Pesan Sekarang`, `Setujui`, `Simpan`), tanggal dipilih.  |
| `--primary-foreground` | `text-primary-foreground`                      | `oklch(0.985 0 0)`     | `oklch(0.205 0 0)`     | Teks dan ikon di atas latar `bg-primary`.                                                           |
| `--secondary`          | `bg-secondary`, `text-secondary-foreground`    | `oklch(0.97 0 0)`      | `oklch(0.269 0 0)`     | Tombol sekunder (`Batal`, aksi pendukung), badge status netral (`cancelled`, `expired`, nonaktif).  |
| `--muted`              | `bg-muted`                                     | `oklch(0.97 0 0)`      | `oklch(0.269 0 0)`     | Wadah sekunder, placeholder foto unit, header tabel, dan *skeleton loading*.                        |
| `--muted-foreground`   | `text-muted-foreground`                        | `oklch(0.556 0 0)`     | `oklch(0.708 0 0)`     | Teks sekunder, spesifikasi pendukung, placeholder input, timestamp WIB, dan metadata.               |
| `--accent`             | `bg-accent`, `text-accent-foreground`          | `oklch(0.97 0 0)`      | `oklch(0.269 0 0)`     | State hover pada item menu, baris tabel/daftar yang bisa diklik, dan tombol `ghost`/`outline`.      |
| `--border`             | `border-border`                                | `oklch(0.922 0 0)`     | `oklch(0.269 0 0)`     | Garis batas kartu, pemisah seksi (`Separator`), sel kalender, dan garis tabel.                      |
| `--input`              | `border-input`                                 | `oklch(0.922 0 0)`     | `oklch(0.269 0 0)`     | Border untuk `Input`, `SelectTrigger`, `Textarea`, dan `Checkbox`.                                  |
| `--ring`               | `ring-ring`                                    | `oklch(0.708 0 0)`     | `oklch(0.439 0 0)`     | Outline fokus keyboard (`focus-visible:ring-ring/50`) pada seluruh kontrol interaktif.              |

### 2.2 Token Warna Semantik Status (_Semantic Status Tokens_)

Seluruh status pesanan, pembayaran, inventaris, dan kalender ketersediaan wajib memakai empat kelompok token semantik berikut (dilarang memakai class mentah `emerald-*`, `amber-*`, `red-*`, `blue-*`):

| Token Semantik                               | Class Tailwind                                             | Makna & Kapan Dipakai di MAUSEWABOOTH                                                                                                                                   |
| :------------------------------------------- | :--------------------------------------------------------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `--success` / `--success-foreground`         | `bg-success`, `text-success`, `border-success`             | **Tersedia / Valid / Selesai:** Tanggal kalender **Tersedia**, status pesanan **`completed`**, status pembayaran **`valid`**, unit inventaris **Aktif**.               |
| `--warning` / `--warning-foreground`         | `bg-warning`, `text-warning`, `border-warning`             | **Menunggu / Sisa Sedikit:** Tanggal kalender **Sisa Sedikit**, status pesanan **`pending_confirmation`**, status pembayaran **`pending`**, peringatan batas 1×24 jam. |
| `--destructive` / `--destructive-foreground` | `bg-destructive`, `text-destructive`, `border-destructive` | **Penuh / Ditolak / Bahaya:** Tanggal kalender **Penuh / Terkunci**, status pesanan **`rejected`**, status pembayaran **`rejected`**, tombol hapus/tolak, error form.  |
| `--info` / `--info-foreground`               | `bg-info`, `text-info`, `border-info`                      | **Disetujui / Terjadwal / Info:** Status pesanan **`approved`** (stok terkunci & siap kirim), indikator dokumen Invoice/Surat Jalan terbit, banner info filter aktif.  |

> [!TIP]
> **Penggunaan Surface Lembut (Soft Tints):**
> Untuk latar sel kalender, alert, atau badge lembut yang tetap kontras di mode terang dan gelap, gunakan modifier opasitas pada token semantik:
>
> - Sukses / Tersedia: `border-success/30 bg-success/10 text-success`
> - Peringatan / Menunggu: `border-warning/30 bg-warning/10 text-warning`
> - Bahaya / Penuh / Ditolak: `border-destructive/30 bg-destructive/10 text-destructive`
> - Info / Disetujui: `border-info/30 bg-info/10 text-info`

### 2.3 Token Sidebar, Pengaturan Appearance & Opsi Tema Pasca-MVP

| Token CSS              | Class Tailwind                                        | Kapan Dipakai                                                                                  |
| :--------------------- | :---------------------------------------------------- | :--------------------------------------------------------------------------------------------- |
| `--sidebar`            | `bg-sidebar`                                          | Latar belakang sidebar pada `tenant-layout` & `app-layout` serta latar kanvas `SidebarInset`.  |
| `--sidebar-foreground` | `text-sidebar-foreground`                             | Teks menu navigasi di sidebar penyewa maupun Admin/Owner.                                      |
| `--sidebar-primary`    | `bg-sidebar-primary`                                  | Latar ikon logo (`AppLogo`) di sidebar.                                                        |
| `--sidebar-accent`     | `bg-sidebar-accent`, `text-sidebar-accent-foreground` | Item menu sidebar yang sedang aktif atau di-hover.                                             |
| `--sidebar-border`     | `border-sidebar-border`                               | Garis pemisah header/footer di dalam sidebar.                                                  |

- **Mode Tampilan (Light / Dark / System):** Dikelola lewat halaman pengaturan Appearance (`resources/js/pages/settings/appearance.tsx`) dan toggle mode gelap yang menambahkan/menghapus class `.dark` pada elemen `<html>`.
- **Tema Warna Merek (Opsional — Pasca-MVP):** Setelah seluruh fitur MVP selesai, aktivasi palet merek (seperti *Bold Event*: Oranye `#F97316` / Navy `#1E1B4B` di `docs/DESIGN-landing-page.md`) cukup dilakukan dengan memperbarui nilai `--primary`, `--ring`, dan `--sidebar-*` di `resources/css/app.css` tanpa mengubah komponen React.

### 2.4 Tipografi & Skala Ukuran Teks

- **Font Utama (`--font-sans`):** `'Plus Jakarta Sans'`, fallback `'Instrument Sans'`, `ui-sans-serif`, `system-ui`, `sans-serif` (ketebalan `400`, `500`, `600`, `700`).
- **Font Monospace (`--font-mono`):** Dipakai khusus untuk nomor dokumen resmi (`MSB-YYMMDD-NNN`, `INV-YYMMDD-NNN`, `SJ-YYMMDD-NNN`), nomor rekening transfer, dan referensi transaksi.
- **Skala Ukuran Teks (Dilarang memakai `text-[10px]` atau `text-[11px]`):**
  Token `--text-2xs: 0.6875rem` (`11px`, line-height `1rem`) didefinisikan di `@theme` pada `resources/css/app.css` untuk label mikro (mis. keterangan sisa stok di sel kalender atau badge kompak di layar 360 px).

| Peran Tipografi                      | Class Standar                                          | Penggunaan                                                                                |
| :----------------------------------- | :----------------------------------------------------- | :---------------------------------------------------------------------------------------- |
| **Hero / Display Publik**            | `text-3xl font-bold tracking-tight md:text-4xl`        | Judul utama halaman landing/katalog publik.                                               |
| **Judul Seksi Publik**               | `text-2xl font-semibold tracking-tight md:text-3xl`    | Judul seksi katalog, kalender ketersediaan, cara sewa, FAQ.                               |
| **Judul Halaman (`Heading`)**        | `text-xl font-semibold tracking-tight`                 | Judul utama halaman back-office Admin/Owner dan sub-halaman penyewa (`<Heading />`).      |
| **Judul Kartu / Dialog**             | `text-base font-semibold` atau `text-lg font-semibold` | `CardTitle`, `DialogTitle`, dan judul sub-bagian form.                                    |
| **Judul Item / Kartu Unit**          | `text-sm font-semibold leading-snug`                   | Nama booth/backdrop di kartu katalog dan baris tabel inventaris/pesanan.                  |
| **Teks Isi (Body)**                  | `text-sm text-foreground`                              | Isi tabel, label form (`Label`), input, spesifikasi unit, dan deskripsi dialog.           |
| **Teks Pendukung (Secondary)**       | `text-xs text-muted-foreground`                        | Sub-judul, metadata pesanan (tanggal setup/teardown WIB), keterangan bantuan input.       |
| **Label Mikro / Sel Kalender**       | `text-2xs font-medium` (`11px`)                        | Keterangan sisa stok pada sel kalender, badge status kompak di layar 360 px.              |
| **Nominal Uang (Rupiah)**            | `font-semibold tabular-nums`                           | Harga sewa per hari, subtotal, total pesanan, dan angka ringkasan laporan keuangan.       |

### 2.5 Corner Radius (`--radius`)

Nilai dasar `--radius` adalah `0.625rem` (`10px`). Jangan pernah menulis arbitrary radius (`rounded-[10px]`, `rounded-[12px]`, `rounded-[16px]`); gunakan skala token berikut:

| Class Tailwind | Ukuran Aktual                        | Penggunaan Standar                                                                     |
| :------------- | :----------------------------------- | :------------------------------------------------------------------------------------- |
| `rounded-2xl`  | `16px` (`calc(var(--radius) + 6px)`) | Kartu produk unggulan publik, kontainer hero/kalender utama.                           |
| `rounded-xl`   | `14px` (`calc(var(--radius) + 4px)`) | Komponen `Card` standar, kartu katalog, kartu ringkasan dashboard Admin.               |
| `rounded-lg`   | `10px` (`var(--radius)`)             | `DialogContent`, ikon/logo (`size-8 rounded-lg`), kotak pencarian, banner alert.       |
| `rounded-md`   | `8px` (`calc(var(--radius) - 2px)`)  | `Button`, `Input`, `SelectTrigger`, `Textarea`, `Badge`, `DropdownMenuContent`.        |
| `rounded-sm`   | `6px` (`calc(var(--radius) - 4px)`)  | `Checkbox`, sel tanggal kalender, chip filter kecil.                                   |
| `rounded-full` | `9999px`                             | Pill filter kategori (`Booth` / `Backdrop`), `Avatar`, indikator titik legend status.  |

### 2.6 Spacing, Kontainer & Target Sentuh

- **Grid Dasar:** Kelipatan `4px` (`gap-1` = 4px, `gap-2` = 8px, `gap-3` = 12px, `gap-4` = 16px, `gap-6` = 24px).
- **Padding Halaman:**
    - Halaman publik/penyewa: `px-4 py-6 md:px-6 md:py-8` (section kalender padat maksimal `py-10` / `40px` agar muat satu layar).
    - Halaman back-office Admin/Owner: `p-4 md:p-6` dengan jarak antar seksi vertikal `gap-6`.
- **Lebar Maksimal Kontainer:**
    - Halaman publik & katalog penyewa: `mx-auto w-full max-w-6xl` (`1152px`–`1200px`).
    - Halaman dashboard, daftar inventaris, pesanan, dan laporan Admin/Owner: `mx-auto w-full max-w-7xl`.
    - Halaman form terfokus (Form Pemesanan, Upload Bukti Transfer, Detail Pesanan, Pengaturan): `mx-auto w-full max-w-3xl`.
- **Target Sentuh Minimum (Mobile 360 px):**
    - Tombol standar & input form: minimal tinggi `36px` (`h-9`).
    - Tombol CTA utama di halaman penyewa/publik (`Cek Ketersediaan`, `Pesan Sekarang`, `Unggah Bukti Transfer`): minimal tinggi `44px` (`h-11`).
    - Form multi-kolom (`grid sm:grid-cols-2`): wajib menyertakan `items-start` pada container grid agar pesan error validasi di satu kolom tidak merenggangkan kolom sebelahnya.

---

## 3. Arsitektur Layout (`tenant-layout`, `app-layout`, `auth-layout`)

Sesuai `docs/AGENTS.md` dan `docs/README.md`, aplikasi memisahkan layout berdasarkan peran dan konteks penggunaan di `resources/js/layouts/`:

```mermaid
flowchart TD
    App["Inertia App (resources/js/app.tsx)"] --> TenantLayout["tenant-layout.tsx<br/>(Publik & Penyewa — Mobile-First)"]
    App --> AppLayout["app-layout.tsx<br/>(Back-Office Admin / Owner)"]
    App --> AuthLayout["auth-layout.tsx<br/>(Login & Registrasi Penyewa)"]

    TenantLayout --> PublicPages["Halaman Publik<br/>Katalog, Detail Unit + Kalender"]
    TenantLayout --> TenantPages["Halaman Penyewa (Login)<br/>Form Pemesanan, Pesanan Saya,<br/>Upload Bukti & Unduh Invoice"]

    AppLayout --> AdminOps["Operasional Admin/Owner<br/>Dashboard, Kategori & Inventaris,<br/>Validasi Pesanan, Jadwal Kunci Stok"]
    AppLayout --> AdminReport["Dokumen & Laporan<br/>Invoice, Surat Jalan, Laporan Keuangan,<br/>Pengaturan & Appearance"]
```

### 3.1 `tenant-layout` (`resources/js/layouts/tenant-layout.tsx`)

Layout khusus pengunjung publik dan penyewa (`role: tenant`), memakai pola sidebar `variant="inset"` yang konsisten dengan `app-layout` namun dengan menu terpisah dari back-office Admin, *mobile-first* (360 px tanpa scroll horizontal), dan tanpa footer:

- **Sidebar Penyewa (`Sidebar` `collapsible="icon"` `variant="inset"`):**
    - **Header Sidebar:** Logo (`AppLogo`) yang mengarah ke Katalog via Wayfinder.
    - **Menu Navigasi:** Hanya memuat navigasi publik/penyewa (`Katalog`, `Pesanan Saya` bila login, serta tautan `Dashboard Admin` hanya jika pengguna memiliki izin `accessAdmin`). Pada perangkat mobile (`isMobile`), mengeklik item menu otomatis menutup drawer sidebar.
    - **Footer Sidebar:** Menampilkan `NavUser` (nama pengguna + menu Pengaturan & Keluar) saat pengguna login, atau tautan `Masuk` dan `Daftar` saat pengunjung belum login (tamu).
- **Header Area Konten:** Bar tipis (`h-16`, menyusut ke `h-12` saat sidebar kolaps) berisi `SidebarTrigger`, `Breadcrumbs` opsional, dan tombol toggle Appearance (Light/Dark Mode) di kanan.
- **Main Area (`AppContent`):** `min-w-0 overflow-x-clip` dengan wadah konten `mx-auto w-full max-w-6xl flex-1 px-4 py-6 md:px-6 md:py-8` tanpa footer.

### 3.2 `app-layout` (`resources/js/layouts/app-layout.tsx`)

Layout back-office untuk **Admin / Owner** (`role: admin`) berbasis `SidebarProvider` + `AppSidebar` (`variant="inset"`) + `AppSidebarHeader`:

- **Sidebar (`AppSidebar`):**
    - Menu navigasi dirangkai dari `resources/js/navigation/<modul>.ts` sesuai ADR-002 dan dicek berdasarkan izin/ability (bukan cek string peran langsung di React).
    - Dikelompokkan per area: **Ringkasan** (Dashboard), **Katalog & Inventaris** (Kategori, Unit Booth/Backdrop), **Pemesanan** (Validasi Pesanan, Jadwal/Kunci Stok), **Laporan** (Laporan Keuangan), dan **Pengaturan** (Profil, Keamanan, Appearance).
    - Pada perangkat mobile (`isMobile`), mengeklik item menu otomatis menutup drawer sidebar.
- **Area Konten (`AppContent`):**
    - Memakai latar `bg-background` dan permukaan kartu `bg-card`, dilengkapi `overflow-x-clip` dan `min-w-0` agar tabel pesanan/laporan tidak pernah merusak viewport.

### 3.3 `auth-layout` (`resources/js/layouts/auth-layout.tsx`)

Layout terfokus untuk halaman masuk (`login`), registrasi penyewa (`register`), dan lupa/reset kata sandi. Akun `admin` dibuat lewat seeder; registrasi publik selalu membuat peran `tenant`.

---

## 4. Varian & Standar Komponen Dasar (`resources/js/components/ui/`)

Seluruh fitur wajib merakit UI dari komponen dasar di `resources/js/components/ui/` dan tidak membuat elemen form HTML mentah. Sesuai `docs/AGENTS.md`, tambahkan komponen `shadcn/ui` baru hanya saat benar-benar dipakai (`npx shadcn@latest add <nama>`).

### 4.1 Tombol (`Button` — `components/ui/button.tsx`)

| Varian (`variant`)  | Kapan Dipakai                                                             | Contoh di MAUSEWABOOTH                                                               |
| :------------------ | :------------------------------------------------------------------------ | :----------------------------------------------------------------------------------- |
| `default` (Primary) | **Maksimal 1 per tampilan/dialog** untuk aksi utama positif.              | `"Cek Ketersediaan"`, `"Pesan Sekarang"`, `"Setujui Pesanan"`, `"Simpan"`.           |
| `secondary`         | Aksi sekunder yang setara atau tombol tutup/batal di dalam dialog.        | `"Batal"` di `DialogFooter`, `"Simpan Draf"`.                                        |
| `outline`           | Aksi alternatif, filter, ekspor dokumen, atau tautan sekunder.            | `"Unduh Invoice (PDF)"`, `"Cetak Surat Jalan"`, `"Export Excel"`, `"Chat WhatsApp"`. |
| `ghost`             | Aksi berintensitas rendah di dalam baris tabel/kartu atau bar navigasi.   | Tombol kembali, tombol ikon lihat detail/edit, navigasi bulan kalender (`<` / `>`).  |
| `destructive`       | Aksi berbahaya atau penolakan permanen.                                   | `"Tolak Pesanan"`, `"Batalkan Pesanan"`, `"Nonaktifkan Unit"`, `"Hapus"`.            |
| `link`              | Tautan aksi tekstual sekunder.                                            | `"Lihat rincian biaya"`, `"Lihat bukti transfer"`.                                   |

**Ukuran (`size`):**

- `lg` (`h-11 px-6`): CTA utama di halaman publik/penyewa (mobile-friendly 44px).
- `default` (`h-9 px-4 py-2`): Tombol form dan dialog standar back-office.
- `sm` (`h-8 px-3 text-xs`): Tombol aksi di dalam kartu pesanan atau baris tabel.
- `icon` (`size-9`): Tombol khusus ikon (wajib menyertakan `aria-label` dan `title` dalam bahasa Indonesia).

### 4.2 Input, Textarea & Input Harga Rupiah (`components/ui/input.tsx`)

- Gunakan `<Input />` dipasangkan dengan `<Label htmlFor="...">` dan `<InputError message={errors.field} />`.
- Tanda bintang wajib diisi ditulis konsisten: `<span className="text-destructive">*</span>`.
- **Aturan Input Nominal Uang:**
    - Gunakan `type="text"` dengan `inputMode="numeric"` dan format helper dari `@/lib/` (Rupiah bulat tanpa desimal).
    - Jangan pernah memakai `type="number" step="0.01"` untuk harga sewa.
- **Aturan Input Tanggal:** Seluruh tanggal acara (`setup_date`, `start_date`, `end_date`, `teardown_date`) ditampilkan dan divalidasi dalam zona waktu WIB (`Asia/Jakarta`).

### 4.3 Select, Checkbox & ToggleGroup

- **`Select` (`components/ui/select.tsx`):** Memilih 1 opsi dari daftar > 3 item (mis. pilih Kategori unit, pilih Unit di kalender, filter status pesanan, pilih tim logistik untuk surat jalan).
- **`ToggleGroup` (`components/ui/toggle-group.tsx`):** Memilih 1 opsi dari 2–3 pilihan cepat (mis. filter `Semua` / `Booth` / `Backdrop`, periode laporan, atau pilihan tema `Light` / `Dark` / `System`).
- **`Checkbox` (`components/ui/checkbox.tsx`):** Pilihan multi-select atau persetujuan syarat sewa di form pemesanan (menggantikan `<input type="checkbox">` mentah).

### 4.4 Kartu (`Card` — `components/ui/card.tsx`)

- Komponen `Card` menggunakan `bg-card text-card-foreground rounded-xl border border-border shadow-xs`.
- **Aturan Padding:** Dilarang menambahkan padding manual (`p-*`, `px-*`, `py-*`) pada `<Card>`, `<CardHeader>`, `<CardContent>`, atau `<CardFooter>` karena komponen sudah memiliki padding bawaan (mencegah *double padding*).
- **Kartu Produk Katalog:** Foto unit wajib memakai rasio konsisten `aspect-4/3` (`object-cover`) dengan `loading="lazy"` dan `alt` deskriptif.

### 4.5 Dialog & Sheet (`components/ui/dialog.tsx`, `components/ui/sheet.tsx`)

- **`Dialog`:** Dipakai untuk form modal (Tambah/Edit Kategori, Tambah/Edit Unit), konfirmasi aksi kritis (Setujui Pesanan, Tolak Pesanan dengan input alasan wajib BR-07, Batalkan Pesanan BR-06), serta pratinjau ukuran penuh bukti transfer.
    - Di layar 360 px, `DialogContent` otomatis memakai `max-w-[calc(100%-2rem)]` dan sudut `rounded-lg`.
    - `DialogFooter` menggunakan `flex-col-reverse gap-2 sm:flex-row sm:justify-end` agar tombol aksi utama mudah dijangkau di HP.
- **`Sheet`:** Dipakai untuk drawer sidebar mobile pada `tenant-layout` dan `app-layout` (`side="left"`) serta panel filter mobile.

### 4.6 Badge Status (`Badge` — `components/ui/badge.tsx`)

Komponen `Badge` menyediakan 7 varian resmi: `default`, `secondary`, `outline`, `destructive`, **`success`**, **`warning`**, dan **`info`**. Pemetaan wajib mengikuti PHP backed enum di `app/Enums/`:

| Varian `Badge` | Style Token                                                     | Penggunaan Standar di MAUSEWABOOTH                                                                                                          |
| :------------- | :-------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------ |
| `warning`      | `border-warning/30 bg-warning/15 text-warning`                  | Order **`Menunggu Konfirmasi`** (`pending_confirmation`), Payment **`Menunggu Validasi`** (`pending`), Kalender **`Sisa Sedikit`**.         |
| `info`         | `border-info/30 bg-info/15 text-info`                           | Order **`Disetujui`** (`approved` — stok terkunci, siap setup), indikator dokumen **`Invoice / Surat Jalan Terbit`**.                       |
| `success`      | `border-success/30 bg-success/15 text-success`                  | Order **`Selesai`** (`completed`), Payment **`Valid`** (`valid`), Kalender **`Tersedia`**, status unit **`Aktif`**.                         |
| `destructive`  | `border-transparent bg-destructive text-destructive-foreground` | Order **`Ditolak`** (`rejected`), Payment **`Ditolak`** (`rejected`), Kalender **`Penuh / Terkunci`**.                                      |
| `secondary`    | `border-transparent bg-secondary text-secondary-foreground`     | Order **`Dibatalkan`** (`cancelled`), Order **`Kedaluwarsa`** (`expired`), status unit **`Nonaktif`**.                                      |
| `outline`      | `border-border text-foreground`                                 | Label kategori (`Booth`, `Backdrop`), ukuran dimensi unit, kode dokumen (`MSB-...`, `INV-...`, `SJ-...`).                                   |
| `default`      | `border-transparent bg-primary text-primary-foreground`         | Penanda sorotan utama (mis. tanggal terpilih pada kalender, jumlah item aktif di filter).                                                   |

### 4.7 Skeleton Loading (`Skeleton` — `components/ui/skeleton.tsx`)

Wajib digunakan saat memuat ketersediaan kalender *real-time* (NFQ01, target respons ≤ 2–3 detik) dan daftar katalog/laporan agar tidak terjadi *layout shift* (CLS).

---

## 5. Pola Antarmuka Khusus MAUSEWABOOTH

### 5.1 Kalender Ketersediaan Real-Time (F01)

1. **Prinsip Satu Layar Penuh (_Single-Viewport Interaction_):** Pada desktop standar (`1366×768` ke atas), pemilih unit, navigasi bulan, kisi tanggal 1–31, ringkasan estimasi harga, dan tombol **Pesan Sekarang** diusahakan terlihat utuh tanpa scroll panjang.
2. **Dimensi Sel Kompak:** Dilarang memakai sel bujur sangkar besar (`aspect-square`) di desktop. Tinggi sel tanggal desktop dibatasi `h-11` hingga `h-13` (`44–52px`) dengan angka tanggal `text-sm` dan keterangan sisa unit `text-2xs`.
3. **Toolbar & Legend Sebaris:** Pemilih unit dan navigasi `< Bulan Tahun >` ditempatkan dalam satu baris horizontal, dengan legend status kompak (`Tersedia`, `Sisa Sedikit`, `Penuh`, `Dipilih`) tepat di atas kisi kalender.
4. **Status Interaktif:**
    - Tanggal **Penuh / Terkunci** (`stock_locks` penuh) wajib `disabled` dan tidak bisa diklik.
    - Tampilkan secara jelas perbedaan antara **Tanggal Sewa** (`start_date`–`end_date`, dasar hitung harga) dan **Rentang Kunci Stok** (`setup_date`–`teardown_date`, BR-03).

### 5.2 Alur Pemesanan Maksimal 5 Langkah (F02, NFQ04)

Gunakan komponen stepper (horizontal di desktop `>= 768px`, vertikal/ringkas di mobile `< 768px`) yang memandu penyewa melewati maksimal 5 langkah:
1. Pilih Unit Booth/Backdrop
2. Pilih Tanggal & Cek Ketersediaan
3. Isi Data Acara & Lokasi
4. Unggah Bukti Transfer (Pembayaran Lunas)
5. Menunggu Konfirmasi & Terima Invoice

### 5.3 Upload & Pratinjau Bukti Transfer (F02, F04)

- Area unggah menampilkan batas format/ukuran file, nama file terpilih, dan pratinjau gambar lokal sebelum dikirim.
- Setelah tersimpan, bukti transfer hanya ditampilkan melalui URL route berotorisasi (storage privat) — dilarang mengekspos `proof_path` mentah.
- Pada halaman validasi Admin/Owner, sediakan pratinjau gambar dalam `Dialog` yang dapat diperbesar berdampingan dengan ringkasan nominal tagihan (`tabular-nums`) untuk memudahkan pencocokan mutasi rekening.

### 5.4 Pola Daftar & Tabel di Layar 360 px

- **Utamakan Kartu Responsif di Mobile:** Pada layar `< 640px`, daftar pesanan penyewa dan daftar unit/kategori ditampilkan sebagai kartu vertikal (`space-y-3`) atau baris fleksibel. Tabel lebar di Admin dibungkus `overflow-x-auto` di dalam kontainer `min-w-0`.
- **Pencegahan Overflow Horizontal:** Setiap kontainer teks fleksibel wajib diberi `min-w-0` dan teks panjang diberi `truncate` atau `line-clamp-2`.

### 5.5 Pola Empty State

Saat katalog, daftar pesanan, atau laporan belum memiliki data, gunakan pola `Card` kosong yang seragam:

```tsx
<Card className="flex flex-col items-center justify-center text-center text-muted-foreground">
    <CardContent className="flex flex-col items-center py-8">
        <IconComponent className="mb-2 size-10 stroke-1 text-muted-foreground/60" />
        <p className="font-medium text-foreground">Judul kondisi kosong</p>
        <p className="mt-1 text-sm text-muted-foreground">
            Penjelasan singkat langkah yang bisa dilakukan pengguna.
        </p>
    </CardContent>
</Card>
```

---

## 6. Do's and Don'ts (Panduan Wajib untuk Developer & AI Agent)

| ✅ Lakukan (Do)                                                                                                                                      | ❌ Jangan Lakukan (Don't)                                                                                                              |
| :--------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------- |
| Gunakan token warna semantik (`bg-background`, `bg-card`, `text-success`, `bg-warning/10`, `text-destructive`) yang adaptif Light & Dark Mode.       | Jangan memakai warna hex (`#F97316`, `#16A34A`) atau palet mentah Tailwind (`text-emerald-600`, `bg-orange-500`, `border-red-200`).    |
| Gunakan `<Badge variant="warning">` / `info` / `success` / `destructive` sesuai pemetaan enum `OrderStatus` & `PaymentStatus`.                       | Jangan merakit class warna badge status secara manual dan berbeda-beda di tiap halaman.                                                |
| Gunakan skala radius token (`rounded-sm`, `rounded-md`, `rounded-lg`, `rounded-xl`, `rounded-2xl`).                                                  | Jangan menulis arbitrary radius seperti `rounded-[10px]`, `rounded-[12px]`, atau `rounded-[16px]`.                                     |
| Gunakan `text-xs` (`12px`) atau token `text-2xs` (`11px`) yang didefinisikan di `@theme`.                                                            | Jangan menyebar `text-[10px]`, `text-[11px]`, atau `text-[9px]` di komponen.                                                           |
| Gunakan `<TenantLayout>` untuk halaman publik/penyewa, `<AppLayout>` untuk Admin/Owner, dan `<AuthLayout>` untuk autentikasi.                        | Jangan mencampur menu/akses Admin ke sidebar penyewa atau membuat header/sidebar copy-paste per halaman.                               |
| Gunakan `<Checkbox />`, `<Select />`, `<ToggleGroup />`, dan `<Skeleton />` dari `@/components/ui/`.                                                 | Jangan memakai `<input type="checkbox">` atau `<select>` HTML mentah, atau membiarkan kalender tanpa *skeleton loading*.               |
| Tambahkan `items-start` pada `<div className="grid items-start gap-4 sm:grid-cols-2">` di form.                                                      | Jangan biarkan grid multi-kolom memakai `items-stretch` default yang merusak tata letak saat error validasi muncul.                    |
| Gunakan helper format rupiah di `@/lib/` dan class `tabular-nums` untuk setiap tampilan nominal uang (integer bulat).                                | Jangan memformat uang dengan `toLocaleString()` manual atau memakai angka float/desimal.                                               |
| Gunakan `<Card>`, `<CardHeader>`, dan `<CardContent>` dengan padding bawaan komponen.                                                                | Jangan menambahkan padding manual (`p-*`, `px-*`, `py-*`) pada `<Card>` atau `<CardContent>` yang menyebabkan *double padding*.        |
| Gunakan font `font-mono` untuk nomor dokumen (`MSB-...`, `INV-...`, `SJ-...`) dan pastikan semua teks UI memakai bahasa Indonesia (`lang/id/`).      | Jangan meng-hardcode teks UI bahasa Inggris atau mengetik path URL manual tanpa Wayfinder.                                             |
