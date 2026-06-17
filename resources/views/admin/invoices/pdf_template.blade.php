<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle ?? 'Faktur Penjualan' }} - {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: 10px 15px 10px 15px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #333;
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }
        .header {
            width: 100%;
            margin-bottom: 8px;
            border-bottom: 1px double #000;
            padding-bottom: 4px;
        }
        .header table {
            width: 100%;
        }
        .company-info {
            width: 50%;
            vertical-align: top;
        }
        .company-name {
            font-size: 12px;
            font-weight: bold;
            color: #111;
            text-transform: uppercase;
        }
        .invoice-title {
            width: 50%;
            text-align: right;
            vertical-align: top;
        }
        .invoice-title h1 {
            font-size: 14px;
            font-weight: bold;
            margin: 0 0 3px 0;
            color: #111;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1px 0;
            font-size: 9px;
        }
        .customer-section {
            width: 100%;
            margin-bottom: 8px;
        }
        .customer-section table {
            width: 100%;
        }
        .customer-box {
            border: 1px solid #ccc;
            padding: 5px 8px;
            border-radius: 4px;
            background-color: #fafdff;
        }
        .customer-title {
            font-size: 8px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .customer-name {
            font-size: 11px;
            font-weight: bold;
            color: #111;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .items-table th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 4px 5px;
            font-size: 9px;
            font-weight: bold;
            text-align: left;
            background-color: #f5f5f5;
        }
        .items-table td {
            border-bottom: 1px dashed #ddd;
            padding: 4px 5px;
            font-size: 9px;
            vertical-align: top;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .bold {
            font-weight: bold;
        }
        .footer-section {
            width: 100%;
        }
        .footer-section table {
            width: 100%;
        }
        .notes-box {
            width: 50%;
            vertical-align: top;
            padding-right: 15px;
        }
        .notes-title {
            font-size: 8px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .notes-content {
            border: 1px solid #ddd;
            padding: 4px;
            border-radius: 3px;
            background-color: #fafafa;
            min-height: 40px;
            font-size: 8px;
            color: #555;
        }
        .totals-box {
            width: 50%;
            vertical-align: top;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 2px 0;
            font-size: 9px;
        }
        .totals-table tr.grand-total td {
            border-top: 1px solid #000;
            font-size: 11px;
            font-weight: bold;
            padding-top: 4px;
            color: #000;
        }
        .signatures {
            width: 100%;
            margin-top: 15px;
        }
        .signatures table {
            width: 100%;
            text-align: center;
        }
        .signatures td {
            width: 33%;
            vertical-align: bottom;
            font-size: 8px;
        }
        .signature-line {
            width: 120px;
            border-bottom: 1px solid #333;
            margin: 30px auto 3px auto;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td class="company-info">
                    <span class="company-name">{{ $settings['company_name'] ?? 'PT. Trois Dinamika Sentosa' }}</span><br>
                    <span style="font-size: 8px; color: #555;">
                        {{ $settings['company_address'] ?? 'Alamat Perusahaan Belum Diatur' }}<br>
                        Telp: {{ $settings['company_phone'] ?? '-' }} | Email: {{ $settings['company_email'] ?? '-' }}
                    </span>
                </td>
                <td class="invoice-title">
                    <h1>{{ $documentTitle ?? 'Faktur Penjualan' }}</h1>
                    <table class="meta-table">
                        <tr>
                            <td class="text-right text-gray-500" style="width: 65%;">No. Faktur:</td>
                            <td class="bold text-right" style="font-family: monospace; font-size: 10px;">{{ $invoice->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td class="text-right text-gray-500">Tanggal Faktur:</td>
                            <td class="bold text-right">{{ \Carbon\Carbon::parse($invoice->order_date)->translatedFormat('d M Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-right text-gray-500">Jatuh Tempo:</td>
                            <td class="bold text-right">{{ \Carbon\Carbon::parse($invoice->due_date)->translatedFormat('d M Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-right text-gray-500">Salesman:</td>
                            <td class="bold text-right">{{ $invoice->sales->full_name ?? 'Sistem' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="customer-section">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: top; padding-right: 10px;">
                    <div class="customer-box">
                        <div class="customer-title">Ditagihkan Kepada:</div>
                        <div class="customer-name">{{ $invoice->client->client_name }}</div>
                        <div style="font-size: 8px; color: #555; margin-top: 2px;">
                            UP: {{ $invoice->client->person_in_charge ?? '-' }} | Telp: {{ $invoice->client->phone_number ?? '-' }}<br>
                            Alamat: {{ $invoice->client->address ?? '-' }}
                        </div>
                    </div>
                </td>
                <td style="width: 40%; vertical-align: top;">
                    <div class="customer-box" style="background-color: #fffdf6; border-color: #e2d2b5;">
                        <div class="customer-title" style="color: #8c734b;">Status Dokumen</div>
                        <div style="font-size: 11px; font-weight: bold; margin-top: 2px; text-transform: uppercase; color: {{ $invoice->status === 'paid' ? '#16a34a' : ($invoice->status === 'cancelled' ? '#dc2626' : '#ea580c') }}">
                            @if($invoice->status === 'draft')
                                DRAFT (BELUM DIPOSTING)
                            @elseif($invoice->status === 'pending_approval')
                                MENUNGGU PERSETUJUAN
                            @elseif($invoice->status === 'cancelled')
                                DIBATALKAN (VOID)
                            @elseif($invoice->status === 'paid')
                                LUNAS
                            @elseif($invoice->status === 'partially_paid')
                                DIBAYAR SEBAGIAN
                            @else
                                BELUM DIBAYAR
                            @endif
                        </div>
                        <div style="font-size: 8px; color: #666; margin-top: 4px;">
                            Sisa Piutang: <span class="bold" style="color: #dc2626;">Rp {{ number_format(max(0, $invoice->real_remaining_balance), 0, ',', '.') }}</span>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 45%;">Nama Produk / Jasa</th>
                <th style="width: 12%; text-align: center;">Kuantitas</th>
                <th style="width: 18%; text-align: right;">Harga Satuan</th>
                <th style="width: 10%; text-align: center;">Diskon</th>
                <th style="width: 10%; text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>
                    <span class="bold">{{ $item->product->product_name ?? 'Item Dihapus' }}</span>
                    <span style="font-size: 7px; color: #666; font-family: monospace;"> ({{ $item->product->product_code ?? '' }})</span>
                </td>
                <td class="text-center">
                    {{ (float)$item->quantity }} {{ $item->product->unit->name ?? 'Unit' }}
                </td>
                <td class="text-right">Rp {{ number_format($item->price_per_unit, 0, ',', '.') }}</td>
                <td class="text-center">
                    @if($item->discounts && count($item->discounts) > 0)
                        {{ implode('% + ', $item->discounts) }}%
                    @else
                        -
                    @endif
                </td>
                <td class="text-right bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer-section">
        <table>
            <tr>
                <td class="notes-box">
                    <div class="notes-title">Catatan / Keterangan:</div>
                    <div class="notes-content">{{ $invoice->notes ?: 'Terima kasih atas kerja samanya. Barang yang sudah dibeli tidak dapat ditukar/dikembalikan kecuali ada perjanjian.' }}</div>
                </td>
                <td class="totals-box">
                    <table class="totals-table">
                        <tr>
                            <td style="width: 60%; color: #555;">Subtotal Gross:</td>
                            <td class="text-right bold" style="width: 40%;">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if($invoice->discount_amount > 0)
                        <tr>
                            <td style="color: #555;">Diskon Global:</td>
                            <td class="text-right bold" style="color: #dc2626;">- Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        @if($invoice->rounding_discount_amount > 0)
                        <tr>
                            <td style="color: #555;">Pembulatan:</td>
                            <td class="text-right bold" style="color: #dc2626;">- Rp {{ number_format($invoice->rounding_discount_amount, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        @if($invoice->ppn > 0)
                        <tr>
                            <td style="color: #555;">PPN ({{ $invoice->tax ? $invoice->tax->rate : 0 }}%):</td>
                            <td class="text-right bold" style="color: #4f46e5;">+ Rp {{ number_format($invoice->ppn, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        @if($invoice->additional_costs && $invoice->additional_costs->count() > 0)
                        <tr>
                            <td style="color: #555;">Biaya Tambahan:</td>
                            <td class="text-right bold" style="color: #2563eb;">+ Rp {{ number_format($invoice->additional_costs->sum('amount'), 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr class="grand-total">
                            <td>GRAND TOTAL:</td>
                            <td class="text-right">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="signatures">
        <table>
            <tr>
                <td>
                    <p>Penerima / Klien,</p>
                    <div class="signature-line"></div>
                    <p>( Tanda Tangan & Stempel )</p>
                </td>
                <td>
                    <p>Sopir / Pengirim,</p>
                    <div class="signature-line"></div>
                    <p>( Nama Terang )</p>
                </td>
                <td>
                    <p>Hormat Kami,</p>
                    <div class="signature-line"></div>
                    <p>PT. Trois Dinamika Sentosa</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
