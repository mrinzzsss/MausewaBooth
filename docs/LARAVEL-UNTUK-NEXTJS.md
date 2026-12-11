# Laravel untuk Developer Next.js

Panduan singkat untuk anggota tim yang terbiasa dengan Next.js. Tujuannya bukan belajar Laravel secara umum, tetapi cukup untuk mengerjakan task di proyek ini. Pola persis yang harus diikuti ada di fitur contoh **Kelola Kategori (SETUP-10)**: buka file-filenya berdampingan dengan dokumen ini.

> **Status:** kode aplikasi belum dibuat. Nama file di kolom "File acuan SETUP-10" di bawah adalah rencana dan baru ada setelah SETUP-10 selesai. Sampai saat itu, potongan kode di dokumen ini berfungsi sebagai pola, bukan salinan dari repo. Setelah SETUP-10 selesai, cocokkan nama file dan kode di sini dengan kode sebenarnya.

## 1. Gambaran besar

Separuh stack sudah kamu kuasai: halaman ditulis dengan React + TypeScript. Bedanya ada di sumber data halaman.

| | Next.js (App Router) | Proyek ini (Laravel + Inertia) |
| --- | --- | --- |
| Siapa yang menentukan URL | Struktur folder `app/` | `routes/<modul>.php`, dirangkai di `routes/web.php` |
| Siapa yang mengambil data halaman | Server component / `fetch` di server | Controller Laravel, dikirim sebagai props |
| Bagaimana halaman menerima data | Props atau hasil `await` | Props dari `Inertia::render('pages/...', [...])` |
| Navigasi | `<Link>` dari `next/link` | `<Link>` dari `@inertiajs/react` |
| Kirim form / mutasi | Server action atau API route | `useForm` Inertia → route POST/PUT/DELETE → controller → redirect |
| Error validasi | Dikembalikan manual | Otomatis masuk ke `form.errors` |
| Tugas terjadwal | Cron route / cron platform hosting | Laravel Scheduler (butuh cron di server) |
| Upload file | Presigned URL / route handler | `Storage` Laravel ke disk privat |

Alurnya untuk setiap request:

```
URL → routes/<modul>.php → Middleware (auth, role) → Controller
    → Form Request (validasi) → Service (logika bisnis) → Model/Eloquent → MySQL
    → API Resource (whitelist data)
    → Controller mengembalikan Inertia::render(...) atau redirect
    → Halaman React menerima props
```

Halaman katalog publik dan kalender ketersediaan tidak melewati middleware `auth`. Halaman penyewa dan dashboard Admin/Owner melewatinya, dengan pembatasan peran.

## 2. Padanan konsep

| Next.js / ekosistem JS | Laravel | Lokasi di proyek | File acuan SETUP-10 (Kategori) |
| --- | --- | --- | --- |
| Route handler, `app/**/page.tsx` | Route + Controller | `routes/<modul>.php`, `app/Http/Controllers/<Modul>/` | `app/Http/Controllers/Catalog/CategoryController.php` |
| Prisma schema + `prisma migrate` | Migration | `database/migrations/` | `database/migrations/*_create_categories_table.php` |
| Prisma model / query | Eloquent model | `app/Models/` | `app/Models/Category.php` |
| Zod schema | Form Request | `app/Http/Requests/` | `app/Http/Requests/Catalog/StoreCategoryRequest.php` |
| DTO / data serializer | Eloquent API Resource | `app/Http/Resources/<Modul>/` | `app/Http/Resources/Catalog/CategoryResource.php` |
| `middleware.ts` | Middleware | `app/Http/Middleware/` | middleware peran dari SETUP-03 dan FR-02 |
| next-auth session | Auth Laravel (Fortify) | `auth()->user()` | — |
| Cek izin manual | Policy | `app/Policies/` | `app/Policies/CategoryPolicy.php` |
| Utility/server lib | Service class | `app/Services/` | `app/Services/Catalog/CategoryService.php` |
| TypeScript enum / union | PHP backed enum | `app/Enums/` | `app/Enums/Role.php` |
| Seed script | Seeder + Factory | `database/seeders/`, `database/factories/` | `database/factories/CategoryFactory.php` |
| Cron route | Scheduler | `routes/console.php` | — (FR-12) |
| Render PDF (react-pdf, puppeteer) | View Blade + dompdf | `resources/views/pdf/`, `app/Services/` | — (FR-17, FR-18) |
| `.env.local` | `.env` | root project | — |
| Jest / Vitest | Pest | `tests/` | `tests/Feature/Catalog/CategoryTest.php` |
| `npm run dev` | `composer run dev` | menjalankan server, queue, dan Vite sekaligus | — |

