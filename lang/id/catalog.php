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
    ],
    'validation' => [
        'name_required' => 'Nama kategori wajib diisi.',
        'name_max' => 'Nama kategori maksimal 50 karakter.',
        'name_unique' => 'Nama kategori sudah digunakan.',
        'cannot_delete_with_items' => 'Kategori yang masih berisi barang tidak dapat dihapus.',
    ],
];
