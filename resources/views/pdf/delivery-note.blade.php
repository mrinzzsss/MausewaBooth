<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Jalan {{ $deliveryNote->note_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; color: #0f172a; }
        .doc-title { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .meta { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta td { padding: 4px 0; vertical-align: top; }
        .items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .items th, .items td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        .items th { background: #f1f5f9; font-weight: bold; }
        .text-right { text-align: right; }
        .footer { margin-top: 28px; font-size: 11px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">MAU SEWA BOOTH</div>
        <div class="doc-title">SURAT JALAN / SURAT TUGAS LOGISTIK &mdash; {{ $deliveryNote->note_number }}</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 50%;">
                <strong>Informasi Penyewa &amp; Lokasi:</strong><br>
                Penyewa: {{ $order->user->name }}<br>
                No. HP Penyewa: {{ $order->user->phone ?? '-' }}<br>
                Acara: {{ $order->event_name }}<br>
                Alamat Lokasi: {{ $deliveryNote->destination_address }}
            </td>
            <td style="width: 50%;">
                <strong>Jadwal Operasional &amp; Tim:</strong><br>
                Kode Pesanan: {{ $order->code }}<br>
                Tanggal Setup (Pasang): {{ $deliveryNote->setup_date->format('d/m/Y') }}<br>
                Tanggal Teardown (Bongkar): {{ $deliveryNote->teardown_date->format('d/m/Y') }}<br>
                Tim Logistik: {{ $deliveryNote->logisticsCrew ? $deliveryNote->logisticsCrew->name.' ('.$deliveryNote->logisticsCrew->phone.')' : 'Belum ditugaskan' }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th class="text-right">Jumlah Unit</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td class="text-right">{{ $item->qty }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Harap pastikan seluruh unit terpasang sebelum acara dimulai dan dibongkar sesuai tanggal teardown.
    </div>
</body>
</html>