## 3. Urutan membuat satu fitur CRUD

Ikuti urutan ini dan bandingkan dengan file SETUP-10 di setiap langkah. Contoh di bawah memakai barang (FR-04).

| Langkah | Perintah | Hasil |
| --- | --- | --- |
| 1. Migrasi | `php artisan make:migration create_items_table` | Struktur tabel sesuai `docs/db-schema.md` |
| 2. Model | `php artisan make:model Item` | `$fillable`, relasi ke `Category`, cast; jangan masukkan `role` atau `user_id` ke `$fillable` bila tidak perlu |
| 3. Factory | `php artisan make:factory ItemFactory` | Data palsu untuk test |
| 4. Form Request | `php artisan make:request Catalog/StoreItemRequest` | Aturan validasi (padanan Zod) |
| 5. Policy | `php artisan make:policy ItemPolicy --model=Item` | Siapa boleh melihat/mengubah |
| 6. API Resource | `php artisan make:resource Catalog/ItemResource` | Whitelist field yang dikirim ke Inertia |
| 7. Service | buat class di `app/Services/Catalog/` | Logika bisnis (simpan, nonaktifkan, cek syarat hapus) |
| 8. Controller | `php artisan make:controller Catalog/ItemController` | Tipis: validasi, panggil service, bungkus Resource, render |
| 9. Route | edit `routes/catalog.php` + `php artisan wayfinder:generate` | Daftarkan route di grup modul itu; jangan edit `routes/web.php` |
| 10. Halaman | buat file di `resources/js/pages/catalog/items/` | Komponen React menerima props bertipe |
| 11. Menu | edit `resources/js/navigation/catalog.ts` | Tambahkan item di array menu modul |
| 12. Teks | edit `lang/id/catalog.php` | Teks antarmuka bahasa Indonesia |
| 13. Test | `php artisan make:test Catalog/ItemTest --pest` | Alur utama + akses ditolak |

Langkah 9, 11, dan 12 mengikuti aturan "file bersama per modul" di [CONTRIBUTING.md](CONTRIBUTING.md) bagian 6a. Aturan itu masih menunggu keputusan tim (T-07 di [catatan.md](catatan.md)).

## 4. Potongan kode inti

Controller (tipis) yang mengirim props ke halaman melalui API Resource (pola dari `CategoryController`):

```php
public function index(CategoryService $service): Response
{
    Gate::authorize('viewAny', Category::class);

    // CategoryResource whitelists exact fields so internal attributes are never exposed.
    return Inertia::render('catalog/categories/index', [
        'categories' => CategoryResource::collection($service->list())->resolve(),
    ]);
}

public function store(StoreCategoryRequest $request, CategoryService $service): RedirectResponse
{
    $service->create($request->validated());

    return to_route('catalog.categories.index');
}
```

Halaman React yang menerima props dan mengirim form (pola dari `resources/js/pages/catalog/categories/index.tsx`):

```tsx
type CategoryItem = { id: number; name: string; items_count: number };

export default function CategoriesIndex({ categories }: { categories: CategoryItem[] }) {
    const createForm = useForm({ name: '' });
    // Submit: createForm.submit(CategoryController.store()) via Wayfinder action.
    // Validation errors from StoreCategoryRequest appear in createForm.errors.name.
    ...
}
```

Test akses data penyewa (wajib di setiap modul yang menyimpan data penyewa, NFR-11):

```php
it('returns 403 or 404 when a tenant opens an order that belongs to another tenant', function () {
    $tenantA = User::factory()->tenant()->create();
    $orderB = Order::factory()->for(User::factory()->tenant()->create())->create();

    actingAs($tenantA)
        ->get(route('orders.show', $orderB))
        ->assertStatus(404); // or 403, depending on how the Policy is wired
});
```

Pola penguncian stok (ilustrasi saja; implementasi final ada di `StockLockService`, task FR-14 dan NFR-07):

```php
DB::transaction(function () use ($order) {
    // Lock the item rows (sorted by id to avoid deadlocks), then recompute remaining stock per date.
    Item::whereIn('id', $order->items->pluck('item_id'))
        ->orderBy('id')
        ->lockForUpdate()
        ->get();

    // ...recompute remaining stock for setup_date..teardown_date, then insert stock_locks rows.
});
```

## 5. Hal yang berbeda dari kebiasaan Next.js

