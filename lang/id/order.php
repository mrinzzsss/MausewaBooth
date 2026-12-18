<?php

/**
 * Indonesian translations for the order and payment modules (FR-07, FR-09, FR-10).
 */
return [
    'messages' => [
        'order_created' => 'Pesanan berhasil dibuat. Silakan lanjutkan unggah bukti transfer sebelum batas waktu 24 jam.',
        'payment_uploaded' => 'Bukti transfer berhasil diunggah. Pesanan Anda menunggu validasi Admin/Owner.',
    ],
    'validation' => [
        'event_name_required' => 'Nama acara wajib diisi.',
        'event_name_max' => 'Nama acara maksimal 150 karakter.',
        'setup_date_required' => 'Tanggal pemasangan (setup) wajib diisi.',
        'start_date_required' => 'Tanggal mulai sewa wajib diisi.',
        'start_date_after_or_equal_setup' => 'Tanggal mulai sewa tidak boleh lebih awal dari tanggal pemasangan.',
        'start_date_not_past' => 'Tanggal mulai sewa tidak boleh di masa lalu.',
        'end_date_required' => 'Tanggal selesai sewa wajib diisi.',
        'end_date_after_or_equal_start' => 'Tanggal selesai sewa tidak boleh lebih awal dari tanggal mulai sewa.',
        'teardown_date_required' => 'Tanggal pembongkaran (teardown) wajib diisi.',
        'teardown_date_after_or_equal_end' => 'Tanggal pembongkaran tidak boleh lebih awal dari tanggal selesai sewa.',
        'location_address_required' => 'Alamat lokasi acara wajib diisi.',
        'items_required' => 'Pilih minimal satu barang untuk disewa.',
        'item_not_found' => 'Barang yang dipilih tidak tersedia atau sudah nonaktif.',
        'item_qty_min' => 'Jumlah unit minimal 1.',
        'insufficient_stock' => 'Stok :item tidak mencukupi pada rentang tanggal pemasangan sampai pembongkaran (tersedia :available unit).',
        'amount_required' => 'Nominal transfer wajib diisi.',
        'amount_mismatch' => 'Nominal transfer harus sama persis dengan total tagihan pesanan.',
        'sender_name_required' => 'Nama pengirim rekening wajib diisi.',
        'sender_bank_required' => 'Bank pengirim wajib diisi.',
        'transferred_at_required' => 'Tanggal transfer wajib diisi.',
        'proof_required' => 'Foto bukti transfer wajib diunggah.',
        'proof_image' => 'Bukti transfer harus berupa berkas gambar (JPG, JPEG, PNG, atau WEBP).',
        'proof_max' => 'Ukuran foto bukti transfer maksimal 2 MB.',
        'payment_already_exists' => 'Bukti transfer untuk pesanan ini sudah pernah diunggah.',
        'order_not_pending' => 'Bukti transfer hanya dapat diunggah untuk pesanan yang menunggu konfirmasi.',
    ],
];
