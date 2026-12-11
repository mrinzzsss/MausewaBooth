## Ringkasan

<!-- Satu atau dua kalimat: task apa (ID, misal FR-14) dan apa yang berubah. -->

Closes #

## Perubahan

<!-- Daftar perubahan utama dan alasannya. -->

-

## Cara menguji

<!-- Langkah yang bisa diikuti reviewer, termasuk akun seeder yang dipakai (Admin/Owner atau penyewa). -->

1.

## Screenshot

<!-- Wajib untuk perubahan tampilan: lebar 360 px untuk halaman penyewa, lebar PC/laptop untuk dashboard Admin/Owner. -->

## Checklist

- [ ] Acceptance criteria di PRD terpenuhi dan punya test
- [ ] Test akses ada untuk data baru (data penyewa lain → 404/403)
- [ ] Bila menyentuh penguncian stok atau penomoran dokumen: concurrency test ada dan lulus
- [ ] Halaman penyewa dites manual di Chrome Android lebar 360 px; dashboard dites di PC/laptop
- [ ] `composer ci:check` dan `npm run build` lulus
- [ ] Bila skema berubah: `docs/db-schema.md` dan bagian Riwayat Perubahan diperbarui
- [ ] Tidak ada `.env`, kredensial, data penyewa, atau `dd()`/`dump()` yang ikut ter-commit
- [ ] Dependensi baru (bila ada) disebut dan dijelaskan di atas
- [ ] Saya memahami seluruh kode di PR ini, termasuk bagian yang dibuat AI agent

## Catatan untuk reviewer

<!-- Bagian yang perlu perhatian khusus, keputusan yang diambil, atau pertanyaan terbuka. -->