- **Data halaman tidak di-fetch dari client.** Jangan memanggil `fetch` atau membuat API route untuk menampilkan halaman. Semua data datang dari controller sebagai props.
- **Setelah mutasi, controller melakukan redirect**, lalu Inertia memuat ulang props. Tidak perlu mengatur state hasil simpan secara manual.
- **CSRF ditangani otomatis** oleh Inertia dan Laravel. Jangan menonaktifkannya.
- **N+1 query.** Eloquent memuat relasi saat diakses. Untuk daftar yang menampilkan relasi, pakai `with('category')` supaya tidak terjadi satu query per baris.
- **Mass assignment.** `Model::create($data)` hanya mengisi kolom yang ada di `$fillable`. Kolom seperti `role` dan `validated_by` sengaja tidak boleh datang dari input.
- **Tidak ada global scope untuk data penyewa.** Sistem ini satu usaha, jadi route model binding saja tidak membatasi akses ke pesanan penyewa lain. Pembatasan dilakukan lewat **Policy** dan filter `user_id` eksplisit pada query "Pesanan Saya". Ini berbeda dari proyek POS multi-toko yang menjadi acuan dokumen ini.
- **Route model binding.** Parameter `{order}` di route otomatis menjadi objek `Order`. Tetap panggil Policy sebelum memakainya.
- **Tanggal pakai Carbon**, bukan `Date`. Zona waktu aplikasi `Asia/Jakarta`, dan tanggal sewa dibandingkan dalam WIB.
- **Uang selalu integer rupiah.** Format tampilan hanya lewat helper di `resources/js/lib/`.
- **Upload file.** Simpan bukti transfer di disk privat (`$request->file('proof')->store(...)`) dan sajikan lewat route berotorisasi, bukan URL publik.
- **Tugas terjadwal butuh cron.** Kedaluwarsa pesanan berjalan lewat Scheduler; di lokal jalankan `php artisan schedule:work`. Bila cron mati, pesanan tidak kedaluwarsa otomatis (lihat ADR-001).
- **Cek akses lewat Policy** (`$this->authorize('update', $item)` atau `can` di route), bukan `if ($user->role === 'admin')`.

## 6. Perintah sehari-hari

```bash
php artisan route:list --path=items        # lihat route dan nama-namanya
php artisan migrate                        # jalankan migrasi baru
php artisan migrate:fresh --seed           # reset database LOKAL + data contoh (jangan di staging)
php artisan tinker                         # REPL untuk mencoba query Eloquent
php artisan test --filter=Item             # jalankan test tertentu
php artisan schedule:work                  # scheduler lokal (pesanan kedaluwarsa)
php artisan wayfinder:generate             # perbarui route type-safe untuk frontend
./vendor/bin/pint                          # format kode PHP
```

## 7. Saat ada error

- Halaman error Laravel di browser sudah menunjukkan file dan baris penyebabnya.
- Log lengkap ada di `storage/logs/laravel.log`.
- `dump($value)` atau `dd($value)` untuk melihat isi variabel (hapus sebelum commit).
- Error di sisi React muncul di console browser seperti biasa.
- Build gagal setelah menghapus route: cari referensi Wayfinder yang masih memanggil route itu dan hapus (lihat ADR-001 bagian pemangkasan starter kit).
- Bila AI agent menghasilkan kode yang tidak kamu pahami, minta ia menjelaskan dengan perbandingan ke Next.js sebelum dipakai.

## 8. Bacaan prioritas

Cukup halaman-halaman ini, sesuai urutan. Pilih versi dokumentasi yang sama dengan `composer.json`. Lewati materi Blade dan Livewire kecuali untuk template PDF.

1. [Routing](https://laravel.com/docs/routing)
2. [Controllers](https://laravel.com/docs/controllers)
3. [Validation](https://laravel.com/docs/validation) (bagian Form Request)
4. [Eloquent: Getting Started](https://laravel.com/docs/eloquent) dan [Relationships](https://laravel.com/docs/eloquent-relationships)
5. [Migrations](https://laravel.com/docs/migrations)
6. [Authorization](https://laravel.com/docs/authorization) (bagian Policies)
7. [Database: Transactions](https://laravel.com/docs/database#database-transactions) dan [Queries: Pessimistic Locking](https://laravel.com/docs/queries#pessimistic-locking)
8. [Task Scheduling](https://laravel.com/docs/scheduling) dan [File Storage](https://laravel.com/docs/filesystem)
9. [Testing](https://laravel.com/docs/testing)
10. [Inertia: Responses, Forms, Validation](https://inertiajs.com/)
