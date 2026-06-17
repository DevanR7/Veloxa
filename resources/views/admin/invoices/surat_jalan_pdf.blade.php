<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan - {{ $invoice->invoice_number }}</title>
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
            padding: 5px 5px;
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
            width: 100%;
            vertical-align: top;
        }
        .notes-title {
            font-size: 8px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .notes-content {
            border: 1px dashed #ccc;
            padding: 5px;
            border-radius: 3px;
            background-color: #fafafa;
            min-height: 35px;
            font-size: 8px;
            color: #555;
        }
        .signatures {
            width: 100%;
            margin-top: 20px;
        }
        .signatures table {
            width: 100%;
            text-align: center;
        }
        .signatures td {
            width: 25%;
            vertical-align: bottom;
            font-size: 8px;
        }
        .signature-line {
            width: 100px;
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
                    <h1>Surat Jalan</h1>
                    <table class="meta-table">
                        <tr>
                            <td class="text-right text-gray-500" style="width: 65%;">No. Referensi:</td>
                            <td class="bold text-right" style="font-family: monospace; font-size: 10px;">{{ $invoice->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td class="text-right text-gray-500">Tanggal Kirim:</td>
                            <td class="bold text-right">{{ \Carbon\Carbon::parse($invoice->order_date)->translatedFormat('d M Y') }}</td>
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
                <td style="width: 100%; vertical-align: top;">
                    <div class="customer-box">
                        <div class="customer-title">Kirim Kepada (Penerima):</div>
                        <div class="customer-name">{{ $invoice->client->client_name }}</div>
                        <div style="font-size: 8px; color: #555; margin-top: 2px;">
                            UP: {{ $invoice->client->person_in_charge ?? '-' }} | Telp: {{ $invoice->client->phone_number ?? '-' }}<br>
                            Alamat Pengiriman: {{ $invoice->client->address ?? '-' }}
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
                <th style="width: 15%; font-family: monospace;">Kode Barang</th>
                <th style="width: 55%;">Nama Barang / Deskripsi</th>
                <th style="width: 25%; text-align: center;">Kuantitas yang Dikirim</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td style="font-family: monospace;">{{ $item->product->product_code ?? '-' }}</td>
                <td>
                    <span class="bold">{{ $item->product->product_name ?? 'Item Dihapus' }}</span>
                </td>
                <td class="text-center bold" style="font-size: 10px;">
                    {{ (float)$item->quantity }} {{ $item->product->unit->name ?? 'Unit' }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer-section">
        <table>
            <tr>
                <td class="notes-box">
                    <div class="notes-title">Catatan Pengiriman:</div>
                    <div class="notes-content">{{ $invoice->notes ?: 'Harap periksa kondisi fisik barang saat diterima. Segala klaim kerusakan/kekurangan barang setelah penandatanganan surat jalan ini tidak dapat dilayani.' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="signatures">
        <table>
            <tr>
                <td>
                    <p>Diterima Oleh (Klien),</p>
                    <div class="signature-line"></div>
                    <p>( Tanda Tangan & Stempel )</p>
                </td>
                <td>
                    <p>Pengemudi / Sopir,</p>
                    <div class="signature-line"></div>
                    <p>( Tanda Tangan )</p>
                </td>
                <td>
                    <p>Petugas Gudang,</p>
                    <div class="signature-line"></div>
                    <p>( Tanda Tangan )</p>
                </td>
                <td>
                    <p>Dibuat Oleh,</p>
                    <div class="signature-line"></div>
                    <p>PT. Trois Dinamika Sentosa</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
