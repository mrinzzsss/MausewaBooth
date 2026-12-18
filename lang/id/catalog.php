<?php

/**
 * Module translation pattern (SETUP-10, ADR-002): all user-facing Indonesian text
 * for the catalog module lives here instead of being hardcoded in PHP logic.
 */
return [
    'messages' => [
        'category_created' => 'Kategori berhasil ditambahkan.',
        'category_updated' => 'Nama kategori berhasil diperbarui.',
        'category_deleted' => 'Kategori berhasil dihapus.',
        'item_created' => 'Barang berhasil ditambahkan.',
        'item_updated' => 'Data barang berhasil diperbarui.',
        'item_activated' => 'Barang berhasil diaktifkan kembali dan tampil di katalog.',
        'item_deactivated' => 'Barang berhasil dinonaktifkan dan disembunyikan dari katalog.',
    ],
    'validation' => [
        'name_required' => 'Nama kategori wajib diisi.',
        'name_max' => 'Nama kategori maksimal 50 karakter.',
        'name_unique' => 'Nama kategori sudah digunakan.',
        'cannot_delete_with_items' => 'Kategori yang masih berisi barang tidak dapat dihapus.',
        'item_category_required' => 'Kategori barang wajib dipilih.',
        'item_category_exists' => 'Kategori yang dipilih tidak valid.',
        'item_name_required' => 'Nama barang wajib diisi.',
        'item_name_max' => 'Nama barang maksimal 100 karakter.',
        'item_name_unique' => 'Nama barang sudah digunakan.',
        'item_price_required' => 'Harga sewa per hari wajib diisi.',
        'item_price_integer' => 'Harga sewa per hari harus berupa bilangan bulat rupiah.',
        'item_price_min' => 'Harga sewa per hari minimal Rp 1.',
        'item_stock_required' => 'Total stok wajib diisi.',
        'item_stock_integer' => 'Total stok harus berupa bilangan bulat.',
        'item_stock_min' => 'Total stok tidak boleh kurang dari 0.',
        'item_photo_image' => 'Foto barang harus berupa file gambar.',
        'item_photo_mimes' => 'Format foto barang harus JPG, JPEG, PNG, atau WEBP.',
        'item_photo_max' => 'Ukuran foto barang maksimal 2 MB.',
    ],
];
