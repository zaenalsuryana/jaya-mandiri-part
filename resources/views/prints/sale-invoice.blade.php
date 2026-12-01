<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota {{ $sale->kode_invoice }}</title>
    <style>
        @page {
            size: 58mm auto;
            margin: 0mm;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 9px;
            line-height: 1.25;
            color: #000;
            width: 50mm;
            max-width: 50mm;
            margin: 0 auto;
            padding: 2mm 2mm 2mm 8mm;
            box-sizing: border-box;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 1px 0; }
        @media print {
            .no-print { display: none; }
            body {
                width: 50mm;
                max-width: 50mm;
                margin: 0;
                padding: 1mm 2mm 1mm 8mm;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 10px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 12px; cursor: pointer;">Cetak Ulang</button>
    </div>

    <div class="center">
        <div class="bold" style="font-size: 11px;">JAYA MANDIRI PART</div>
        <div>Toko Sparepart & Aksesoris Motor</div>
    </div>

    <div class="line"></div>

    <table>
        <tr>
            <td>No. Nota</td>
            <td class="right bold">{{ $sale->kode_invoice }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="right">{{ $sale->tanggal_jual->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Pelanggan</td>
            <td class="right">{{ $sale->pelanggan?->nama ?? 'Pelanggan Umum' }}</td>
        </tr>
        <tr>
            <td>Tipe / Bayar</td>
            <td class="right">{{ $sale->tipe_harga === 'WHOLESALE' ? 'Grosir' : 'Ecer' }} ({{ $sale->metode_pembayaran }})</td>
        </tr>
        <tr>
            <td>Status</td>
            <td class="right bold">{{ $sale->status_pembayaran }}</td>
        </tr>
    </table>

    <div class="line"></div>

    <table>
        @foreach ($sale->items as $item)
            <tr>
                <td colspan="2" class="bold">
                    {{ $item->varianProduk?->produk?->nama_produk ?? 'Item' }}
                    ({{ $item->varianProduk?->nama_varian ?? '-' }})
                </td>
            </tr>
            <tr>
                <td>{{ $item->jumlah }} x Rp {{ number_format($item->harga_jual, 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if ($item->diskon_item > 0)
                <tr>
                    <td style="font-size: 8px;">&nbsp;&nbsp;Diskon Item</td>
                    <td class="right" style="font-size: 8px;">-Rp {{ number_format($item->diskon_item, 0, ',', '.') }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    <div class="line"></div>

    <table>
        <tr>
            <td>Subtotal</td>
            <td class="right">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if ($sale->diskon > 0)
            <tr>
                <td>Diskon Nota</td>
                <td class="right">-Rp {{ number_format($sale->diskon, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="bold" style="font-size: 10px;">
            <td>GRAND TOTAL</td>
            <td class="right">Rp {{ number_format($sale->total_harga, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Dibayar</td>
            <td class="right">Rp {{ number_format($sale->jumlah_bayar, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Kembalian</td>
            <td class="right">Rp {{ number_format($sale->kembalian, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="line"></div>

    <div class="center" style="font-size: 8px;">
        <div>Kasir: {{ $sale->user?->name ?? 'Admin' }}</div>
        <div style="margin-top: 4px;">Terima kasih atas kunjungan Anda!</div>
        <div>Barang yang sudah dibeli tidak dapat ditukar kecuali ada perjanjian.</div>
    </div>
</body>
</html>