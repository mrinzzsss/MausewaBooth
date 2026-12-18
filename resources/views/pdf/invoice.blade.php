<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 18px; font-weight: bold; color: #0f172a; }
        .doc-title { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .badge-paid { display: inline-block; padding: 3px 8px; background: #dcfce7; color: #166534; font-weight: bold; border-radius: 4px; font-size: 11px; }
        .meta { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta td { padding: 4px 0; vertical-align: top; }
        .items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .items th, .items td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        .items th { background: #f1f5f9; font-weight: bold; }
        .text-right { text-align: right; }
        .total-row td { font-weight: bold; background: #f8fafc; }
        .footer { margin-top: 24px; font-size: 11px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">MAU SEWA BOOTH</div>
        <div class="doc-title">INVOICE DIGITAL &mdash; {{ $invoice->invoice_number }}</div>
        <div style="margin-top: 6px;">
            <span class="badge-paid">LUNAS</span>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 50%;">
                <strong>Ditagihkan Kepada:</strong><br>
                {{ $order->user->name }}<br>
                {{ $order->user->email }}<br>
                Telp/WA: {{ $order->user->phone ?? '-' }}
            </td>
            <td style="width: 50%;">
                <strong>Detail Pesanan:</strong><br>
                Kode Pesanan: {{ $order->code }}<br>
                Tanggal Terbit: {{ $invoice->issued_date->format('d/m/Y') }}<br>
                Acara: {{ $order->event_name }}<br>
                Sewa: {{ $order->start_date->format('d/m/Y') }} s/d {{ $order->end_date->format('d/m/Y') }}<br>
                Lokasi: {{ $order->location_address }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Barang</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Harga / Hari</th>
                <th class="text-right">Durasi (Hari)</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td class="text-right">{{ $item->qty }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $item->rental_days }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL PEMBAYARAN (LUNAS)</td>
                <td class="text-right">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini diterbitkan secara otomatis oleh sistem MAUSEWABOOTH dan sah tanpa tanda tangan basah.
    </div>
</body>
</html>
