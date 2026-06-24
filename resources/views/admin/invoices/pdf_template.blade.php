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
            color: #000;
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }
        .header {
            width: 100%;
            margin-bottom: 8px;
            border-bottom: 1px solid #000;
            padding-bottom: 4px;
        }
        .header table {
            width: 100%;
        }
        .invoice-title {
            width: 40%;
            text-align: right;
            vertical-align: top;
        }
        .invoice-title h1 {
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 3px 0;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1px 0;
            font-size: 9px;
            color: #000;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 145px; /* Memberikan ruang kosong untuk footer absolut di halaman terakhir */
        }
        .items-table th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 4px 5px;
            font-size: 9px;
            font-weight: bold;
            text-align: left;
            background: none;
            color: #000;
        }
        .items-table td {
            border-bottom: 1px dashed #000;
            padding: 4px 5px;
            font-size: 9px;
            vertical-align: top;
            color: #000;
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
        
        /* FOOTER POSITIONING (FIXED DI BAWAH) */
        .invoice-footer {
            position: absolute;
            bottom: 0px;
            left: 0;
            width: 100%;
        }
        .footer-section {
            width: 100%;
            margin-bottom: 8px;
        }
        .footer-section table {
            width: 100%;
        }
        .notes-box {
            width: 50%;
            vertical-align: top;
            padding-right: 15px;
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
            color: #000;
        }
        .totals-table tr.grand-total td {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 11px;
            font-weight: bold;
            padding-top: 4px;
            padding-bottom: 4px;
            color: #000;
        }
        .signatures {
            width: 100%;
            margin-top: 8px;
        }
        .signatures table {
            width: 100%;
            text-align: center;
        }
        .signatures td {
            width: 50%; /* Menggunakan 50% karena hanya ada 2 kolom */
            vertical-align: bottom;
            font-size: 8px;
            color: #000;
        }
        .signature-line {
            width: 120px;
            border-bottom: 1px solid #000;
            margin: 30px auto 3px auto;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <!-- Klien / Penerima diposisikan di kiri (bekas kredensial perusahaan), tanpa kotak (polos) -->
                <td style="width: 60%; vertical-align: top;">
                    <div style="font-size: 8px; font-weight: bold; color: #000; text-transform: uppercase; margin-bottom: 2px;">Ditagihkan Kepada:</div>
                    <div style="font-size: 11px; font-weight: bold; color: #000;">{{ $invoice->client->client_name }}</div>
                    <div style="font-size: 8px; color: #000; margin-top: 2px; line-height: 1.3;">
                        UP: {{ $invoice->client->person_in_charge ?? '-' }} | Telp: {{ $invoice->client->phone_number ?? '-' }}<br>
                        Alamat: {{ $invoice->client->address ?? '-' }}
                    </div>
                </td>
                
                <!-- Detail Kredensial Invoice di kanan -->
                <td class="invoice-title">
                    <h1>{{ $documentTitle ?? 'Faktur Penjualan' }}</h1>
                    <table class="meta-table">
                        <tr>
                            <td class="text-right" style="width: 55%;">No. Faktur:</td>
                            <td class="bold text-right" style="font-family: monospace; font-size: 10px;">{{ $invoice->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td class="text-right">Tanggal Faktur:</td>
                            <td class="bold text-right">{{ \Carbon\Carbon::parse($invoice->order_date)->translatedFormat('d M Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-right">Jatuh Tempo:</td>
                            <td class="bold text-right">{{ \Carbon\Carbon::parse($invoice->due_date)->translatedFormat('d M Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-right">Salesman:</td>
                            <td class="bold text-right">{{ $invoice->sales->full_name ?? '-' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Tabel Rincian Barang / Jasa -->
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
                    <span style="font-size: 7px; font-family: monospace;"> ({{ $item->product->product_code ?? '' }})</span>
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

    <!-- WRAPPER FOOTER FIX SELALU DI BAWAH HALAMAN AKHIR -->
    <div class="invoice-footer">
        <div class="footer-section">
            <table>
                <tr>
                    <!-- Kotak Catatan & Info Bank (Kiri) -->
                    <td class="notes-box">
                        <!-- Tampilkan catatan jika diisi -->
                        @if($invoice->notes)
                            <div style="font-size: 8px; font-weight: bold; text-transform: uppercase; margin-bottom: 2px;">Catatan / Keterangan:</div>
                            <div style="border: 1px solid #000; padding: 4px; font-size: 8px; margin-bottom: 6px; white-space: pre-wrap;">{{ $invoice->notes }}</div>
                        @endif
                        
                        <!-- Tampilkan daftar rekening bank -->
                        @php
                            $visibleBanks = $bankAccounts->where('show_in_invoice', true);
                        @endphp
                        @if($visibleBanks->count() > 0)
                            <div style="font-size: 8px; font-weight: bold; text-transform: uppercase; margin-bottom: 2px;">Rekening Pembayaran:</div>
                            <div style="font-size: 8px; line-height: 1.25; margin-bottom: 6px;">
                                @foreach($visibleBanks as $bank)
                                    <div>{{ $bank->bank_name }}: {{ $bank->account_number }} a/n {{ $bank->account_name }}</div>
                                @endforeach
                            </div>
                        @endif

                        <!-- Teks Komplain -->
                        <div style="border: 1px solid #000; padding: 4px; font-size: 8px; font-weight: bold; text-align: center; text-transform: uppercase;">
                            Komplain max 1 minggu setelah barang diterima<br>(Disertai video unboxing)
                        </div>
                    </td>
                    
                    <!-- Rincian Keuangan (Kanan) -->
                    <td class="totals-box">
                        <table class="totals-table">
                            <tr>
                                <td style="width: 60%;">Subtotal Gross:</td>
                                <td class="text-right bold" style="width: 40%;">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
                            </tr>
                            @if($invoice->discount_amount > 0)
                            <tr>
                                <td>Diskon Global:</td>
                                <td class="text-right bold">- Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            @if($invoice->rounding_discount_amount > 0)
                            <tr>
                                <td>Pembulatan:</td>
                                <td class="text-right bold">- Rp {{ number_format($invoice->rounding_discount_amount, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            @if($invoice->ppn > 0)
                            <tr>
                                <td>PPN ({{ $invoice->tax ? $invoice->tax->rate : 0 }}%):</td>
                                <td class="text-right bold">+ Rp {{ number_format($invoice->ppn, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            @if($invoice->additional_costs && $invoice->additional_costs->count() > 0)
                            <tr>
                                <td>Biaya Tambahan:</td>
                                <td class="text-right bold">+ Rp {{ number_format($invoice->additional_costs->sum('amount'), 0, ',', '.') }}</td>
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

        <!-- Kolom Tanda Tangan (Hanya 2 Kolom) -->
        <div class="signatures">
            <table>
                <tr>
                    <td style="width: 50%;">
                        <p style="margin: 0 0 5px 0;">Penerima / Klien,</p>
                        <div class="signature-line" style="margin: 35px auto 3px auto;"></div>
                        <p style="margin: 0;">( Tanda Tangan & Stempel )</p>
                    </td>
                    <td style="width: 50%;">
                        <p style="margin: 0 0 5px 0;">Hormat Kami,</p>
                        <div class="signature-line" style="margin: 35px auto 3px auto;"></div>
                        <p style="margin: 0; font-weight: bold;">{{ $settings['company_name'] ?? 'PT. Trois Dinamika Sentosa' }}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
