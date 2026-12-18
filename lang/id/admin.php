<?php

/**
 * Indonesian UI translations for Admin/Owner order validation (FR-13, FR-14, FR-15).
 */
return [
    'orders' => [
        'messages' => [
            'approved' => 'Pesanan berhasil disetujui. Stok telah dikunci dan invoice serta surat jalan diterbitkan.',
            'rejected' => 'Pesanan berhasil ditolak dan alasan penolakan telah disimpan.',
        ],
        'errors' => [
            'unauthorized' => 'Anda tidak memiliki izin untuk memvalidasi pesanan.',
            'not_pending' => 'Hanya pesanan berstatus Menunggu Konfirmasi yang dapat diproses.',
            'expired' => 'Pesanan ini sudah melewati batas waktu konfirmasi 24 jam dan tidak dapat disetujui.',
            'insufficient_stock' => 'Stok :item tidak mencukupi pada rentang tanggal pemasangan sampai pembongkaran (tersedia :available unit).',
        ],
        'validation' => [
            'rejection_reason_required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason_max' => 'Alasan penolakan maksimal 1000 karakter.',
        ],
    ],
];
